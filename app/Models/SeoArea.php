<?php

namespace App\Models;

use App\Services\AreaPages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An area with its own local SEO page. See App\Services\AreaPages. */
class SeoArea extends Model
{
    protected $fillable = [
        'city_id', 'name', 'slug', 'pincode', 'latitude', 'longitude', 'radius_km', 'aliases',
        'intro', 'meta_title', 'meta_description', 'is_active',
    ];

    protected $casts = [
        'aliases' => 'array',
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_km' => 'float',
    ];

    protected static function booted(): void
    {
        // the area pages are worked out once and kept for a few minutes; a change shows at once
        static::saved(fn () => AreaPages::forget());
        static::deleted(fn () => AreaPages::forget());
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
