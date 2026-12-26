<?php

namespace App\Console\Commands;

use App\Models\AdLeadFormType;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadQualityService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Backfill: pulls leads already sitting in Meta's Leads Center that the
 * webhook never saved (the app stuck in "Development" mode, an expired or
 * removed page token, ...) and imports them the way the live webhook does:
 * same phone clean-up and junk check, same inquiry_type lookup via
 * AdLeadFormType, same telecaller round-robin, and the real submission time.
 *
 * A lead is skipped when it is already in Pizi: the same Meta lead id
 * (ref) is on a lead, or the same phone came in from one day before it on
 * (any source, deleted leads included), so running it twice adds nothing.
 *
 * Usage:
 *   php artisan meta:import-historical-leads --since=2026-12-16 --dry-run   (preview only)
 *   php artisan meta:import-historical-leads --since=2026-12-16             (actually import)
 */
class ImportMetaHistoricalLeads extends Command
{
    protected $signature = 'meta:import-historical-leads
        {--since= : Only leads sent on or after this date (YYYY-MM-DD), e.g. 2026-12-16}
        {--dry-run : Preview counts without saving anything}';

    protected $description = 'Backfill leads already sitting in Meta Leads Center that the webhook never saved';

    public function handle(LeadQualityService $quality): int
    {
        $token = config('ads_leads.meta_page_access_token');
        if (empty($token)) {
            $this->error('META_LEADS_PAGE_ACCESS_TOKEN is not set in .env — cannot call the Graph API.');
            return self::FAILURE;
        }

        $since = null;
        if ($this->option('since')) {
            try {
                $since = Carbon::parse($this->option('since'), config('app.timezone'))->startOfDay();
            } catch (\Throwable $e) {
                $this->error('--since must be a date like 2026-12-16.');
                return self::FAILURE;
            }
        }

        $pageId = '1122973884229780';
        $version = config('ads_leads.meta_api_version', 'v20.0');
        $dryRun = (bool) $this->option('dry-run');

        $this->info(($dryRun ? 'DRY RUN — nothing will be saved.' : 'Importing for real.')
            . ($since ? ' Leads sent on or after ' . $since->format('d M Y') . '.' : ' All leads Meta still has.'));

        // 1. Find every lead form under the page.
        $formsResp = Http::get("https://graph.facebook.com/{$version}/{$pageId}/leadgen_forms", [
            'access_token' => $token,
            'fields' => 'id,name,status',
            'limit' => 100,
        ]);

        if (!$formsResp->successful()) {
            $this->error('Failed to fetch lead forms: ' . $formsResp->body());
            return self::FAILURE;
        }

        $forms = $formsResp->json('data', []);
        if (empty($forms)) {
            $this->warn('No lead forms found on this page.');
            return self::SUCCESS;
        }

        $this->info('Found ' . count($forms) . ' lead form(s): ' . collect($forms)->pluck('name')->implode(', '));

        $totalFetched = 0;
        $totalImported = 0;
        $totalJunk = 0;
        $totalSkippedDup = 0;
        $totalSkippedNoPhone = 0;
        $totalSkippedOlder = 0;
        // phones of this run, so a dry run also counts a person who sent the form twice only once
        $seenPhones = [];

        foreach ($forms as $form) {
            $formId = $form['id'];
            $formName = $form['name'] ?? $formId;
            $inquiryType = AdLeadFormType::typeFor('meta', $formId) ?? 'tenant';

            $this->line("\nForm: {$formName} ({$formId}) — mapped type: {$inquiryType}");

            $url = "https://graph.facebook.com/{$version}/{$formId}/leads";
            $base = ['access_token' => $token, 'limit' => 100];
            if ($since) {
                $base['filtering'] = json_encode([[
                    'field' => 'time_created', 'operator' => 'GREATER_THAN', 'value' => $since->timestamp - 1,
                ]]);
            }
            $params = $base;
            $after = null;

            do {
                if ($after) {
                    $params = $base + ['after' => $after];
                }

                $resp = Http::get($url, $params);
                if (!$resp->successful()) {
                    $this->error("  Failed to fetch leads for this form: " . $resp->body());
                    break;
                }

                foreach ($resp->json('data', []) as $leadData) {
                    $totalFetched++;

                    $leadgenId = (string) ($leadData['id'] ?? '');
                    $created = !empty($leadData['created_time'])
                        ? Carbon::parse($leadData['created_time'])->setTimezone(config('app.timezone'))
                        : now();
                    if ($since && $created->lt($since)) {
                        $totalSkippedOlder++;
                        continue;
                    }

                    $fields = collect($leadData['field_data'] ?? [])
                        ->mapWithKeys(fn ($f) => [$f['name'] => $f['values'][0] ?? null]);

                    $name = $fields->get('full_name') ?? $fields->get('first_name') ?? 'Meta Ads Lead';
                    $rawPhone = $fields->get('phone_number') ?? $fields->get('phone');
                    $email = $fields->get('email');
                    $cityKey = $fields->keys()->first(fn ($k) => str_contains(strtolower($k), 'city'));
                    $preferredCity = $cityKey ? $fields->get($cityKey) : null;

                    if (empty($rawPhone)) {
                        $totalSkippedNoPhone++;
                        continue;
                    }

                    // the same clean-up as the webhook: 10 plain digits, a fake number makes the lead junk
                    $junkReason = $quality->phoneProblem($rawPhone) ?? $quality->contentProblem($name);
                    $phone = $quality->normalizePhone($rawPhone) ?? preg_replace('/[^0-9]/', '', $rawPhone);

                    $already = isset($seenPhones[$phone])
                        || ($leadgenId !== '' && Lead::withTrashed()->where('message', 'like', "%(ref: {$leadgenId})%")->exists())
                        || Lead::withTrashed()->where('phone', $phone)->where('created_at', '>=', $created->copy()->subDay())->exists();
                    $seenPhones[$phone] = true;
                    if ($already) {
                        $totalSkippedDup++;
                        continue;
                    }

                    $this->line("  + {$name} — {$phone} — " . $created->format('d M, h:i A')
                        . ($junkReason ? ' (junk: ' . $quality->describe($junkReason) . ')' : '')
                        . ($dryRun ? ' (dry run, not saved)' : ''));

                    if (!$dryRun) {
                        $telecaller = $junkReason ? null : User::where('role', 'telecaller')
                            ->where('is_active', true)
                            ->withCount('assignedLeads')
                            ->orderBy('assigned_leads_count')
                            ->first();

                        $lead = Lead::create([
                            'name' => $name,
                            'phone' => $phone,
                            'email' => $email,
                            'source' => 'meta_ads',
                            'inquiry_type' => $inquiryType,
                            'preferred_city' => $preferredCity,
                            'status' => $junkReason ? 'junk' : 'new',
                            'notes' => $junkReason ? 'Auto-rejected: ' . $quality->describe($junkReason) : null,
                            'message' => "Backfilled from Meta Leads Center (ref: {$leadgenId})",
                            'assigned_telecaller_id' => $telecaller?->id,
                        ]);

                        // Preserve the real submission time instead of "now".
                        $lead->created_at = $created;
                        $lead->save();

                        if ($telecaller) {
                            try {
                                $telecaller->notify(new \App\Notifications\NewLeadAssigned($lead));
                            } catch (\Exception $e) {
                                // Non-fatal — don't stop the import over a notification failure.
                            }
                        }
                    }

                    $junkReason ? $totalJunk++ : $totalImported++;
                }

                $after = $resp->json('paging.cursors.after');
                $hasNext = !empty($resp->json('paging.next'));
            } while ($after && $hasNext);
        }

        $this->info("\nDone. Fetched: {$totalFetched} | " . ($dryRun ? 'Would import' : 'Imported') . ": {$totalImported}"
            . " | Junk: {$totalJunk} | Skipped (already in Pizi): {$totalSkippedDup} | Skipped (no phone): {$totalSkippedNoPhone}"
            . ($since ? " | Skipped (older): {$totalSkippedOlder}" : ''));

        return self::SUCCESS;
    }
}
