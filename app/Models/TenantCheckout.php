<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A tenant leaving the PG: room check, final account, money settled, and the tenant's OTP that they agree. */
class TenantCheckout extends Model
{
    public const SETTLEMENT = [
        'settled' => 'Settled',
        'refund_pending' => 'Refund pending',
        'due_from_tenant' => 'Tenant still owes',
    ];

    public const CHARGE_TYPES = [
        'bill' => 'Unpaid bill',
        'rent' => 'Rent',
        'electricity' => 'Electricity',
        'damage' => 'Damage',
        'lockin' => 'Deposit kept (lock-in)',
        'other' => 'Other',
    ];

    protected $fillable = [
        'owner_id', 'tenant_id', 'property_id', 'bed_id', 'room_number', 'bed_number', 'created_by',
        'checkout_date', 'reason', 'notice_given_on', 'short_notice',
        'checklist', 'meter_reading', 'photos',
        'charges', 'deposit_held', 'total_charges', 'net_amount', 'bills_settled',
        'payments', 'paid_total', 'balance', 'settlement', 'refund_days', 'refund_due_on',
        'confirmed_by', 'confirm_note', 'confirmed_at', 'notes',
    ];

    protected $casts = [
        'checkout_date' => 'date',
        'notice_given_on' => 'date',
        'refund_due_on' => 'date',
        'confirmed_at' => 'datetime',
        'short_notice' => 'boolean',
        'checklist' => 'array',
        'photos' => 'array',
        'charges' => 'array',
        'payments' => 'array',
        'meter_reading' => 'decimal:2',
        'deposit_held' => 'decimal:2',
        'total_charges' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'bills_settled' => 'decimal:2',
        'paid_total' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** "Owner returns ₹X", "Tenant pays ₹X" or "Nothing to pay" for the whole account. */
    public function netLabel(): string
    {
        $n = (float) $this->net_amount;
        if ($n > 0.009) {
            return 'Owner returns ₹' . number_format($n);
        }
        if ($n < -0.009) {
            return 'Tenant pays ₹' . number_format(-$n);
        }

        return 'Nothing to pay either way';
    }

    /** True when the money goes from the owner to the tenant. */
    public function isRefund(): bool
    {
        return (float) $this->net_amount > 0.009;
    }

    public function settlementLabel(): string
    {
        return self::SETTLEMENT[$this->settlement] ?? ucfirst((string) $this->settlement);
    }

    public function bedLabel(): ?string
    {
        $parts = array_filter([$this->room_number ? 'Room ' . $this->room_number : null, $this->bed_number ? 'Bed ' . $this->bed_number : null]);

        return $parts ? implode(' · ', $parts) : null;
    }
}
