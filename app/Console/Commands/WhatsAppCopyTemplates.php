<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Copies the approved WhatsApp templates of one WhatsApp Business Account to another. Needed when the sending number
 * lives in an account that has none of our templates (Meta then answers 132001 "template does not exist").
 *
 * Without --send it only prints what it would copy. Meta reviews every copy again, so each one starts as PENDING.
 */
class WhatsAppCopyTemplates extends Command
{
    protected $signature = 'whatsapp:copy-templates
                            {to : The WhatsApp Business Account ID that should get the templates}
                            {--from= : The account to copy from (default: WHATSAPP_WABA_ID)}
                            {--all : Also copy templates this website does not use or has switched off}
                            {--send : Really submit them to Meta (without it, only a list is shown)}';
    protected $description = 'Copy the approved WhatsApp templates from one WhatsApp Business Account to another';

    public function handle(): int
    {
        $token = config('whatsapp.access_token');
        $from = (string) ($this->option('from') ?: config('whatsapp.waba_id'));
        $to = (string) $this->argument('to');
        if (!$token || !$from || $from === $to) {
            $this->error('Need an access token, and two different accounts (from: ' . ($from ?: '-') . ', to: ' . $to . ').');

            return self::FAILURE;
        }

        $base = 'https://graph.facebook.com/' . config('whatsapp.api_version', 'v20.0') . '/';
        $source = $this->fetch($base . $from . '/message_templates', ['fields' => 'name,language,category,status,components', 'limit' => 200], $token);
        if ($source === null) {
            return self::FAILURE;
        }
        $already = $this->fetch($base . $to . '/message_templates', ['fields' => 'name,language', 'limit' => 200], $token);
        if ($already === null) {
            return self::FAILURE;
        }
        $have = collect($already)->map(fn ($t) => $t['name'] . '|' . $t['language'])->flip();

        // template name on Meta -> the key this website uses
        $keys = [];
        foreach ((array) config('whatsapp.templates') as $key => $cfg) {
            $keys[is_array($cfg) ? $cfg['name'] : $cfg] = $key;
            if (is_array($cfg) && !empty($cfg['fallback'])) {
                $keys[$cfg['fallback']] = $key; // the older version used until the new one is approved
            }
        }
        $off = WhatsAppService::offList();

        $todo = [];
        $left = [];
        foreach ($source as $t) {
            $id = $t['name'] . '|' . $t['language'];
            $key = $keys[$t['name']] ?? null;
            if (($t['status'] ?? '') !== 'APPROVED') {
                $left[] = [$t['name'], 'not approved (' . ($t['status'] ?? '?') . ')'];
            } elseif ($have->has($id)) {
                $left[] = [$t['name'], 'already there'];
            } elseif (!$this->option('all') && ($key === null || in_array($key, $off, true))) {
                $left[] = [$t['name'], $key === null ? 'not used by the website' : 'switched off here'];
            } else {
                $todo[] = $t;
            }
        }

        $this->info('To copy (' . count($todo) . '):');
        $this->table(['Template', 'Lang', 'Category'], array_map(fn ($t) => [$t['name'], $t['language'], $t['category'] ?? ''], $todo));
        if ($left) {
            $this->line('Left alone (' . count($left) . '): ' . implode('; ', array_map(fn ($l) => "{$l[0]} ({$l[1]})", $left)));
        }

        if (!$this->option('send')) {
            $this->warn('Nothing was sent to Meta. Add --send to copy these for real.');

            return self::SUCCESS;
        }

        $failed = 0;
        foreach ($todo as $t) {
            $response = Http::withToken($token)->timeout(30)->post($base . $to . '/message_templates', [
                'name' => $t['name'],
                'language' => $t['language'],
                'category' => $t['category'],
                // do not let Meta quietly turn a utility template into a costly marketing one
                'allow_category_change' => false,
                'components' => $t['components'] ?? [],
            ]);
            if ($response->successful()) {
                $this->line("  OK    {$t['name']}  -> " . ($response->json('status') ?? 'submitted') . ' (' . ($response->json('category') ?? $t['category']) . ')');
            } else {
                $failed++;
                $this->line("  FAIL  {$t['name']}  -> " . ($response->json('error.error_user_msg') ?: $response->json('error.message') ?: $response->body()));
            }
        }
        $this->info(count($todo) - $failed . ' submitted, ' . $failed . ' failed. Meta now reviews them: check with  php artisan whatsapp:categories  (set WHATSAPP_WABA_ID to the new account first).');

        return self::SUCCESS;
    }

    private function fetch(string $url, array $query, string $token): ?array
    {
        $rows = [];
        for ($page = 0; $page < 5 && $url; $page++) {
            $response = Http::withToken($token)->timeout(30)->get($url, $page === 0 ? $query : []);
            if (!$response->successful()) {
                $this->error('Meta said: ' . ($response->json('error.message') ?: $response->body()));

                return null;
            }
            $rows = array_merge($rows, $response->json('data', []));
            $url = $response->json('paging.next');
        }

        return $rows;
    }
}
