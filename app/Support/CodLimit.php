<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Store;

/**
 * The most a store may owe Gooditems (Cash on Delivery commission beyond its
 * online earnings). At or above it, shoppers can't pay that store's items by
 * Cash on Delivery until the store pays it down. Only what's owed now counts:
 * parcels still on their way don't.
 */
class CodLimit
{
    public const SETTING = 'cod_owe_limit_cents';

    public const DEFAULT_CENTS = 200_000;

    /** The highest an admin can set it. */
    public const CEILING_CENTS = 5_000_000;

    public static function cents(): int
    {
        return (int) (Setting::value(self::SETTING) ?? self::DEFAULT_CENTS);
    }

    public static function owedCents(Store $store): int
    {
        return max(0, -StoreEarnings::summary($store)['balance_cents']);
    }

    public static function blocks(Store $store): bool
    {
        $owed = self::owedCents($store);

        return $owed > 0 && $owed >= self::cents();
    }
}
