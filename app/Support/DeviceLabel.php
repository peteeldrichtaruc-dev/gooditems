<?php

namespace App\Support;

/**
 * A short, readable name for a signed-in browser, read from its user agent:
 * "Chrome on Windows", "Safari on iOS". It is a guess from the string, so an
 * unrecognised agent reads "Unknown browser".
 */
final class DeviceLabel
{
    /** @return array{label: string, mobile: bool} */
    public static function of(?string $userAgent): array
    {
        $ua = $userAgent ?? '';

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/'), str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => null,
        };

        // iOS before macOS: iPhone agents also say "like Mac OS X".
        $system = match (true) {
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        $label = match (true) {
            $browser !== null && $system !== null => "{$browser} on {$system}",
            $browser !== null => $browser,
            $system !== null => "Browser on {$system}",
            default => 'Unknown browser',
        };

        return [
            'label' => $label,
            'mobile' => (bool) preg_match('/Mobi|iPhone|iPad|Android/', $ua),
        ];
    }
}
