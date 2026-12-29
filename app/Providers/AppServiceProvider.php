<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (env('APP_ENV') === 'production') {
            URL::forceScheme('https');
        }

        $this->rateLimits();

        // Local dev: fix SSL certificate for Razorpay / external API cURL calls.
        // XAMPP ka default curl-ca-bundle.crt outdated hota hai — cURL error 60 aata hai.
        // cacert.pem ko storage/app/ mein download karo:
        //   Invoke-WebRequest -Uri "https://curl.se/ca/cacert.pem" -OutFile "storage/app/cacert.pem"
        if (app()->environment('local')) {
            // Priority 1: project ke andar ka cert (recommended)
            $projectCert = storage_path('app/cacert.pem');
            // Priority 2: XAMPP ka cert (agar download kiya ho)
            $xamppCert   = 'C:/xampp/apache/bin/curl-ca-bundle.crt';

            $caBundle = file_exists($projectCert) ? $projectCert : (file_exists($xamppCert) ? $xamppCert : null);

            if ($caBundle) {
                ini_set('curl.cainfo', $caBundle);
                ini_set('openssl.cafile', $caBundle);
            }
        }
    }

    /**
     * How often the doors that need no login may be knocked on (used as throttle:<name> in the routes).
     * Login and OTP limits count per phone/email typed in, so one person's tries never block someone
     * else; the per-address limits are kept high in case many visitors arrive from one address.
     */
    private function rateLimits(): void
    {
        $who = fn (Request $r): string => sha1(strtolower(trim((string) (
            $r->input('identifier') ?? $r->input('email') ?? $r->input('phone') ?? $r->input('mobile') ?? ''
        ))));

        // Password tries: 5 a minute for one account from one place, 30 an hour for one account in all.
        RateLimiter::for('pizi-login', fn (Request $r) => [
            Limit::perMinute(5)->by('login:' . $who($r) . '|' . $r->ip()),
            Limit::perHour(30)->by('login-acct:' . $who($r)),
            Limit::perMinute(60)->by('login-ip:' . $r->ip()),
        ]);

        // Sending an OTP costs an SMS: 5 in 10 minutes and 10 an hour to one number.
        RateLimiter::for('pizi-otp-send', fn (Request $r) => [
            Limit::perMinutes(10, 5)->by('otp:' . $who($r)),
            Limit::perHour(10)->by('otp-hour:' . $who($r)),
            Limit::perMinute(30)->by('otp-ip:' . $r->ip()),
        ]);

        // Typing the OTP in (each OTP also allows only a few wrong tries, see OtpService).
        RateLimiter::for('pizi-otp-verify', fn (Request $r) => [
            Limit::perMinutes(10, 10)->by('otp-check:' . $who($r)),
            Limit::perMinute(60)->by('otp-check-ip:' . $r->ip()),
        ]);

        RateLimiter::for('pizi-register', fn (Request $r) => [
            Limit::perMinutes(10, 5)->by('register:' . $who($r)),
            Limit::perMinute(20)->by('register-ip:' . $r->ip()),
        ]);

        RateLimiter::for('pizi-password-reset', fn (Request $r) => [
            Limit::perMinutes(15, 3)->by('reset:' . $who($r)),
            Limit::perMinute(20)->by('reset-ip:' . $r->ip()),
        ]);

        // Public forms (enquiry, contact, review): stops bots filling the leads list with junk.
        // A form with a phone/email counts per that phone/email; one without counts per address.
        RateLimiter::for('pizi-form', function (Request $r) {
            $typed = trim((string) ($r->input('identifier') ?? $r->input('email') ?? $r->input('phone') ?? $r->input('mobile') ?? ''));

            return [
                $typed !== ''
                    ? Limit::perMinutes(10, 5)->by('form:' . sha1(strtolower($typed)) . '|' . $r->path())
                    : Limit::perMinutes(10, 10)->by('form-anon:' . $r->ip() . '|' . $r->path()),
                Limit::perMinute(30)->by('form-ip:' . $r->ip()),
            ];
        });

        // The AI chat answers cost money per message.
        RateLimiter::for('pizi-chat', fn (Request $r) => [
            Limit::perMinute(10)->by('chat:' . sha1((string) $r->input('session_id', '')) . '|' . $r->ip()),
            Limit::perMinute(60)->by('chat-ip:' . $r->ip()),
        ]);
    }
}
