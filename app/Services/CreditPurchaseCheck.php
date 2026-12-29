<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Checks a Razorpay credit purchase before any credits are added, for the two
 * older purchase flows (the website's /owner/verify-payment and the app's
 * /api/owner/credits/verify).
 *
 * A valid signature only proves that the payment belongs to that order. It does
 * not say which package was bought. Both flows used to take the package from the
 * request, so someone could pay for the cheapest package, send the id of the
 * biggest one, and send the same payment again for more credits. Now the package
 * comes from the order Razorpay holds, the amount paid must cover its price, the
 * order must belong to this user, and one payment adds credits only once.
 */
class CreditPurchaseCheck
{
    /**
     * Runs $credit($package) once for a real, paid order of this user. Returns
     * false when this payment had already added its credits (nothing is done
     * again). Throws RuntimeException with a message for the buyer on any problem.
     *
     * @param  callable(object $package): void  $credit
     */
    public function creditOnce(\Razorpay\Api\Api $razorpay, string $orderId, string $paymentId, int $userId, callable $credit): bool
    {
        $lock = Cache::lock('credit-purchase:' . $paymentId, 30);
        if (!$lock->get()) {
            throw new RuntimeException('This payment is already being processed. Please wait a moment.');
        }

        try {
            if ($this->alreadyCredited($paymentId)) {
                return false;
            }

            $package = $this->paidPackage($razorpay, $orderId, $paymentId, $userId);
            $credit($package);

            return true;
        } finally {
            $lock->release();
        }
    }

    public function alreadyCredited(string $paymentId): bool
    {
        return DB::table('wallet_transactions')->where('reference', $paymentId)->exists()
            || DB::table('payments')->where('razorpay_payment_id', $paymentId)->where('status', 'paid')->exists();
    }

    /** The package this order was really paid for. */
    private function paidPackage(\Razorpay\Api\Api $razorpay, string $orderId, string $paymentId, int $userId): object
    {
        try {
            $payment = $razorpay->payment->fetch($paymentId)->toArray();
            $order = $razorpay->order->fetch($orderId)->toArray();
        } catch (\Throwable $e) {
            \Log::warning('Credit purchase: Razorpay lookup failed', ['order' => $orderId, 'payment' => $paymentId, 'error' => $e->getMessage()]);
            throw new RuntimeException('Could not confirm the payment with Razorpay. Please try again or contact support.');
        }

        if (($payment['order_id'] ?? null) !== $orderId || !in_array($payment['status'] ?? '', ['captured', 'authorized'], true)) {
            throw new RuntimeException('This payment is not complete.');
        }

        // The order must have been made for this user: the website puts user_id in the notes,
        // the app puts the owner id in the receipt (credits_<id>_<time>).
        $notes = (array) ($order['notes'] ?? []);
        $receipt = (string) ($order['receipt'] ?? '');
        $forUser = (isset($notes['user_id']) && (int) $notes['user_id'] === $userId)
            || str_starts_with($receipt, 'credits_' . $userId . '_');
        if (!$forUser) {
            \Log::warning('Credit purchase: order belongs to someone else', ['order' => $orderId, 'user' => $userId]);
            throw new RuntimeException('This payment does not belong to your account.');
        }

        $package = DB::table('credit_packages')->where('id', (int) ($notes['package_id'] ?? 0))->first();
        if (!$package) {
            throw new RuntimeException('The package for this payment was not found. Please contact support.');
        }

        $paid = (int) ($payment['amount'] ?? 0);
        if ($paid < (int) round(((float) $package->price_inr) * 100)) {
            \Log::warning('Credit purchase: amount paid is less than the package price', ['order' => $orderId, 'paid' => $paid, 'package' => $package->id]);
            throw new RuntimeException('The amount paid does not match the package price. Please contact support.');
        }

        return $package;
    }
}
