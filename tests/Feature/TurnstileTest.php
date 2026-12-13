<?php

use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Cloudflare Turnstile on login, sign-up and password reset requests. phpunit.xml
| switches it off for the rest of the suite; these tests switch it on and fake
| Cloudflare's siteverify API.
*/

function turnstileOn(): void
{
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret_key' => 'secret-key',
    ]);
}

function cloudflareSays(bool $success): void
{
    Http::fake([Turnstile::VERIFY_URL => Http::response([
        'success' => $success,
        'error-codes' => $success ? [] : ['invalid-input-response'],
    ])]);
}

/** Each protected form: [url, valid input without the token]. */
dataset('protected forms', [
    'log in' => fn () => ['/login', ['email' => User::factory()->create()->email, 'password' => 'password']],
    'sign up' => fn () => ['/register', [
        'name' => 'Lia Mendoza',
        'email' => 'lia@example.com',
        'password' => 'long-enough-1',
        'password_confirmation' => 'long-enough-1',
    ]],
    'password reset link' => fn () => ['/forgot-password', ['email' => User::factory()->create()->email]],
]);

beforeEach(fn () => Notification::fake());

it('lets a request through when Cloudflare accepts the token', function (array $form) {
    turnstileOn();
    cloudflareSays(true);

    [$url, $input] = $form;

    $this->from($url)
        ->post($url, [...$input, 'turnstile_token' => 'a-token'])
        ->assertSessionDoesntHaveErrors('turnstile_token');

    Http::assertSent(fn (Request $request) => $request->url() === Turnstile::VERIFY_URL
        && $request['secret'] === 'secret-key'
        && $request['response'] === 'a-token'
        && $request['remoteip'] === '127.0.0.1');
})->with('protected forms');

it('blocks a request Cloudflare rejects', function (array $form) {
    turnstileOn();
    cloudflareSays(false);

    [$url, $input] = $form;

    $this->from($url)
        ->post($url, [...$input, 'turnstile_token' => 'a-bad-token'])
        ->assertRedirect($url)
        ->assertSessionHasErrors(['turnstile_token' => 'We couldn’t confirm you’re human. Do the check again, then try again.']);
})->with('protected forms');

it('blocks a request without a token, without asking Cloudflare', function (array $form) {
    turnstileOn();
    Http::fake();

    [$url, $input] = $form;

    $this->from($url)
        ->post($url, $input)
        ->assertSessionHasErrors(['turnstile_token' => 'Complete the human check above the button, then try again.']);

    Http::assertNothingSent();
})->with('protected forms');

it('fails closed when Cloudflare cannot be reached', function (array $form) {
    turnstileOn();
    Http::fake(fn () => throw new ConnectionException('timed out'));

    [$url, $input] = $form;

    $this->from($url)
        ->post($url, [...$input, 'turnstile_token' => 'a-token'])
        ->assertSessionHasErrors(['turnstile_token' => 'We couldn’t reach the human check. Wait a moment and try again.']);
})->with('protected forms');

it('fails closed when Cloudflare answers with a server error', function () {
    turnstileOn();
    Http::fake([Turnstile::VERIFY_URL => Http::response('', 500)]);

    $this->from('/register')
        ->post('/register', ['turnstile_token' => 'a-token'])
        ->assertSessionHasErrors('turnstile_token');
});

it('checks the human check before the password on login', function () {
    turnstileOn();
    cloudflareSays(false);
    $user = User::factory()->create();

    $this->from('/login')
        ->post('/login', ['email' => $user->email, 'password' => 'password', 'turnstile_token' => 'a-bad-token'])
        ->assertSessionHasErrors('turnstile_token');

    $this->assertGuest();
});

it('shares the site key only when the check is on', function () {
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('turnstile.siteKey', null));

    turnstileOn();

    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('turnstile.siteKey', 'site-key'));
});

it('never sends the secret key to the page', function () {
    turnstileOn();

    expect($this->get('/login')->getContent())->not->toContain('secret-key');
});
