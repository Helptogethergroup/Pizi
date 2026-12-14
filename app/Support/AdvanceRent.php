<?php

namespace App\Support;

/** Turns what the owner typed about advance rent into the numbers we save: months, the advance due, and how much of it is collected. */
class AdvanceRent
{
    /**
     * @param string|null $mode 'without' = no advance rent for this tenant
     * @param mixed $total      the advance rent due (months x monthly rent, or what the owner typed)
     * @param mixed $collected  what the tenant has paid of it so far; when not sent (older app versions) the whole amount counts as collected
     * @return array{0: float, 1: float, 2: float} [months, total, collected]
     */
    public static function resolve(?string $mode, $months, $total, $collected): array
    {
        $total = max(0.0, (float) ($total ?? 0));
        if ($mode === 'without' || $total <= 0) {
            return [0.0, 0.0, 0.0];
        }

        $collected = ($collected === null || $collected === '') ? $total : min($total, max(0.0, (float) $collected));

        return [max(0.0, (float) ($months ?? 0)), $total, $collected];
    }

    /** The bill status for an advance of $total of which $collected is paid. */
    public static function status(float $total, float $collected): string
    {
        return $collected >= $total ? 'paid' : ($collected > 0 ? 'partial' : 'pending');
    }
}
