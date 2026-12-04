<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FrontierMeter extends Model
{
    protected $guarded = [];

    protected $casts = [
        'kwh_eb' => 'float', 'kwh_dg' => 'float', 'balance' => 'float',
        'eb_tariff' => 'float', 'dg_tariff' => 'float', 'eb_load' => 'float', 'dg_load' => 'float',
        'is_connected' => 'boolean', 'meter_synced_at' => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(FrontierAccount::class, 'frontier_account_id');
    }

    public function frontierProperty(): BelongsTo
    {
        return $this->belongsTo(FrontierProperty::class, 'frontier_property_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
