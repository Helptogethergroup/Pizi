<?php

namespace App\Services;

use App\Models\RentBill;

/**
 * A cash rent payment is only saved once the tenant has given the owner (or PG manager) the OTP
 * that was sent to the tenant's own phone. That proves the tenant is there and agrees that the cash was handed over.
 */
class CashPaymentOtp
{
    public const PURPOSE = 'rent_cash';

    public static function needed(?string $method): bool
    {
        return $method === 'cash';
    }

    public function send(RentBill $bill): array
    {
        $phone = $this->phoneOf($bill);
        if ($phone === null) {
            return ['ok' => false, 'message' => 'This tenant has no valid phone number, so the OTP cannot be sent.'];
        }

        return app(OtpService::class)->send($phone, 'phone', self::PURPOSE);
    }

    public function verify(RentBill $bill, string $otp): array
    {
        $phone = $this->phoneOf($bill);
        if ($phone === null) {
            return ['ok' => false, 'message' => 'This tenant has no valid phone number.'];
        }

        return app(OtpService::class)->verify($phone, trim($otp), self::PURPOSE);
    }

    private function phoneOf(RentBill $bill): ?string
    {
        $digits = substr(preg_replace('/\D/', '', (string) $bill->tenant?->phone), -10);

        return strlen($digits) === 10 ? $digits : null;
    }
}
