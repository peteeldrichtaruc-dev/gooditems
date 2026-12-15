<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Store;

/**
 * Gooditems' cut of each parcel: a rate in basis points (1000 = 10%) taken
 * from the items only. Shipping goes to the stall in full, since the stall
 * pays the courier. Rounded to the nearest centavo, halves up.
 */
class Commission
{
    public const DEFAULT_BPS = 1000;

    public const MAX_BPS = 5000;

    public static function platformBps(): int
    {
        return (int) Setting::value(Setting::COMMISSION_BPS, (string) self::DEFAULT_BPS);
    }

    /** The store's own rate if an admin set one, otherwise the platform's. */
    public static function bpsFor(Store $store): int
    {
        return $store->commission_bps ?? self::platformBps();
    }

    public static function of(int $itemsCents, int $bps): int
    {
        return intdiv($itemsCents * $bps + 5000, 10000);
    }

    /** "10%", "7.5%", "12.25%". */
    public static function percent(int $bps): string
    {
        return rtrim(rtrim(number_format($bps / 100, 2, '.', ''), '0'), '.').'%';
    }

    /** "7.5" (pesos-style percent string) to 750; null for blank. */
    public static function bpsFromPercent(?string $percent): ?int
    {
        if ($percent === null || trim($percent) === '') {
            return null;
        }

        return (int) round(((float) str_replace('%', '', $percent)) * 100);
    }
}
