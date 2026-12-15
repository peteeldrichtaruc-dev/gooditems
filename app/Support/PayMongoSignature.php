<?php

namespace App\Support;

/**
 * Checks the Paymongo-Signature header: "t=<unix time>,te=<test sig>,li=<live sig>".
 * Each signature is HMAC-SHA256 of "<t>.<raw body>" with the endpoint's
 * webhook secret; test-mode events are signed in te, live ones in li.
 *
 * PayMongo's page on this was unavailable when this was written (Dec 2026):
 * confirm against a real test webhook before going live.
 */
class PayMongoSignature
{
    public static function sign(string $body, string $secret, int $time, bool $live = false): string
    {
        $signature = hash_hmac('sha256', "{$time}.{$body}", $secret);

        return $live ? "t={$time},te=,li={$signature}" : "t={$time},te={$signature},li=";
    }

    public static function valid(?string $header, string $body, ?string $secret, int $tolerance): bool
    {
        if (! $header || ! $secret) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $pair) {
            [$key, $value] = array_pad(explode('=', trim($pair), 2), 2, '');
            $parts[$key] = $value;
        }

        $time = filter_var($parts['t'] ?? null, FILTER_VALIDATE_INT);
        if ($time === false || abs(time() - $time) > $tolerance) {
            return false;
        }

        $live = (bool) data_get(json_decode($body, true), 'data.attributes.livemode', false);
        $given = $parts[$live ? 'li' : 'te'] ?? '';

        return $given !== '' && hash_equals(hash_hmac('sha256', "{$time}.{$body}", $secret), $given);
    }
}
