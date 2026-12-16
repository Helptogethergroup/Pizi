<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A bed booked by a future tenant: who, which PG (and bed), the rent and deposit agreed, what was paid
 * at booking and how, and the check-in date. Becomes a tenant on check-in (see TenantController::store).
 */
class Booking extends Model
{
    protected $fillable = [
        'owner_id', 'property_id', 'bed_id', 'room_number', 'bed_number', 'created_by',
        'name', 'phone', 'email', 'monthly_rent', 'security_deposit', 'amount_paid', 'paid_for',
        'payment_method', 'payment_reference', 'booked_on', 'check_in_date', 'notes',
        'status', 'tenant_id', 'checked_in_at', 'cancelled_at', 'cancel_reason', 'refund_amount',
    ];

    protected $casts = [
        'booked_on' => 'date',
        'check_in_date' => 'date',
        'checked_in_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'monthly_rent' => 'float',
        'security_deposit' => 'float',
        'amount_paid' => 'float',
        'refund_amount' => 'float',
    ];

    public const METHODS = ['cash' => 'Cash', 'upi' => 'UPI', 'bank' => 'Bank transfer', 'card' => 'Card', 'other' => 'Other'];

    public const PAID_FOR = ['deposit' => 'Security deposit', 'rent' => 'First month rent', 'token' => 'Booking amount only'];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function bed()
    {
        return $this->belongsTo(Bed::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /** "Room 101 — Bed A", or the room typed by hand, or null. */
    public function bedLabel(): ?string
    {
        if ($this->bed) {
            return 'Room ' . ($this->bed->room?->room_number ?? '?') . ' — Bed ' . $this->bed->bed_number;
        }
        if ($this->room_number) {
            return 'Room ' . $this->room_number . ($this->bed_number ? ' — Bed ' . $this->bed_number : '');
        }

        return null;
    }

    /** Days until check-in (negative when the date has passed). */
    public function daysToCheckIn(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->check_in_date->copy()->startOfDay(), false);
    }
}
