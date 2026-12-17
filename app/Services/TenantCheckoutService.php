<?php

namespace App\Services;

use App\Models\Bed;
use App\Models\RentBill;
use App\Models\Tenant;
use App\Models\TenantCheckout;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tenant checkout, the same for the website and the app:
 *  1. what is known when the tenant leaves (deposit held, unpaid bills, last month's rent, lock-in, notice)
 *  2. complete: room check, final account, money settled now, the tenant's OTP; the tenant becomes Left and the bed is freed
 *  3. later money (a refund given after some days, or what the tenant still owes)
 *
 * The deposit pays the account first; unpaid rent bills are closed with the money that covers them,
 * the rest of the account (last month's rent, electricity, damage) stays in the checkout itself.
 */
class TenantCheckoutService
{
    public const OTP_PURPOSE = 'checkout';

    public const CHECKLIST = [
        'Room and bed checked',
        'Room keys returned',
        'Cupboard / locker key returned',
        'Mattress, pillow and bedsheet returned',
        'Electricity meter read',
        'Belongings taken, room empty',
    ];

    public const METHODS = [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'bank_transfer' => 'Bank transfer',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    /** What the checkout form starts with for this tenant, leaving on $date. */
    public function prepare(Tenant $tenant, ?Carbon $date = null): array
    {
        $date = ($date ?? ($tenant->notice_date ?: now()))->copy()->startOfDay();
        $held = $this->depositHeld($tenant);

        $bills = RentBill::where('tenant_id', $tenant->id)->where('due_amount', '>', 0)
            ->orderBy('month')->get(['id', 'month', 'due_amount', 'total_amount', 'notes']);

        $charges = $bills->map(fn ($b) => [
            'type' => 'bill',
            'label' => 'Unpaid bill · ' . $b->month_label,
            'amount' => round((float) $b->due_amount, 2),
            'bill_id' => $b->id,
        ])->values()->all();

        // the last month is charged in full; nothing is added when that month already has a bill
        $month = $date->format('Y-m');
        $hasBill = RentBill::withTrashed()->where('tenant_id', $tenant->id)->where('month', $month)->exists();
        if (!$hasBill && (float) $tenant->monthly_rent > 0) {
            $charges[] = ['type' => 'rent', 'label' => 'Rent for ' . $date->format('M Y') . ' (full month)', 'amount' => round((float) $tenant->monthly_rent, 2)];
        }

        // leaving before the lock-in ends: the deposit is kept
        $lockEnd = $tenant->lockInEndsOn();
        $forfeits = $lockEnd !== null && $held > 0 && $date->lt($lockEnd->copy()->startOfDay());
        if ($forfeits) {
            $charges[] = ['type' => 'lockin', 'label' => 'Deposit kept: left before the lock-in ended on ' . $lockEnd->format('d M Y'), 'amount' => $held];
        }

        $noticeDays = $tenant->notice_given_on ? (int) $tenant->notice_given_on->diffInDays($date, false) : null;
        $agreed = (int) $tenant->notice_period_days;
        $lastMeter = DB::table('meter_readings')->where('tenant_id', $tenant->id)->orderByDesc('read_on')->orderByDesc('id')->value('reading');

        return [
            'date' => $date,
            'deposit_held' => $held,
            'deposit_agreed' => (float) $tenant->security_deposit,
            'lock_end' => $lockEnd,
            'forfeits' => $forfeits,
            'notice_given_on' => $tenant->notice_given_on,
            'notice_days_given' => $noticeDays,
            'notice_agreed' => $agreed ?: null,
            'no_notice' => $tenant->status !== 'notice_period',
            'short_notice' => $agreed > 0 && ($noticeDays === null || $noticeDays < $agreed),
            'bills_due' => round((float) $bills->sum('due_amount'), 2),
            'charges' => $charges,
            'refund_days' => $tenant->deposit_refund_days,
            'checklist' => array_map(fn ($l) => ['label' => $l, 'ok' => true, 'note' => null], self::CHECKLIST),
            'last_meter' => $lastMeter !== null ? (float) $lastMeter : null,
        ];
    }

    /** The deposit the owner holds now: the deposit ledger when it is used for this tenant, otherwise what was paid. */
    public function depositHeld(Tenant $tenant): float
    {
        $entries = DB::table('deposit_entries')->where('tenant_id', $tenant->id)->get(['type', 'amount']);
        if ($entries->isNotEmpty()) {
            $in = (float) $entries->where('type', 'received')->sum('amount');
            $out = (float) $entries->whereIn('type', ['deduction', 'refund'])->sum('amount');

            return round(max(0, $in - $out), 2);
        }

        return round((float) ($tenant->security_deposit_paid ?? $tenant->security_deposit ?? 0), 2);
    }

    public function sendOtp(Tenant $tenant): array
    {
        $phone = $this->phoneOf($tenant);
        if ($phone === null) {
            return ['ok' => false, 'message' => 'This tenant has no valid phone number, so the OTP cannot be sent.'];
        }

        return app(OtpService::class)->send($phone, 'phone', self::OTP_PURPOSE);
    }

    public function verifyOtp(Tenant $tenant, string $otp): array
    {
        $phone = $this->phoneOf($tenant);
        if ($phone === null) {
            return ['ok' => false, 'message' => 'This tenant has no valid phone number.'];
        }

        return app(OtpService::class)->verify($phone, trim($otp), self::OTP_PURPOSE);
    }

    /**
     * The tenant leaves. $in is already validated:
     *  checkout_date, reason, checklist[{label, ok, note}], meter_reading, photos[{path, caption}],
     *  charges[{type, label, amount, bill_id?}], refund_days, paid_now, method, reference,
     *  confirmed_by (otp|owner), confirm_note, notes
     *
     * $confirm runs after every check has passed and before anything is saved (the tenant's OTP is checked there,
     * so a mistake elsewhere in the form does not use up the OTP); it throws RuntimeException to stop.
     *
     * @throws RuntimeException a message that is safe to show
     */
    public function complete(Tenant $tenant, array $in, int $userId, ?callable $confirm = null): TenantCheckout
    {
        if ($tenant->status === 'left') {
            throw new RuntimeException('This tenant has already moved out.');
        }

        $date = Carbon::parse($in['checkout_date'])->startOfDay();
        $prep = $this->prepare($tenant, $date);
        $held = $prep['deposit_held'];

        // unpaid bills always come from the bills themselves; the owner sets every other line
        $charges = collect($prep['charges'])->where('type', 'bill')->values()->all();
        foreach ($in['charges'] ?? [] as $c) {
            $type = $c['type'] ?? 'other';
            $amount = round((float) ($c['amount'] ?? 0), 2);
            if ($type === 'bill' || $amount <= 0) {
                continue;
            }
            if (!isset(TenantCheckout::CHARGE_TYPES[$type])) {
                $type = 'other';
            }
            $label = trim((string) ($c['label'] ?? '')) ?: TenantCheckout::CHARGE_TYPES[$type];
            $charges[] = ['type' => $type, 'label' => mb_substr($label, 0, 150), 'amount' => $amount];
        }

        $total = round(array_sum(array_column($charges, 'amount')), 2);
        $net = round($held - $total, 2);
        $paidNow = round((float) ($in['paid_now'] ?? 0), 2);
        if ($paidNow > abs($net) + 0.009) {
            throw new RuntimeException($net >= 0
                ? 'You can return at most ₹' . number_format($net) . '.'
                : 'The tenant owes ₹' . number_format(-$net) . '; the amount paid cannot be more.');
        }
        if ($paidNow > 0 && empty($in['method'])) {
            throw new RuntimeException('Choose how the money was paid (cash, UPI, bank...).');
        }

        $balance = round(abs($net) - $paidNow, 2);
        $settlement = $balance <= 0.009 ? 'settled' : ($net > 0 ? 'refund_pending' : 'due_from_tenant');
        $refundDays = isset($in['refund_days']) && $in['refund_days'] !== '' && $in['refund_days'] !== null ? (int) $in['refund_days'] : null;
        if ($settlement === 'refund_pending' && $refundDays === null) {
            throw new RuntimeException('Write in how many days the deposit will be returned.');
        }

        $payments = $paidNow > 0 ? [$this->payment($paidNow, $in, $userId, $date)] : [];

        if ($confirm) {
            $confirm();
        }

        return DB::transaction(function () use ($tenant, $in, $userId, $date, $prep, $held, $charges, $total, $net, $paidNow, $balance, $settlement, $refundDays, $payments) {
            $bed = Bed::where('tenant_id', $tenant->id)->first();

            $checkout = TenantCheckout::create([
                'owner_id' => $tenant->owner_id,
                'tenant_id' => $tenant->id,
                'property_id' => $tenant->property_id,
                'bed_id' => $bed?->id,
                'room_number' => $tenant->room_number,
                'bed_number' => $tenant->bed_number,
                'created_by' => $userId,
                'checkout_date' => $date->toDateString(),
                'reason' => $in['reason'] ?? $tenant->notice_reason,
                'notice_given_on' => $tenant->notice_given_on,
                'short_notice' => $prep['short_notice'],
                'checklist' => $this->cleanChecklist($in['checklist'] ?? []),
                'meter_reading' => $in['meter_reading'] ?? null,
                'photos' => array_values($in['photos'] ?? []),
                'charges' => $charges,
                'deposit_held' => $held,
                'total_charges' => $total,
                'net_amount' => $net,
                'bills_settled' => 0,
                'payments' => $payments,
                'paid_total' => $paidNow,
                'balance' => $balance,
                'settlement' => $settlement,
                'refund_days' => $refundDays,
                'refund_due_on' => $settlement === 'refund_pending' ? $date->copy()->addDays($refundDays)->toDateString() : null,
                'confirmed_by' => ($in['confirmed_by'] ?? 'otp') === 'owner' ? 'owner' : 'otp',
                'confirm_note' => $in['confirm_note'] ?? null,
                'confirmed_at' => now(),
                'notes' => $in['notes'] ?? null,
            ]);

            $this->settleBills($checkout, $userId);

            // the deposit ledger (when it is kept for this tenant) gets the deduction and the refund
            if (DB::table('deposit_entries')->where('tenant_id', $tenant->id)->exists()) {
                $cut = min($total, $held);
                if ($cut > 0) {
                    $this->ledger($checkout, 'deduction', $cut, $date, 'Checkout: account settled from the deposit');
                }
                if ($net > 0 && $paidNow > 0) {
                    $this->ledger($checkout, 'refund', $paidNow, $date, 'Checkout: deposit returned');
                }
            }

            if ($in['meter_reading'] ?? null) {
                DB::table('meter_readings')->insert([
                    'owner_id' => $tenant->owner_id, 'tenant_id' => $tenant->id,
                    'reading' => $in['meter_reading'], 'read_on' => $date->toDateString(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $tenant->update(array_filter([
                'status' => 'left',
                'move_out_date' => $date->toDateString(),
                'deposit_refund_days' => $refundDays ?? $tenant->deposit_refund_days,
            ], fn ($v) => $v !== null));

            Bed::where('tenant_id', $tenant->id)->update(['tenant_id' => null, 'status' => 'vacant', 'occupied_since' => null]);

            if ($settlement === 'refund_pending' && $tenant->phone) {
                try {
                    app(WhatsAppService::class)->sendTemplate($tenant->phone, 'move_out_refund_status', [$tenant->name, number_format($balance, 0), $refundDays]);
                } catch (\Throwable $e) {
                    \Log::warning('Checkout WhatsApp failed: ' . $e->getMessage());
                }
            }

            return $checkout;
        });
    }

    /**
     * Money moved after the checkout: the deposit returned later, or what the tenant still owed.
     *
     * @throws RuntimeException
     */
    public function addPayment(TenantCheckout $checkout, array $in, int $userId): TenantCheckout
    {
        $amount = round((float) ($in['amount'] ?? 0), 2);
        if ($checkout->settlement === 'settled' || (float) $checkout->balance <= 0.009) {
            throw new RuntimeException('This checkout is already settled.');
        }
        if ($amount <= 0 || $amount > (float) $checkout->balance + 0.009) {
            throw new RuntimeException('Enter an amount up to ₹' . number_format((float) $checkout->balance) . '.');
        }

        return DB::transaction(function () use ($checkout, $in, $userId, $amount) {
            $date = Carbon::parse($in['paid_on'] ?? now())->startOfDay();
            $payments = $checkout->payments ?? [];
            $payments[] = $this->payment($amount, $in, $userId, $date);
            $balance = round((float) $checkout->balance - $amount, 2);

            $checkout->update([
                'payments' => $payments,
                'paid_total' => round((float) $checkout->paid_total + $amount, 2),
                'balance' => max(0, $balance),
                'settlement' => $balance <= 0.009 ? 'settled' : $checkout->settlement,
            ]);

            if ($checkout->isRefund()) {
                if (DB::table('deposit_entries')->where('tenant_id', $checkout->tenant_id)->exists()) {
                    $this->ledger($checkout, 'refund', $amount, $date, 'Checkout: deposit returned');
                }
            } else {
                $this->settleBills($checkout, $userId);
            }

            return $checkout->fresh();
        });
    }

    /** Close unpaid rent bills with the money that covers them: the deposit, then what the tenant paid. */
    private function settleBills(TenantCheckout $checkout, int $userId): void
    {
        $paidByTenant = $checkout->isRefund() ? 0 : (float) $checkout->paid_total;
        $covered = min((float) $checkout->total_charges, (float) $checkout->deposit_held + $paidByTenant);
        $billIds = collect($checkout->charges)->where('type', 'bill')->pluck('bill_id')->filter()->all();
        $left = round($covered - (float) $checkout->bills_settled, 2);
        if ($left <= 0 || !$billIds) {
            return;
        }

        $billing = app(RentBillingService::class);
        $done = 0.0;
        foreach (RentBill::whereIn('id', $billIds)->where('due_amount', '>', 0)->orderBy('month')->get() as $bill) {
            if ($left <= 0.009) {
                break;
            }
            $pay = round(min($left, (float) $bill->due_amount), 2);
            $billing->recordPayment($bill, [
                'amount' => $pay,
                'payment_method' => 'other',
                'paid_at' => now(),
                'notes' => 'Settled at checkout (security deposit / final payment).',
            ], $userId, false);
            $left -= $pay;
            $done += $pay;
        }

        $checkout->update(['bills_settled' => round((float) $checkout->bills_settled + $done, 2)]);
    }

    private function ledger(TenantCheckout $checkout, string $type, float $amount, Carbon $date, string $note): void
    {
        DB::table('deposit_entries')->insert([
            'owner_id' => $checkout->owner_id,
            'tenant_id' => $checkout->tenant_id,
            'type' => $type,
            'amount' => $amount,
            'entry_date' => $date->toDateString(),
            'note' => $note,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function payment(float $amount, array $in, int $userId, Carbon $date): array
    {
        $method = $in['method'] ?? 'cash';

        return [
            'amount' => $amount,
            'method' => isset(self::METHODS[$method]) ? $method : 'other',
            'reference' => isset($in['reference']) ? mb_substr((string) $in['reference'], 0, 100) : null,
            'paid_on' => isset($in['paid_on']) ? Carbon::parse($in['paid_on'])->toDateString() : $date->toDateString(),
            'by' => $userId,
            'at' => now()->toDateTimeString(),
        ];
    }

    private function cleanChecklist(array $items): array
    {
        $out = [];
        foreach ($items as $i) {
            $label = trim((string) ($i['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $out[] = [
                'label' => mb_substr($label, 0, 120),
                'ok' => filter_var($i['ok'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'note' => filled($i['note'] ?? null) ? mb_substr(trim($i['note']), 0, 255) : null,
            ];
        }

        return $out;
    }

    private function phoneOf(Tenant $tenant): ?string
    {
        $digits = substr(preg_replace('/\D/', '', (string) $tenant->phone), -10);

        return strlen($digits) === 10 ? $digits : null;
    }
}
