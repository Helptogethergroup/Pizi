<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FrontierAction extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'float'];

    public function meter(): BelongsTo
    {
        return $this->belongsTo(FrontierMeter::class, 'frontier_meter_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
