<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Read-only. Lists the templates Meta has for our WhatsApp account with their CATEGORY (utility, marketing,
 * authentication), the thing that decides what Meta charges per message, and which ones the website actually uses.
 */
class WhatsAppCategories extends Command
{
    protected $signature = 'whatsapp:categories {waba? : The WhatsApp account to look at (default: WHATSAPP_WABA_ID)} {--text : Also show each message text and flag any that is not plain English}';
    protected $description = 'Show each WhatsApp template with its Meta category (utility / marketing), status, and whether it is switched on here';

    public function handle(): int
    {
        $wabaId = $this->argument('waba') ?: config('whatsapp.waba_id');
        $token = config('whatsapp.access_token');
        if (!$wabaId || !$token) {
            $this->error('WHATSAPP_WABA_ID or WHATSAPP_ACCESS_TOKEN is missing.');

            return self::FAILURE;
        }

        $response = Http::withToken($token)->timeout(30)->get(
            'https://graph.facebook.com/' . config('whatsapp.api_version', 'v20.0') . "/{$wabaId}/message_templates",
            ['fields' => 'name,language,category,status,components', 'limit' => 200]
        );
        if (!$response->successful()) {
            $this->error('Meta said: ' . $response->body());

            return self::FAILURE;
        }

        // template name on Meta -> the key the website uses
        $keys = [];
        foreach ((array) config('whatsapp.templates') as $key => $cfg) {
            $keys[is_array($cfg) ? $cfg['name'] : $cfg] = $key;
            if (is_array($cfg) && !empty($cfg['fallback'])) {
                $keys[$cfg['fallback']] = $key; // the older version used until the new one is approved
            }
        }
        $off = WhatsAppService::offList();

        $rows = [];
        $marketingInUse = 0;
        foreach ($response->json('data', []) as $t) {
            $key = $keys[$t['name']] ?? null;
            $state = $key === null ? 'not used' : (in_array($key, $off, true) ? 'OFF' : 'ON');
            if ($state === 'ON' && ($t['category'] ?? '') === 'MARKETING') {
                $marketingInUse++;
            }
            $rows[] = [$t['name'], $t['language'] ?? '', $t['category'] ?? '', $t['status'] ?? '', $state];
        }
        $notEnglish = [];
        foreach ($response->json('data', []) as $t) {
            $body = collect($t['components'] ?? [])->firstWhere('type', 'BODY')['text'] ?? '';
            $bad = preg_match('/\p{Devanagari}/u', $body) || preg_match('/\b(aap|aapka|aapki|aapke|hai|hain|kripya|kijiye|karein|kare|rupaye|bhugtan|kiraya|dhanyavad|namaste|liye|abhi|jaldi)\b/i', $body);
            if ($bad) {
                $notEnglish[] = $t['name'];
            }
            if ($this->option('text')) {
                $this->line("
[" . ($t['status'] ?? '') . ' ' . ($t['category'] ?? '') . "] {$t['name']} ({$t['language']})" . ($bad ? '   <== NOT PLAIN ENGLISH?' : ''));
                $this->line('  ' . str_replace("
", "
  ", $body));
            }
        }
        usort($rows, fn ($a, $b) => [$a[4] === 'ON' ? 0 : 1, $a[2], $a[0]] <=> [$b[4] === 'ON' ? 0 : 1, $b[2], $b[0]]);

        $this->table(['Template', 'Lang', 'Category', 'Status', 'Used here'], $rows);
        $this->info($notEnglish ? 'Not plain English: ' . implode(', ', $notEnglish) : 'Every template text is plain English.');
        $this->info($marketingInUse
            ? "{$marketingInUse} template(s) that are switched ON are MARKETING (the costly kind)."
            : 'No marketing template is switched on.');

        return self::SUCCESS;
    }
}
