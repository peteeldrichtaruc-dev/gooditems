<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Single-use codes for when the authenticator app is lost. Shown once, then kept
 * only as keyed hashes, so a stolen database can't be used to sign in.
 */
final class RecoveryCodes
{
    public const COUNT = 8;

    /** @return list<string> Plain codes to show the user once, like "k3m9q-w7xpd". */
    public static function generate(): array
    {
        return array_map(
            fn (): string => Str::lower(Str::random(5)).'-'.Str::lower(Str::random(5)),
            range(1, self::COUNT),
        );
    }

    public static function hash(string $code): string
    {
        return hash_hmac('sha256', strtolower(str_replace([' ', '-'], '', $code)), (string) config('app.key'));
    }
}
