<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Platform shipping defaults (admins, /admin/settings): a suggested fee that
 * fills in a store's empty fee field, and the most a store may charge.
 */
class ShippingDefaults
{
    public const SUGGESTED = 'shipping_suggested_cents';

    public const MAX = 'shipping_max_cents';

    /** The cap when none is set, and the highest an admin can set it. */
    public const DEFAULT_MAX_CENTS = 100_000;

    public const CEILING_CENTS = 500_000;

    public static function suggestedCents(): ?int
    {
        $v = Setting::value(self::SUGGESTED);

        return $v === null ? null : (int) $v;
    }

    public static function maxCents(): int
    {
        return (int) (Setting::value(self::MAX) ?? self::DEFAULT_MAX_CENTS);
    }
}
