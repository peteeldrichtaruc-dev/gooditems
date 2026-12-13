<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checks a Cloudflare Turnstile token with the siteverify API.
 *
 * Fails closed: a missing token, a rejected token and an unreachable Cloudflare
 * all fail validation. Passes without a call only when Turnstile is switched off
 * (services.turnstile.enabled), as in the test suite.
 */
class Turnstile implements ValidationRule
{
    /** Run even when the field is missing or empty. */
    public bool $implicit = true;

    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(private ?string $remoteIp = null) {}

    public static function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        if (! is_string($value) || $value === '') {
            $fail('Complete the human check above the button, then try again.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => $this->remoteIp,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('Turnstile siteverify unreachable', ['message' => $e->getMessage()]);
            $fail('We couldn’t reach the human check. Wait a moment and try again.');

            return;
        }

        if (! $response->successful()) {
            Log::warning('Turnstile siteverify failed', ['status' => $response->status()]);
            $fail('We couldn’t reach the human check. Wait a moment and try again.');

            return;
        }

        if ($response->json('success') !== true) {
            $fail('We couldn’t confirm you’re human. Do the check again, then try again.');
        }
    }
}
