<?php

return [
    'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    // WhatsApp Manager → API Setup page par "WhatsApp Business Account ID" —
    // Phone Number ID ke bilkul upar/neeche hi dikhta hai usi page par.
    'waba_id' => env('WHATSAPP_WABA_ID'),
    'api_version' => env('WHATSAPP_API_VERSION', 'v20.0'),

    // Delivery reports (WhatsAppWebhookController): the verify token typed into Meta's webhook screen, and the
    // App Secret of the Meta app "Pizi" so only calls Meta signed are taken. Both live in the env file only.
    'webhook_verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
    'app_secret' => env('WHATSAPP_APP_SECRET'),

    // Set true only after the "Pay Now" button URL in Meta Business Manager is
    // edited to Dynamic (https://pizi.in/pay/{{1}}) and re-approved.
    'button_is_dynamic' => env('WHATSAPP_BUTTON_IS_DYNAMIC', false),

    // Template names + language must exactly match Meta Business Manager
    // Lang: check business.facebook.com → WhatsApp → Message Templates
    'templates' => [
        'bill_generated'    => ['name' => env('WHATSAPP_TEMPLATE_BILL_GENERATED',    'rent_bill_generated_v3'), 'lang' => 'en'],
        'due_reminder'      => ['name' => env('WHATSAPP_TEMPLATE_DUE_REMINDER',      'rent_due_reminder'),      'lang' => 'en'],
        'payment_confirmed' => ['name' => env('WHATSAPP_TEMPLATE_PAYMENT_CONFIRMED', 'rent_payment_confirmed'), 'lang' => 'en'],
        'kyc_reminder'      => ['name' => env('WHATSAPP_TEMPLATE_KYC_REMINDER',      'tenant_kyc_reminder'),    'lang' => 'en'],
        'account_create'    => ['name' => env('WHATSAPP_TEMPLATE_ACCOUNT_CREATE',    'pizi_account_created_v2'),   'lang' => 'en'],
        'pg_owner_welcome'  => ['name' => env('WHATSAPP_TEMPLATE_PG_OWNER_WELCOME',  'pg_owner_welcome_v2'),    'lang' => 'en'],
        'pg_not_listed'     => ['name' => env('WHATSAPP_TEMPLATE_PG_NOT_LISTED',     'pg_not_listed_v2'), 'lang' => 'en'],
        'new_lead_alert'    => ['name' => env('WHATSAPP_TEMPLATE_NEW_LEAD_ALERT',    'new_lead_alert_v3'), 'lang' => 'en'],

        // Approved 2026-09-01 — new round
        'vacant_room_alert'                => ['name' => 'vacant_room_alert_v2', 'lang' => 'en'],
        'property_verified_alert'          => ['name' => 'property_verified_alert_v2', 'lang' => 'en'],
        'tenant_rent_overdue_owner_alert'  => ['name' => 'tenant_rent_overdue_owner_alert_v2', 'lang' => 'en'],
        'wallet_low_balance'               => ['name' => 'wallet_low_balance_v2', 'lang' => 'en'],
        'complaint_resolved'               => ['name' => 'complaint_resolved_v2', 'lang' => 'en'],
        'agreement_renewal_reminder'       => ['name' => 'agreement_renewal_reminder_v2', 'lang' => 'en'],
        'move_out_refund_status'           => ['name' => 'move_out_refund_status_v2', 'lang' => 'en'],
        'admin_daily_summary'              => ['name' => 'admin_daily_summary_v2', 'lang' => 'en'],
        'payment_gateway_failure_alert'    => ['name' => 'payment_gateway_failure_alert_v2', 'lang' => 'en'],

        // "Download the Pizi Owner app" (Play Store button) for owners who never installed it. Submit with:
        //   php artisan whatsapp:submit-templates --send --only=owner_app_install
        'owner_app_install'                => ['name' => env('WHATSAPP_TEMPLATE_OWNER_APP_INSTALL', 'owner_app_install_v2'), 'lang' => 'en'],

        // "Download the Pizi app" for a tenant the owner just added (tenant app Play Store button). Submit with:
        //   php artisan whatsapp:submit-templates --send --only=tenant_app_invite
        'tenant_app_invite'                => ['name' => env('WHATSAPP_TEMPLATE_TENANT_APP_INVITE', 'tenant_app_invite_v2'), 'lang' => 'en'],

        // Sent once when an owner adds a tenant who still has a security deposit or advance rent to pay. Submit with:
        //   php artisan whatsapp:submit-utility <waba id> --send  (templates that already exist are just refused again)
        'tenant_pending_notice'            => ['name' => env('WHATSAPP_TEMPLATE_TENANT_PENDING_NOTICE', 'tenant_pending_notice_v1'), 'lang' => 'en'],

        // Sent to the owner once the admin starts a Bed Plan deal and the first month is paid from the Bed Wallet.
        'bed_plan_started'                 => ['name' => env('WHATSAPP_TEMPLATE_BED_PLAN_STARTED', 'bed_plan_started_v1'), 'lang' => 'en'],

        // Document-header template for auto-emailed/WhatsApp'd invoices.
        // Must be submitted+approved in Meta with a DOCUMENT header component.
        'invoice_ready'                    => ['name' => 'invoice_ready_v2', 'lang' => 'en'],

        // Sent when admin manually credits an owner's wallet (e.g. the
        // one-time 500-credit free bonus rollout).
        'free_credit_bonus'                => ['name' => 'credit_wallet_update_v2', 'lang' => 'en'],

        // Daily end-of-day count of leads an owner received — only sent to
        // owners who got at least 1 lead that day (see SendOwnerDailyLeadCount).
        // The very first submit attempt actually succeeded on Meta's side
        // (the later "category"/"already exists" errors were just Meta
        // rejecting duplicate re-submissions of this same, already-created
        // template) — it's APPROVED under this exact name, no _v2 needed.
        'owner_daily_lead_count'           => ['name' => 'owner_daily_lead_count_v2', 'lang' => 'en'],
    ],

    // ── what goes out, and how often ────────────────────────────────────────

    // These go to a number at most ONCE A DAY, whatever the message says (reminders and nudges). Every other
    // template is a single event (a bill, a payment...): the same message to the same number is never sent twice
    // in a day, but two different bills on one day both go.
    'once_a_day' => [
        'due_reminder', 'kyc_reminder', 'pg_not_listed', 'vacant_room_alert', 'tenant_rent_overdue_owner_alert',
        'wallet_low_balance', 'agreement_renewal_reminder', 'admin_daily_summary', 'owner_daily_lead_count',
        'owner_app_install', 'tenant_app_invite',
    ],

    // Switched OFF until the admin turns them on (App Messages page): promotions and nudges. Meta bills these
    // as marketing messages, which cost much more than utility messages.
    'default_off' => [
        'owner_app_install', 'tenant_app_invite', 'pg_not_listed', 'vacant_room_alert', 'owner_daily_lead_count',
        // "account created": Meta turned two wordings down as not utility, and the OTP at signup already tells the person
        'account_create',
        // owner "welcome": Meta made it a marketing template, and the owner already sees everything in the app
        'pg_owner_welcome',
    ],

    // For the admin page: what each template is for. kind: utility (a bill, a payment, an account update),
    // reminder, internal (to the Pizi team) or promo (asks someone to do something for us).
    'catalog' => [
        'bill_generated'                  => ['Rent bill ready', 'Tenant', 'utility'],
        'due_reminder'                    => ['Rent due reminder', 'Tenant', 'reminder'],
        'payment_confirmed'               => ['Rent payment received', 'Tenant', 'utility'],
        'kyc_reminder'                    => ['KYC still pending', 'Tenant', 'reminder'],
        'agreement_renewal_reminder'      => ['Rent agreement ending soon', 'Tenant', 'reminder'],
        'complaint_resolved'              => ['Complaint resolved', 'Tenant', 'utility'],
        'move_out_refund_status'          => ['Move-out and deposit refund', 'Tenant', 'utility'],
        'invoice_ready'                   => ['Invoice (PDF)', 'Owner', 'utility'],
        'account_create'                  => ['Account created', 'New user', 'utility'],
        'pg_owner_welcome'                => ['Welcome', 'New owner', 'utility'],
        'property_verified_alert'         => ['Your PG is verified', 'Owner', 'utility'],
        'new_lead_alert'                  => ['New lead for your PG', 'Owner', 'utility'],
        'free_credit_bonus'               => ['Credits added to wallet', 'Owner', 'utility'],
        'wallet_low_balance'              => ['Wallet balance is low', 'Owner', 'reminder'],
        'tenant_rent_overdue_owner_alert' => ['A tenant\'s rent is overdue', 'Owner', 'reminder'],
        'admin_daily_summary'             => ['Daily summary', 'Pizi team', 'internal'],
        'payment_gateway_failure_alert'   => ['Payment gateway failing', 'Pizi team', 'internal'],
        'pg_not_listed'                   => ['"List your PG" nudge (every day)', 'Owner with no PG', 'promo'],
        'vacant_room_alert'               => ['Vacant rooms nudge', 'Owner', 'promo'],
        'owner_daily_lead_count'          => ['Leads received today', 'Owner', 'promo'],
        'owner_app_install'               => ['Download the owner app', 'Owner without the app', 'promo'],
        'tenant_app_invite'               => ['Download the tenant app', 'New tenant', 'promo'],
        'tenant_pending_notice'           => ['Pending deposit / advance rent', 'New tenant', 'utility'],
        'bed_plan_started'                => ['Bed Plan started', 'Owner', 'utility'],
    ],
];
