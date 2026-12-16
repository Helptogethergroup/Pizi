<?php

namespace App\Support;

/**
 * Package text typed long ago was saved twice-encoded ("ðŸ“¸" instead of an emoji). This repairs it and
 * drops emoji, so the website and the app show plain, readable text.
 */
class CleanText
{
    public static function of(?string $t): string
    {
        $t = (string) $t;
        if (preg_match('/[\x{00C2}-\x{00F4}][\x{0080}-\x{00BF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}-\x{203A}\x{20AC}\x{2122}]/u', $t)) {
            $fixed = @iconv('UTF-8', 'Windows-1252//IGNORE', $t);
            if ($fixed !== false && mb_check_encoding($fixed, 'UTF-8')) {
                $t = $fixed;
            }
        }
        $t = preg_replace('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $t);

        return trim(preg_replace('/\s{2,}/', ' ', $t));
    }

    /** The package rows with name and description cleaned. */
    public static function packages($packages)
    {
        return collect($packages)->map(function ($p) {
            $p->name = self::of($p->name ?? '');
            $p->description = self::of($p->description ?? '');

            return $p;
        })->values();
    }
}
