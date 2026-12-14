<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

/**
 * Right after an owner adds a tenant, the tenant gets one WhatsApp message that says what is still pending: the rest of the
 * security deposit and/or of the advance rent. Nothing is sent when nothing is pending. It never blocks or breaks adding
 * a tenant: it goes out after the answer is sent, and a failure is only logged.
 */
class TenantPendingNoticeService
{
    public const TEMPLATE = 'tenant_pending_notice';

    /** Send after the response has gone out, so the owner never waits for WhatsApp. */
    public static function queue(int $tenantId): void
    {
        app()->terminating(function () use ($tenantId) {
            app(self::class)->send($tenantId);
        });
    }

    /** @return string sent | none | off | skipped | failed */
    public function send(int $tenantId): string
    {
        try {
            $wa = app(WhatsAppService::class);
            if ($wa->isOff(self::TEMPLATE)) {
                return 'off';
            }
            $tenant = Tenant::with('property')->find($tenantId);
            if (!$tenant) {
                return 'skipped';
            }
            $items = $tenant->pendingItems();
            if (!$items) {
                return 'none';
            }
            $phone = substr(preg_replace('/\D+/', '', (string) $tenant->phone), -10);
            if (strlen($phone) < 10) {
                return 'skipped';
            }

            // "Security deposit ₹9,000 and advance rent ₹6,000": one line, as WhatsApp does not allow line breaks in a value
            $parts = [];
            foreach ($items as $n => $i) {
                $parts[] = ($n === 0 ? $i['label'] : lcfirst($i['label'])) . ' ₹' . number_format($i['amount']);
            }
            $text = count($parts) > 1 ? implode(', ', array_slice($parts, 0, -1)) . ' and ' . end($parts) : $parts[0];

            $result = $wa->sendTemplate($phone, self::TEMPLATE, [
                trim((string) $tenant->name) ?: 'there',
                trim((string) ($tenant->property?->name ?? 'your PG')),
                $text,
            ]);
            if (empty($result['ok'])) {
                Log::warning('Tenant pending notice not sent', ['tenant_id' => $tenantId, 'result' => $result['message'] ?? null]);

                return 'failed';
            }

            return 'sent';
        } catch (\Throwable $e) {
            Log::warning('Tenant pending notice error: ' . $e->getMessage(), ['tenant_id' => $tenantId]);

            return 'failed';
        }
    }
}
