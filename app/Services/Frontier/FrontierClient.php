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

    /**
     * Puts money on a meter (the owner has collected it from the tenant). Returns Frontier's reply code and a text.
     *
     * @return array{code: string, ok: bool, pending: bool, message: string}
     */
    public function recharge(int $propertyId, int $meterId, string $requestId, float $amount): array
    {
        $result = $this->post((array) config('frontier.recharge_endpoints', ['recharge']), [
            'pid' => $propertyId, 'mid' => $meterId, 'requestid' => $requestId, 'amount' => number_format($amount, 2, '.', ''),
        ]);

        return $this->reply($result, [
            '0' => 'Recharge done.', '01' => 'Recharge started, Frontier is still working on it.', '02' => 'Frontier already has this request.',
            '03' => 'The earlier recharge of this meter is still in progress. Try again in a few minutes.',
            '04' => 'Frontier refused the amount (check its minimum amount and package).', '05' => 'Frontier says the package of this meter is invalid.',
            '06' => 'Frontier is busy. Try again in a minute.', '07' => 'Frontier is not available right now.', '08' => 'Frontier could not do it.',
        ]);
    }

    /** Switches the power of one meter on or off. @return array{code: string, ok: bool, pending: bool, message: string} */
    public function supply(string $onOrOff, int $propertyId, int $meterId, string $requestId): array
    {
        $endpoints = (array) (config('frontier.supply_endpoints')[$onOrOff] ?? []);
        $result = $this->post($endpoints, ['pid' => $propertyId, 'mid' => $meterId, 'requestid' => $requestId]);

        return $this->reply($result, [
            '0' => 'Done: the request was sent to the meter.', '01' => 'The request was sent, Frontier is still working on it.', '02' => 'Frontier already has this request.',
            '03' => 'Frontier did not accept this command.', '04' => 'Frontier says this meter is invalid.', '05' => 'Frontier says this property is invalid.',
            '06' => 'Frontier is busy. Try again in a minute.', '07' => 'Frontier is not available right now.', '08' => 'Frontier could not do it.',
            '09' => 'The meter does not have enough balance.',
        ]);
    }

    // ── plumbing ─────────────────────────────────────────────────────────

    /** A form POST. The first address that is not a 404 is used. */
    private function post(array $endpoints, array $form): array
    {
        $form += ['username' => $this->username, 'password' => $this->password];
        // the document spells the fields two ways: send both, a field Frontier does not know is ignored
        $form += ['PropertyID' => $form['pid'] ?? null, 'MeterID' => $form['mid'] ?? null, 'RequestID' => $form['requestid'] ?? null, 'Amount' => $form['amount'] ?? null];
        $form = array_filter($form, fn ($v) => $v !== null);

        foreach (array_values($endpoints) as $i => $endpoint) {
            $url = rtrim($this->baseUrl, '/') . '/' . rawurlencode($endpoint);
            try {
                $response = Http::timeout($this->timeout)->asForm()->acceptJson()->post($url, $form);
            } catch (\Throwable $e) {
                throw new FrontierException($this->clean('Could not reach Frontier: ' . $e->getMessage()));
            }
            if ($response->status() === 404) {
                if (isset($endpoints[$i + 1])) {
                    continue;
                }
                throw new FrontierException('Frontier does not know this action (its address was not found). Ask Frontier for the exact address.');
            }
            if (!$response->successful()) {
                throw new FrontierException($response->status() === 401 || $response->status() === 403
                    ? 'Frontier refused this login or server address (HTTP ' . $response->status() . ').'
                    : 'Frontier answered HTTP ' . $response->status() . '.');
            }
            $json = $response->json();
            if (!is_array($json)) {
                throw new FrontierException('Frontier sent an answer that is not readable.');
            }

            return $json;
        }

        throw new FrontierException('Frontier does not know this action.');
    }

    private function reply(array $json, array $texts): array
    {
        $result = (array) ($json['result'] ?? []);
        $code = (string) ($result['replycode'] ?? ($json['status'] === 'success' ? '0' : '08'));
        $ok = in_array($code, ['0', '00'], true) && ($json['status'] ?? '') === 'success';
        $pending = $code === '01';
        $code = $code === '00' ? '0' : $code;

        return ['code' => $code, 'ok' => $ok, 'pending' => $pending, 'message' => $texts[$code] ?? ('Frontier answered code ' . $code . '.')];
    }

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
