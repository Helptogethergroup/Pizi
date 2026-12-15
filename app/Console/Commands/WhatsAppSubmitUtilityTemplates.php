<?php

namespace App\Console\Commands;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Submits plain, transactional versions of the WhatsApp templates that Meta turned into costly MARKETING ones, plus
 * the signup and invoice templates that were rejected or could not be copied. Each says only what happened (no
 * thanks, no "recharge now", no emoji), which is what Meta needs to accept it as UTILITY. They are submitted with
 * category UTILITY and no automatic category change: if Meta still sees marketing, it rejects instead of billing more.
 *
 * Until Meta approves a new one, config/whatsapp.php falls back to the older template, so nothing stops meanwhile.
 */
class WhatsAppSubmitUtilityTemplates extends Command
{
    protected $signature = 'whatsapp:submit-utility
                            {waba : The WhatsApp Business Account ID the number belongs to}
                            {--send : Really submit them to Meta (without it, only a list is shown)}';
    protected $description = 'Submit transactional (utility) versions of the marketing, rejected and missing WhatsApp templates';

    /** name => [body text, example values (in order of {{1}}...), kind] */
    public function templates(): array
    {
        return [
            'pizi_account_created_v2' => [
                'Hi {{1}}, a Pizi account has been created using the mobile number {{2}}. If this was not you, please contact Pizi support.',
                ['Rajesh', '9876543210'],
            ],
            'pg_owner_welcome_v2' => [
                'Your Pizi owner account is ready. To list your PG, open the Pizi Owner app and add your property details.',
                [],
            ],
            'new_lead_alert_v3' => [
                'Hi {{1}}, a new enquiry has been received for your property "{{2}}" from {{3}} (budget: {{4}}). Open the Pizi Owner app to see the lead.',
                ['Rajesh', 'Sunrise PG', 'Amit', 'Rs 8,000'],
            ],
            'wallet_low_balance_v2' => [
                'Hi {{1}}, your Pizi wallet balance is now {{2}} credits.',
                ['Rajesh', '30'],
            ],
            'credit_wallet_update_v2' => [
                'Hi {{1}}, {{2}} credits have been added to your Pizi wallet.',
                ['Rajesh', '500'],
            ],
            'property_verified_alert_v2' => [
                'Hi {{1}}, your property "{{2}}" has been verified and is now live on Pizi. You can view it here: {{3}} Please check that all the details are correct.',
                ['Rajesh', 'Sunrise PG', 'https://pizi.in/pg/sunrise-pg'],
            ],
            'admin_daily_summary_v2' => [
                'Pizi daily summary for {{1}}: new signups {{2}}, new leads {{3}}, payments received Rs {{4}}. This is the end of the summary.',
                ['1 Dec 2026', '5', '23', '48000'],
            ],
            // The older versions of these five were written in Hinglish; every message must be plain English.
            'tenant_rent_overdue_owner_alert_v2' => [
                'Hi {{1}}, your tenant {{2}} (Room {{3}}) has a pending rent of Rs {{4}}, overdue by {{5}} days. Open the Pizi Owner app to follow up.',
                ['Rajesh', 'Amit Kumar', '204', '8500', '5'],
            ],
            'complaint_resolved_v2' => [
                'Hi {{1}}, your complaint "{{2}}" has been resolved. If the issue continues, you can raise it again from your dashboard.',
                ['Amit', 'Water leakage in bathroom'],
            ],
            'agreement_renewal_reminder_v2' => [
                'Hi {{1}}, your rent agreement is expiring on {{2}}. Please contact your PG owner to get it renewed.',
                ['Amit', '15 Oct 2026'],
            ],
            'move_out_refund_status_v2' => [
                'Hi {{1}}, we have received your move-out request. Your security deposit of Rs {{2}} will be refunded within {{3}} days.',
                ['Amit', '10000', '7'],
            ],
            'payment_gateway_failure_alert_v2' => [
                'Alert: {{2}} payments have failed in the last {{1}} hours (gateway: {{3}}). Please check immediately.',
                ['6', '2', 'Razorpay'],
            ],
            // Three that used to be marketing. Written as plain facts about the person's own account, each sent after
            // something happened; Meta decides the category, and if it still says marketing the message stays switched off.
            'tenant_app_invite_v2' => [
                'Hi {{1}}, your PG owner has added you as a tenant on Pizi. You can see your rent bills and payments in the Pizi app: https://play.google.com/store/apps/details?id=com.pizi.india',
                ['Rahul'],
            ],
            // After an owner adds a tenant: thanks, and the part of the deposit / advance rent still to be paid.
            'tenant_pending_notice_v1' => [
                'Hi {{1}}, thank you for being part of Pizi. You have been added as a tenant at {{2}}. These amounts are still pending with your PG owner: {{3}}. Please pay them to your PG owner. If you have already paid, you can ignore this message.',
                ['Rahul', 'Sunrise PG', 'Security deposit ₹9,000 and advance rent ₹6,000'],
            ],
            // After the admin starts a Bed Plan deal and the first month is paid from the owner's Bed Wallet.
            'bed_plan_started_v1' => [
                'Hi {{1}}, your Pizi Bed Plan has started. Charge: Rs {{2}} per {{3}} every month, taken from your Bed Wallet. Rs {{4}} was charged today and your plan is paid until {{5}}. You can see the details in the Pizi Owner app.',
                ['Rajesh', '100', 'bed', '8400.00', '15 Jan 2027'],
            ],
            'owner_daily_lead_count_v2' => [
                'Hi {{1}}, {{2}} new enquiries were received for your properties on {{3}}. Open the Pizi Owner app to see them.',
                ['Rajesh', '5', '3 Dec 2026'],
            ],
            'vacant_room_alert_v2' => [
                'Hi {{1}}, your property "{{2}}" has {{3}} room(s) marked vacant, and its details were last updated {{4}} days ago. You can update them in the Pizi Owner app.',
                ['Rajesh', 'Sunrise PG', '2', '18'],
            ],
            // The last two promotions, worded as plain facts about the owner's own account. Meta decides; if it still says
            // marketing they stay switched off.
            'owner_app_install_v2' => [
                'Hi {{1}}, the enquiries and rent details of your PG on Pizi are available in your Pizi Owner account. You can view and manage them in the Pizi Owner app: https://play.google.com/store/apps/details?id=com.pizi_owner.india',
                ['Rajesh'],
            ],
            'pg_not_listed_v2' => [
                'Hi {{1}}, your Pizi owner account does not have a property added yet. You can add your PG from the Pizi Owner app to complete your account setup.',
                ['Rajesh'],
            ],
            // the invoice goes as a PDF: the template has a document header, which needs a sample PDF
            'invoice_ready_v2' => [
                'Hi {{1}}, your Pizi invoice {{2}} for Rs {{3}} is attached.',
                ['Rajesh', 'INV-1001', '2360.00'],
                'document',
            ],
        ];
    }

    public function handle(): int
    {
        $token = config('whatsapp.access_token');
        $waba = (string) $this->argument('waba');
        if (!$token || !$waba) {
            $this->error('Need WHATSAPP_ACCESS_TOKEN and the account ID.');

            return self::FAILURE;
        }
        $base = 'https://graph.facebook.com/' . config('whatsapp.api_version', 'v20.0') . '/';

        $existing = Http::withToken($token)->timeout(30)->get($base . $waba . '/message_templates', ['fields' => 'name', 'limit' => 200]);
        if (!$existing->successful()) {
            $this->error('Meta said: ' . ($existing->json('error.message') ?: $existing->body()));

            return self::FAILURE;
        }
        $have = collect($existing->json('data', []))->pluck('name')->flip();

        $todo = [];
        foreach ($this->templates() as $name => $t) {
            if ($have->has($name)) {
                $this->line("  already there: {$name}");
                continue;
            }
            $todo[$name] = $t;
        }

        $this->info('To submit (' . count($todo) . '):');
        foreach ($todo as $name => $t) {
            $this->line("  {$name}\n      " . $t[0]);
        }
        if (!$this->option('send')) {
            $this->warn('Nothing was sent to Meta. Add --send to submit these for real.');

            return self::SUCCESS;
        }

        $failed = 0;
        foreach ($todo as $name => $t) {
            $components = [];
            if (($t[2] ?? null) === 'document') {
                $handle = $this->sampleHandle($token, $base);
                if (!$handle) {
                    $this->line("  FAIL  {$name}  -> could not upload the sample PDF");
                    $failed++;
                    continue;
                }
                $components[] = ['type' => 'HEADER', 'format' => 'DOCUMENT', 'example' => ['header_handle' => [$handle]]];
            }
            $body = ['type' => 'BODY', 'text' => $t[0]];
            if ($t[1]) {
                $body['example'] = ['body_text' => [$t[1]]];
            }
            $components[] = $body;

            $response = Http::withToken($token)->timeout(30)->post($base . $waba . '/message_templates', [
                'name' => $name, 'language' => 'en', 'category' => 'UTILITY',
                'allow_category_change' => false, 'components' => $components,
            ]);
            if ($response->successful()) {
                $this->line("  OK    {$name}  -> " . ($response->json('status') ?? 'submitted') . ' (' . ($response->json('category') ?? 'UTILITY') . ')');
            } else {
                $failed++;
                $this->line("  FAIL  {$name}  -> " . ($response->json('error.error_user_msg') ?: $response->json('error.message') ?: $response->body()));
            }
        }
        $this->info(count($todo) - $failed . ' submitted, ' . $failed . ' failed. Meta now reviews them (minutes to a day).');

        return self::SUCCESS;
    }

    /** Uploads a small sample PDF to Meta (their "resumable upload") and returns the handle a document header needs. */
    private function sampleHandle(string $token, string $base): ?string
    {
        $pdf = Pdf::loadHTML('<h2>Sample invoice</h2><p>INV-1001</p><p>Total: Rs 2360.00</p>')->output();
        $appId = Http::get($base . 'debug_token', ['input_token' => $token, 'access_token' => $token])->json('data.app_id');
        if (!$appId) {
            return null;
        }
        $session = Http::withToken($token)->asForm()->post($base . $appId . '/uploads', [
            'file_length' => strlen($pdf), 'file_type' => 'application/pdf', 'file_name' => 'sample-invoice.pdf',
        ])->json('id');
        if (!$session) {
            return null;
        }

        return Http::withHeaders(['Authorization' => 'OAuth ' . $token, 'file_offset' => '0'])
            ->withBody($pdf, 'application/pdf')->post($base . $session)->json('h');
    }
}
