<?php

use App\Actions\Users\AcceptTwoFactorCode;
use App\Enums\ModerationAction;
use App\Enums\UserRole;
use App\Models\ModerationLog;
use App\Models\User;
use App\Support\RecoveryCodes;
use App\Support\Totp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Two-factor sign-in. Laravel's test client doesn't keep cookies between requests,
| so a sign-in that spans two requests passes the session cookie on by hand.
*/

const TWO_FACTOR_RECOVERY_CODE = 'abcde-fghij';

/** A user with the given role; with two-factor on when asked. Returns [user, secret]. */
function makeAccount(UserRole $role = UserRole::User, bool $twoFactor = false): array
{
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $secret = null;

    $attributes = ['role' => $role];
    if ($twoFactor) {
        $secret = Totp::generateSecret();
        $attributes += [
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => [RecoveryCodes::hash(TWO_FACTOR_RECOVERY_CODE)],
            'two_factor_confirmed_at' => now(),
        ];
    }

    // The secret and role aren't mass-assignable, so they're set explicitly.
    $user->forceFill($attributes)->save();

    return [$user, $secret];
}

/** The session cookie a response sets, so the next request can carry it. */
function sessionCookieValue(TestResponse $response): string
{
    $cookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    return $cookie->getValue();
}

function currentCode(string $secret): string
{
    return Totp::codeAt($secret, intdiv(time(), 30));
}

it('asks for a second factor instead of signing in', function () {
    [$user] = makeAccount(UserRole::User, true);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.challenge'));

    $this->assertGuest();
});

it('signs in once the authenticator code is accepted', function () {
    [$user, $secret] = makeAccount(UserRole::User, true);

    $first = $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    $this->withUnencryptedCookie(config('session.cookie'), sessionCookieValue($first))
        ->post(route('two-factor.challenge.store'), ['code' => currentCode($secret)])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

it('keeps the account signed out after a wrong code', function () {
    [$user] = makeAccount(UserRole::User, true);

    $first = $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    $this->withUnencryptedCookie(config('session.cookie'), sessionCookieValue($first))
        ->post(route('two-factor.challenge.store'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('accepts a recovery code once only', function () {
    [$user] = makeAccount(UserRole::User, true);
    $accept = app(AcceptTwoFactorCode::class);

    expect($accept($user, TWO_FACTOR_RECOVERY_CODE))->toBeTrue();
    expect($accept($user->fresh(), TWO_FACTOR_RECOVERY_CODE))->toBeFalse();
    expect($user->fresh()->two_factor_recovery_codes)->toBe([]);
});

it('refuses an authenticator code that was already used', function () {
    [$user, $secret] = makeAccount(UserRole::User, true);
    $accept = app(AcceptTwoFactorCode::class);
    $code = currentCode($secret);

    expect($accept($user, $code))->toBeTrue();
    expect($accept($user->fresh(), $code))->toBeFalse();
});

it('sends admins and moderators to set up two-factor before the staff area', function (UserRole $role) {
    [$user] = makeAccount($role);

    $this->actingAs($user)
        ->get(route('admin.overview'))
        ->assertRedirect(route('account.security.show'));
})->with([UserRole::Admin, UserRole::Moderator]);

it('lets admins into the staff area once two-factor is on', function () {
    [$user] = makeAccount(UserRole::Admin, true);

    $this->actingAs($user)->get(route('admin.overview'))->assertOk();
});

it('leaves two-factor optional for customers and sellers', function () {
    [$user] = makeAccount();

    $this->actingAs($user)
        ->get(route('account.security.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Account/Security/Index')
            ->where('required', false)
            ->where('enabled', false)
            ->has('setup.secret'));
});

it('turns two-factor on after a confirmed code and shows the recovery codes once', function () {
    [$user] = makeAccount();
    $secret = Totp::generateSecret();

    $this->actingAs($user)
        ->withSession(['two_factor.setup' => $secret])
        ->post(route('account.security.two-factor.confirm'), ['code' => currentCode($secret)])
        ->assertRedirect(route('account.security.show'))
        ->assertSessionHas('recovery_codes');

    $user->refresh();
    expect($user->hasTwoFactorEnabled())->toBeTrue();
    expect($user->two_factor_recovery_codes)->toHaveCount(RecoveryCodes::COUNT);
    expect(ModerationLog::query()->where('action', ModerationAction::TwoFactorEnabled)->exists())->toBeTrue();
});

it('refuses a set-up code that does not match', function () {
    [$user] = makeAccount();
    $secret = Totp::generateSecret();

    $this->actingAs($user)
        ->withSession(['two_factor.setup' => $secret])
        ->post(route('account.security.two-factor.confirm'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('turns two-factor off with the password and a current code', function () {
    [$user, $secret] = makeAccount(UserRole::User, true);

    $this->actingAs($user)
        ->delete(route('account.security.two-factor.disable'), [
            'password' => 'password',
            'code' => currentCode($secret),
        ])
        ->assertRedirect(route('account.security.show'));

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('refuses to turn two-factor off with the wrong password', function () {
    [$user, $secret] = makeAccount(UserRole::User, true);

    $this->actingAs($user)
        ->delete(route('account.security.two-factor.disable'), [
            'password' => 'not-the-password',
            'code' => currentCode($secret),
        ])
        ->assertSessionHasErrors('password');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
});

it('does not let admins or moderators turn two-factor off', function () {
    [$user, $secret] = makeAccount(UserRole::Admin, true);

    $this->actingAs($user)
        ->delete(route('account.security.two-factor.disable'), [
            'password' => 'password',
            'code' => currentCode($secret),
        ])
        ->assertSessionHas('status');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
});

it('lets the server reset two-factor for a locked-out account', function () {
    [$user] = makeAccount(UserRole::User, true);

    $this->artisan('users:reset-two-factor', ['email' => $user->email])->assertSuccessful();

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});
