<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Tenant extends Model
{
    protected $fillable = [
        'property_id', 'owner_id', 'user_id',
        'name', 'phone', 'email', 'dob', 'gender',
        'occupation', 'company_college',
        'address_line', 'city', 'state', 'pincode',
        'emergency_name', 'emergency_phone', 'emergency_relation',
        'room_number', 'bed_number',
        'monthly_rent', 'security_deposit', 'security_deposit_paid', 'deposit_refund_days', 'lock_in_months', 'notice_period_days', 'notice_remark',
        'move_in_date', 'move_out_date',
        'kyc_status', 'kyc_remarks', 'kyc_reminder_sent_at', 'onboarding_source',
        'aadhaar_number_masked', 'aadhaar_name', 'aadhaar_verified_at',
        'agreement_signed_at', 'agreement_ip',
        'status', 'notes', 'police_verification_status',
        'notice_date', 'notice_reason', 'notice_given_on',
    ];

    protected $casts = [
        'dob' => 'date',
        'move_in_date' => 'date',
        'move_out_date' => 'date',
        'notice_date' => 'date',
        'notice_given_on' => 'date',
        'monthly_rent' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'security_deposit_paid' => 'decimal:2',
        'kyc_reminder_sent_at' => 'datetime',
    ];

    /** The day the lock-in period ends (move-in date + the lock-in months), or null when there is no lock-in. */
    public function lockInEndsOn(): ?\Carbon\Carbon
    {
        if (!$this->lock_in_months || !$this->move_in_date) {
            return null;
        }

        return $this->move_in_date->copy()->addMonthsNoOverflow((int) $this->lock_in_months);
    }

    /** True when leaving on this day (today by default) is before the lock-in ends: the security deposit is then not returned. */
    public function forfeitsDepositIfLeaves(?\Carbon\Carbon $on = null): bool
    {
        $end = $this->lockInEndsOn();

        return $end !== null && ($on ?? now())->startOfDay()->lt($end->startOfDay()) && (float) $this->security_deposit > 0;
    }

    /** The notice period in words ("1 month", "15 days"), or null when there is none. */
    public function noticePeriodLabel(): ?string
    {
        $d = (int) $this->notice_period_days;
        if ($d <= 0) {
            return null;
        }
        if ($d % 30 === 0 && $d <= 330) {
            $m = intdiv($d, 30);

            return $m . ($m === 1 ? ' month' : ' months');
        }

        return $d . ($d === 1 ? ' day' : ' days');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TenantDocument::class);
    }

    public function getKycProgressAttribute(): int
    {
        $required = ['aadhaar_front', 'pan', 'photo'];
        $uploaded = $this->documents->pluck('document_type')->toArray();
        $done = count(array_intersect($required, $uploaded));
        return (int) (($done / count($required)) * 100);
    }
    
    /**
     * What this tenant has still not paid of the two amounts taken at move-in: the security deposit (the part not yet
     * paid) and the advance rent (the due amount of the advance bill). Empty when nothing is pending.
     *
     * @return array<int, array{label: string, amount: float}>
     */
    public function pendingItems(): array
    {
        $items = [];

        if ($this->security_deposit_paid !== null) {
            $left = (float) $this->security_deposit - (float) $this->security_deposit_paid;
            if ($left > 0) {
                $items[] = ['label' => 'Security deposit', 'amount' => $left];
            }
        }

        $advance = (float) \App\Models\RentBill::where('tenant_id', $this->id)
            ->where('notes', 'like', 'Advance rent%')->sum('due_amount');
        if ($advance > 0) {
            $items[] = ['label' => 'Advance rent', 'amount' => $advance];
        }

        return $items;
    }

    public function bills()
    {
        return $this->hasMany(RentBill::class)->orderBy('month', 'desc');
    }

    public function payments()
    {
        return $this->hasMany(RentPayment::class)->orderBy('paid_at', 'desc');
    }

    public function getTotalDuesAttribute(): float
    {
        return $this->bills()->where('status', '!=', 'paid')->sum('due_amount');
    }

    public function getCurrentMonthBillAttribute()
    {
        return $this->bills()->where('month', now()->format('Y-m'))->first();
    }
    
    public function checkouts()
    {
        return $this->hasMany(TenantCheckout::class)->latest("id");
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class)->latest();
    }
    
    public function agreements()
    {
        return $this->hasMany(RentAgreement::class)->latest();
    }

    public function activeAgreement()
    {
        return $this->hasOne(RentAgreement::class)->where('status', 'active')->latest();
    }
    
    
}