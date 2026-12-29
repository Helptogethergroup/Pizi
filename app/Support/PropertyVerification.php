<?php

namespace App\Support;

use App\Models\Property;
use Illuminate\Support\Facades\Log;

/**
 * Marking a PG verified, and telling its owner (app inbox + push, WhatsApp).
 * Used by the Properties page toggle and by the Work queue buttons, so both
 * send the same messages.
 */
class PropertyVerification
{
    /** Marks the PG verified. Returns false if it already was (nothing sent again). */
    public static function approve(Property $property): bool
    {
        if ($property->is_verified) {
            return false;
        }

        $property->is_verified = true;
        $property->verified_at = now();
        $property->save();

        self::tellOwner($property);

        return true;
    }

    public static function tellOwner(Property $property): void
    {
        $owner = $property->owner;
        if (!$owner) {
            return;
        }

        try {
            $owner->notify(new \App\Notifications\PropertyVerified($property->name, $property->id));
        } catch (\Throwable $e) {
            Log::warning('Property verified app notification failed: ' . $e->getMessage());
        }

        if ($owner->phone) {
            try {
                app(\App\Services\WhatsAppService::class)->sendTemplate(
                    $owner->phone,
                    'property_verified_alert',
                    [
                        $owner->name,
                        $property->name,
                        rtrim(config('app.url'), '/') . '/pg/' . $property->slug,
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Property verified WhatsApp alert failed: ' . $e->getMessage());
            }
        }
    }
}
