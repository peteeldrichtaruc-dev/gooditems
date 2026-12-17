<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The PayMongo Checkout methods Gooditems offers (PAYMONGO_METHODS), and how
 * shoppers read them. The one list behind the checkout session and every
 * "Pay now: GCash, Maya or card" line. Each method must also be activated on
 * the PayMongo account, or PayMongo refuses the checkout session.
 */
class OnlinePaymentMethods
{
    public const DEFAULT = ['gcash', 'paymaya', 'card'];

    /** Every method PayMongo Checkout takes, with its shopper-facing name. */
    public const LABELS = [
        'gcash' => 'GCash',
        'paymaya' => 'Maya',
        'grab_pay' => 'GrabPay',
        'qrph' => 'QR Ph',
        'dob' => 'Online banking',
        'dob_ubp' => 'Online banking',
        'billease' => 'BillEase',
        'card' => 'Card',
    ];

    /**
     * Method codes to send PayMongo, in the configured order with card last.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        $raw = config('services.paymongo.methods');
        $given = is_array($raw) ? $raw : explode(',', (string) $raw);
        $given = array_values(array_filter(array_map(fn ($m) => strtolower(trim((string) $m)), $given), fn ($m) => $m !== ''));

        $unknown = array_values(array_diff($given, array_keys(self::LABELS)));
        if ($unknown !== []) {
            self::warnOnce($unknown);
        }

        $codes = array_values(array_unique(array_intersect($given, array_keys(self::LABELS))));
        if ($codes === []) {
            $codes = self::DEFAULT;
        }

        // Card reads best at the end: "GCash, Maya or card".
        if (in_array('card', $codes, true)) {
            $codes = [...array_values(array_diff($codes, ['card'])), 'card'];
        }

        return $codes;
    }

    /**
     * Shopper-facing names, each once ("Online banking" covers both banking codes).
     *
     * @return list<string>
     */
    public static function labels(): array
    {
        return array_values(array_unique(array_map(fn ($code) => self::LABELS[$code], self::codes())));
    }

    /** "GCash, Maya, GrabPay or card": for use mid-sentence. */
    public static function summary(): string
    {
        $words = array_map(fn ($label) => $label === 'Card' ? 'card' : $label, self::labels());
        $last = array_pop($words);

        return $words === [] ? (string) $last : implode(', ', $words).' or '.$last;
    }

    /** The name for one method code, as stored on a payment ("GrabPay"). */
    public static function label(string $code): string
    {
        return self::LABELS[$code] ?? ucfirst(str_replace('_', ' ', $code));
    }

    /** @param list<string> $unknown */
    private static function warnOnce(array $unknown): void
    {
        // Once a day, so a typo in .env doesn't fill the log on every page.
        if (Cache::add('paymongo-methods-warning:'.implode(',', $unknown), true, now()->addDay())) {
            Log::warning('PAYMONGO_METHODS has values PayMongo Checkout doesn\'t take; they are ignored.', [
                'ignored' => $unknown,
                'allowed' => array_keys(self::LABELS),
            ]);
        }
    }
}
