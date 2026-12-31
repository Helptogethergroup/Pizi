<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Meta's WhatsApp webhook: after a message is accepted, Meta reports here whether it reached the phone, was read,
 * or failed and why. Only statuses are kept; messages people write to the Pizi number are not stored.
 *
 * Setup on Meta's side (developers.facebook.com → app "Pizi" → WhatsApp → Configuration → Webhook):
 *   Callback URL  https://pizi.in/api/webhooks/whatsapp
 *   Verify token  the value of WHATSAPP_WEBHOOK_VERIFY_TOKEN (any long random text, same in the env file)
 *   then subscribe the "messages" field.
 * WHATSAPP_APP_SECRET is the app's App Secret (App settings → Basic). When it is set, a call Meta did not sign with
 * it (X-Hub-Signature-256) is refused.
 */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $token = (string) config('whatsapp.webhook_verify_token');
        if (
            $token !== ''
            && $request->query('hub_mode') === 'subscribe'
            && hash_equals($token, (string) $request->query('hub_verify_token'))
        ) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request)
    {
        $secret = (string) config('whatsapp.app_secret');
        if ($secret !== '') {
            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
            if (!hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
                Log::warning('WhatsApp webhook: signature does not match WHATSAPP_APP_SECRET, ignored', ['ip' => $request->ip()]);

                return response('Invalid signature', 403);
            }
        }

        $ourNumber = (string) config('whatsapp.phone_number_id');
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? null) !== 'messages') {
                    continue;
                }
                $value = (array) ($change['value'] ?? []);
                // another number on the same Meta app is not ours to report on
                $number = (string) ($value['metadata']['phone_number_id'] ?? '');
                if ($ourNumber !== '' && $number !== '' && $number !== $ourNumber) {
                    continue;
                }
                foreach (array_slice((array) ($value['statuses'] ?? []), 0, 500) as $status) {
                    if (is_array($status)) {
                        WhatsAppDelivery::report($status);
                    }
                }
            }
        }

        // Meta wants a quick 200 whatever happened, or it retries and in the end switches the webhook off
        return response('EVENT_RECEIVED', 200);
    }
}
