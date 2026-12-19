<?php

use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use Illuminate\Support\Facades\Notification;

/*
| AUTO_VERIFY_EMAIL (demo sites): new accounts are verified at sign-up and get
| no verification mail. Off by default, so real shoppers still confirm their email.
*/

beforeEach(fn () => Notification::fake());

function register(string $email = 'new@example.com'): void
{
    test()->post('/register', [
        'name' => 'New Shopper',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('home', absolute: false));
}

it('is off by default: the new account must confirm its email', function () {
    expect(config('gooditems.demo.auto_verify_email'))->toBeFalse();

    register();

    $user = User::where('email', 'new@example.com')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

it('verifies the new account at sign-up and sends no mail when on', function () {
    config(['gooditems.demo.auto_verify_email' => true]);

    register();

    $user = User::where('email', 'new@example.com')->firstOrFail();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->terms_accepted_at)->not->toBeNull();
    Notification::assertNothingSent();
});

it('lets an auto-verified account pass the verified middleware', function () {
    config(['gooditems.demo.auto_verify_email' => true]);

    register();

    $this->get(route('sell.apply'))->assertOk();
});

it('still blocks an unverified account from the verified-only pages', function () {
    config(['gooditems.demo.auto_verify_email' => false]);

    register();

    $this->get(route('sell.apply'))->assertRedirect(route('verification.notice'));
});
