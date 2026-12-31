<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * What happened to each WhatsApp message after Meta accepted it. A send is logged with Meta's message id (wamid);
 * Meta's webhook then reports sent / delivered / read / failed (with a reason). Nothing here may stop a send:
 * every write is wrapped, so a missing table or a database hiccup only loses the report.
 */
class WhatsAppDelivery
{
    public const KEEP_DAYS = 60;

    private const RANK = ['accepted' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    /** Meta's failure codes, in words an admin can act on. */
    private const REASONS = [
        131026 => 'Not delivered: the number may not be on WhatsApp, has a very old WhatsApp, or has not accepted WhatsApp\'s latest terms.',
        131049 => 'Held back by Meta: this person has already had enough marketing messages (Meta\'s limit per person).',
        131050 => 'This person turned off marketing messages from Pizi.',
        130472 => 'Held back by Meta: the number is in a Meta test group that gets fewer marketing messages.',
        131042 => 'Payment problem on the Meta account: check the prepaid balance and the payment method.',
        131047 => 'More than 24 hours since this person last wrote to Pizi.',
        131056 => 'Too many messages to this number in a short time.',
        131021 => 'The number is Pizi\'s own WhatsApp number.',
        131031 => 'The Pizi WhatsApp account is locked by Meta.',
        131053 => 'Meta could not fetch the attached file (PDF).',
        131045 => 'The Pizi number is not registered for sending.',
        131016 => 'WhatsApp was overloaded; the message was not sent.',
        131000 => 'Something went wrong at Meta.',
        132001 => 'The template does not exist in this language.',
        132015 => 'Meta paused this template because of low quality.',
        132016 => 'Meta switched this template off because of low quality.',
        368 => 'The Pizi account is restricted by Meta for a policy reason.',
    ];

    /** Remember a message Meta accepted. A report that came in first only gets its template filled in. */
    public static function accepted(string $phone, string $templateKey, ?string $wamid): void
    {
        if (!$wamid) {
            return;
        }
        try {
            $now = now();
            DB::table('whatsapp_messages')->upsert(
                [[
                    'wamid' => substr($wamid, 0, 128), 'phone' => substr($phone, -20), 'template' => substr($templateKey, 0, 80),
                    'status' => 'accepted', 'accepted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]],
                ['wamid'],
                ['template', 'accepted_at']
            );
        } catch (\Throwable $e) {
            // no table yet, or the database said no: the message itself has already gone
        }
    }

    /**
     * One status from Meta's webhook (value.statuses[]). A later step never goes back to an earlier one, and a
     * delivered message is never turned into a failed one. Returns false for a status that is not usable.
     */
    public static function report(array $s): bool
    {
        $wamid = (string) ($s['id'] ?? '');
        $status = (string) ($s['status'] ?? '');
        if ($wamid === '' || strlen($wamid) > 128 || !in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) {
            return false;
        }
        $at = ctype_digit((string) ($s['timestamp'] ?? '')) ? Carbon::createFromTimestamp((int) $s['timestamp'])->setTimezone(config('app.timezone')) : now();
        $phone = substr(preg_replace('/\D/', '', (string) ($s['recipient_id'] ?? '')), -20);

        try {
            $row = DB::table('whatsapp_messages')->where('wamid', $wamid)->first();
            if (!$row) {
                // sent before this log existed (or the send's own write was lost): keep the report anyway
                DB::table('whatsapp_messages')->insertOrIgnore([
                    'wamid' => $wamid, 'phone' => $phone, 'template' => null, 'status' => 'accepted',
                    'accepted_at' => $at, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $row = DB::table('whatsapp_messages')->where('wamid', $wamid)->first();
                if (!$row) {
                    return false;
                }
            }

            $set = ['updated_at' => now()];
            $column = $status . '_at';
            if ($row->{$column} === null && ($status !== 'failed' || !in_array($row->status, ['delivered', 'read'], true))) {
                $set[$column] = $at;
            }

            if ($status === 'failed') {
                if (!in_array($row->status, ['delivered', 'read'], true)) {
                    $error = (array) (($s['errors'] ?? [])[0] ?? []);
                    $set['status'] = 'failed';
                    $set['error_code'] = isset($error['code']) && is_numeric($error['code']) ? (int) $error['code'] : null;
                    $set['error_title'] = mb_substr((string) ($error['title'] ?? $error['message'] ?? ''), 0, 191) ?: null;
                    $set['error_details'] = mb_substr((string) ($error['error_data']['details'] ?? ''), 0, 255) ?: null;
                    Log::warning('WhatsApp delivery failed', [
                        'phone' => $row->phone, 'template' => $row->template,
                        'code' => $set['error_code'], 'title' => $set['error_title'], 'details' => $set['error_details'],
                    ]);
                }
            } elseif ($row->status === 'failed' || self::RANK[$status] > (self::RANK[$row->status] ?? 0)) {
                // delivered/read after a failure means it did arrive in the end
                $set['status'] = $status;
            }

            DB::table('whatsapp_messages')->where('id', $row->id)->update($set);

            return true;
        } catch (\Throwable $e) {
            Log::warning('WhatsApp delivery report not saved', ['wamid' => $wamid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public static function reason(?int $code, ?string $title = null): string
    {
        return self::REASONS[$code] ?? ($title ?: 'Meta gave no reason.');
    }

    /** For the App Messages page: the last $days days, by template, with the main failure reasons. */
    public static function summary(int $days = 7): array
    {
        $empty = ['ready' => false, 'total' => 0, 'by_status' => [], 'by_template' => [], 'reasons' => [], 'recent' => [], 'last_report' => null];
        try {
            $since = now()->subDays($days - 1)->startOfDay();
            $base = fn () => DB::table('whatsapp_messages')->where('accepted_at', '>=', $since);

            $byStatus = $base()->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all();

            $byTemplate = [];
            foreach ($base()->selectRaw("COALESCE(template, '') t,
                    SUM(status IN ('delivered','read')) delivered, SUM(status = 'read') seen,
                    SUM(status = 'failed') failed, SUM(status IN ('accepted','sent')) waiting")
                ->groupBy('t')->get() as $r) {
                $byTemplate[$r->t] = ['delivered' => (int) $r->delivered, 'read' => (int) $r->seen, 'failed' => (int) $r->failed, 'waiting' => (int) $r->waiting];
            }

            $reasons = $base()->where('status', 'failed')
                ->selectRaw('error_code, MAX(error_title) title, COUNT(*) n')->groupBy('error_code')->orderByDesc('n')->limit(8)->get()
                ->map(fn ($r) => ['code' => $r->error_code, 'n' => (int) $r->n, 'text' => self::reason($r->error_code !== null ? (int) $r->error_code : null, $r->title)])
                ->all();

            $recent = DB::table('whatsapp_messages')->where('status', 'failed')->orderByDesc('failed_at')->limit(20)
                ->get(['phone', 'template', 'error_code', 'error_title', 'failed_at'])->all();

            return [
                'ready' => true,
                'total' => array_sum($byStatus),
                'by_status' => $byStatus,
                'by_template' => $byTemplate,
                'reasons' => $reasons,
                'recent' => $recent,
                'last_report' => DB::table('whatsapp_messages')->where('status', '!=', 'accepted')->max('updated_at'),
            ];
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    public static function prune(): int
    {
        return DB::table('whatsapp_messages')->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }
}
