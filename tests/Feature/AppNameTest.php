<?php

use App\Models\User;
use App\Notifications\Auth\QueuedResetPassword as ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The product name has one source: config('app.name') (APP_NAME). Pages get it
| as the shared `appName` prop; the Blade <title> and mail read the config.
*/

it('shares the configured app name with every page', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('appName', config('app.name')));
});

it('follows a changed app name in the shared prop, page title and server copy', function () {
    config(['app.name' => 'Test Market']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title data-inertia>Test Market</title>', escape: false)
        ->assertInertia(fn (Assert $page) => $page->where('appName', 'Test Market'));

    // The sell page builds "Sell on …" from the shared prop.
    $this->get(route('sell'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Sell')
            ->where('appName', 'Test Market'));
});

it('names the app in password reset mail', function () {
    Notification::fake();
    config(['app.name' => 'Test Market']);
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $html = (string) $notification->toMail($user)->render();

        return str_contains($html, 'Test Market');
    });
});
