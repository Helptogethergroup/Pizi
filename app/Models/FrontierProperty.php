<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FrontierProperty extends Model
{
    protected $guarded = [];

    protected $casts = ['balance' => 'float'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(FrontierAccount::class, 'frontier_account_id');
    }

    public function meters(): HasMany
    {
        return $this->hasMany(FrontierMeter::class, 'frontier_property_id');
    }

    /** The owner's PG on Pizi that this Frontier property is mapped to. */
    public function pg(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }
}
