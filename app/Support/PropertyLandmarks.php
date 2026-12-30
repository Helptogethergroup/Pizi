<?php

namespace App\Support;

use App\Models\Landmark;
use App\Models\Property;
use Illuminate\Support\Facades\DB;

/**
 * Saves a PG's "nearby locations" (metro, hospital, market...) with their
 * distance. Used by the owner website, the admin website and the owner app.
 *
 * The database needs a distance for every row. When the owner picks a place
 * but leaves the distance empty, it is worked out from the PG's map pin and
 * the place's map pin; if either pin is missing, that place is left out
 * instead of the whole save failing.
 */
class PropertyLandmarks
{
    /**
     * @param  array<int, array{0: mixed, 1: mixed}>  $pairs  [landmark id, distance in km]
     * @return array<int, array{distance_km: float}>  ready for ->landmarks()->sync()
     */
    public static function rows(Property $property, array $pairs): array
    {
        $ids = collect($pairs)->pluck(0)->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->map(fn ($id) => (int) $id)->unique();
        if ($ids->isEmpty()) {
            return [];
        }
        $known = Landmark::whereIn('id', $ids)->get(['id', 'latitude', 'longitude'])->keyBy('id');

        $out = [];
        foreach ($pairs as [$id, $km]) {
            $id = is_numeric($id) ? (int) $id : 0;
            if (!$id || !$known->has($id)) {
                continue; // empty row or a place that no longer exists
            }
            $km = is_numeric($km) && (float) $km >= 0 ? (float) $km : self::distance($property, $known[$id]);
            if ($km === null) {
                continue;
            }
            // column is decimal(6,2)
            $out[$id] = ['distance_km' => round(min($km, 9999.99), 2)];
        }

        return $out;
    }

    /** Replaces the PG's nearby locations in one go (all or nothing). */
    public static function save(Property $property, array $pairs): void
    {
        $rows = self::rows($property, $pairs);
        DB::transaction(fn () => $property->landmarks()->sync($rows));
    }

    /** Straight-line km between the PG and the place, or null if a map pin is missing. */
    private static function distance(Property $p, Landmark $l): ?float
    {
        if ($p->latitude === null || $p->longitude === null || $l->latitude === null || $l->longitude === null) {
            return null;
        }
        $lat1 = deg2rad((float) $p->latitude);
        $lat2 = deg2rad((float) $l->latitude);
        $dLat = $lat2 - $lat1;
        $dLng = deg2rad((float) $l->longitude - (float) $p->longitude);
        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
