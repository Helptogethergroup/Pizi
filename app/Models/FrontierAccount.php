<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An owner's login at Frontier Meters. The password is stored encrypted and never leaves the server. */
class FrontierAccount extends Model
{
    protected $guarded = [];

    protected $hidden = ['password'];

    protected $casts = [
        'password' => 'encrypted',
        'last_synced_at' => 'datetime',
    ];

    public function properties(): HasMany
    {
        return $this->hasMany(FrontierProperty::class);
    }

    public function meters(): HasMany
    {
        return $this->hasMany(FrontierMeter::class);
    }
}
