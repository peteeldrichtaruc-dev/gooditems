<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money is integer centavos everywhere. These turn a peso amount typed by a
 * person ("150", "150.5", "1,299.00") into centavos without floats, and back.
 */
final class Money
{
    public const PESOS_PATTERN = '/^\d{1,7}(\.\d{1,2})?$/';

    public static function pesosToCentavos(string $pesos): int
    {
        $pesos = str_replace([',', ' ', '₱'], '', trim($pesos));

        if (! preg_match(self::PESOS_PATTERN, $pesos)) {
            throw new InvalidArgumentException("Not a peso amount: {$pesos}");
        }

        [$whole, $fraction] = array_pad(explode('.', $pesos, 2), 2, '');

        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    /** "₱1,299.00": for emails and messages (pages use the Price component). */
    public static function format(int $centavos): string
    {
        return ($centavos < 0 ? '−' : '').'₱'.number_format(abs($centavos) / 100, 2);
    }

    /** "150.00": for filling a form field, not for display (use the Price component). */
    public static function centavosToPesos(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }
}
