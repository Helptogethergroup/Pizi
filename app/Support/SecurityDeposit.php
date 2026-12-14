<?php

namespace App\Support;

/** Turns what the owner typed about a tenant's security deposit into the two numbers we save: the deposit and how much is paid. */
class SecurityDeposit
{
    /**
     * @param string|null $mode   'without' = this tenant gives no security deposit; anything else = with security
     * @param string|null $legacyStatus  the old full / half / pending choice (older app versions still send it)
     * @return array{0: float, 1: float|null} [deposit, paid] (paid null = not recorded)
     */
    public static function resolve(?string $mode, $deposit, $paid, ?string $legacyStatus = null): array
    {
        if ($mode === 'without') {
            return [0.0, 0.0];
        }

        $deposit = max(0.0, (float) ($deposit ?? 0));

        if ($paid !== null && $paid !== '') {
            return [$deposit, min($deposit, max(0.0, (float) $paid))];
        }

        return [$deposit, match ($legacyStatus) {
            'full' => $deposit,
            'half' => round($deposit / 2, 2),
            'pending' => 0.0,
            default => null,
        }];
    }
}
