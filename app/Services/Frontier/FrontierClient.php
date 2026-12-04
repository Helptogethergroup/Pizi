<?php

namespace App\Services\Frontier;

use Illuminate\Support\Facades\Http;

/**
 * Talks to the Frontier Meters API (document "Frontier API 1.0.1"). Frontier puts the username and PASSWORD in the
 * address itself, so this class never lets the address (or the password) reach a log, an error text or the screen:
 * any failure is turned into a FrontierException with the secrets blanked out.
 */
class FrontierClient
{
    public const DEFAULT_BASE_URL = 'https://api.frontiermeters.in:8089/api';

    public function __construct(
        private string $username,
        private string $password,
        private string $baseUrl = self::DEFAULT_BASE_URL,
        private int $timeout = 25,
    ) {
    }

    /** Every property (PG) of this login, each with its balance. @return array<int, array> */
    public function properties(): array
    {
        return $this->data($this->get('GetProperties'), 'data');
    }

    /** Every meter of one Frontier property. @return array<int, array> */
    public function meters(int $propertyId): array
    {
        return $this->data($this->get('GetPropertyMeters', [$propertyId]), 'data');
    }

    // ── plumbing ─────────────────────────────────────────────────────────

    private function get(string $method, array $args = []): array
    {
        $parts = array_merge([$method, $this->username, $this->password], $args);
        $url = rtrim($this->baseUrl, '/') . '/' . implode('/', array_map(fn ($p) => rawurlencode((string) $p), $parts));

        try {
            $response = Http::timeout($this->timeout)->acceptJson()->get($url);
        } catch (\Throwable $e) {
            throw new FrontierException($this->clean('Could not reach Frontier: ' . $e->getMessage()));
        }
        if (!$response->successful()) {
            throw new FrontierException($response->status() === 401 || $response->status() === 403
                ? 'Frontier refused this username, password or server address (HTTP ' . $response->status() . '). Frontier must also allow our server address.'
                : 'Frontier answered HTTP ' . $response->status() . '.');
        }
        $json = $response->json();
        if (!is_array($json)) {
            throw new FrontierException('Frontier sent an answer that is not readable.');
        }

        return $json;
    }

    private function data(array $json, string $key): array
    {
        if (($json['status'] ?? null) !== 'success') {
            throw new FrontierException($this->clean('Frontier said: ' . ($json['status'] ?? $json['message'] ?? 'no success')));
        }

        return array_values((array) ($json[$key] ?? $json['result'] ?? []));
    }

    /** Blank out the password (as typed and as sent in the address) and any address from a text. */
    private function clean(string $text): string
    {
        foreach (array_filter([$this->password, rawurlencode($this->password), urlencode($this->password)]) as $secret) {
            $text = str_replace($secret, '***', $text);
        }

        return preg_replace('#https?://\S+#i', '[address hidden]', $text);
    }
}
