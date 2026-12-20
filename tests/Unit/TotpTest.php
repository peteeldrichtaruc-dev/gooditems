<?php

use App\Support\Totp;

// The RFC 6238 test secret "12345678901234567890", in base32, with SHA-1 and 6 digits.
const RFC_6238_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

it('matches the RFC 6238 test vectors', function (int $time, string $code) {
    expect(Totp::codeAt(RFC_6238_SECRET, intdiv($time, 30)))->toBe($code);
})->with([
    [59, '287082'],
    [1111111109, '081804'],
    [1111111111, '050471'],
    [1234567890, '005924'],
    [2000000000, '279037'],
    [20000000000, '353130'],
]);

it('accepts the current step and one step either side, for clock drift', function () {
    $now = 1_800_000_000;
    $step = intdiv($now, 30);

    expect(Totp::matchStep(RFC_6238_SECRET, Totp::codeAt(RFC_6238_SECRET, $step - 1), null, $now))->toBe($step - 1);
    expect(Totp::matchStep(RFC_6238_SECRET, Totp::codeAt(RFC_6238_SECRET, $step + 1), null, $now))->toBe($step + 1);
    expect(Totp::matchStep(RFC_6238_SECRET, Totp::codeAt(RFC_6238_SECRET, $step + 2), null, $now))->toBeNull();
});

it('refuses a step that was already used', function () {
    $now = 1_800_000_000;
    $step = intdiv($now, 30);
    $code = Totp::codeAt(RFC_6238_SECRET, $step);

    expect(Totp::matchStep(RFC_6238_SECRET, $code, $step - 1, $now))->toBe($step);
    expect(Totp::matchStep(RFC_6238_SECRET, $code, $step, $now))->toBeNull();
});

it('rejects anything that is not six digits', function (string $input) {
    expect(Totp::matchStep(RFC_6238_SECRET, $input, null, 1_800_000_000))->toBeNull();
})->with(['12345', '1234567', '12345a', ' 123456', '']);

it('makes 160-bit base32 secrets', function () {
    expect(Totp::generateSecret())->toMatch('/^[A-Z2-7]{32}$/');
});

it('builds an otpauth link that authenticator apps accept', function () {
    expect(Totp::otpauthUri('JBSWY3DPEHPK3PXP', 'sam@example.com', 'Gooditems'))
        ->toBe('otpauth://totp/Gooditems:sam%40example.com?secret=JBSWY3DPEHPK3PXP&issuer=Gooditems');
});
