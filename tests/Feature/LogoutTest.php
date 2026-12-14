<?php

use App\Models\Store;
use App\Models\User;

/*
| Signing out from any of its buttons (account menu, dashboard sidebar, the
| "check your email" page). The buttons send an Inertia POST and show the
| LoadingOverlay meanwhile; these tests cover what the server does.
*/

it('signs out every kind of account and clears the session', function (User $user) {
    $this->actingAs($user)
        ->withSession(['kept_between_requests' => 'yes'])
        ->get('/');

    $tokenBefore = session()->token();

    $this->post('/logout', [], ['X-Inertia' => 'true'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(session()->has('kept_between_requests'))->toBeFalse()
        ->and(session()->token())->not->toBe($tokenBefore);
})->with([
    'customer' => fn () => User::factory()->create(),
    'unconfirmed email' => fn () => User::factory()->unverified()->create(),
    'vendor' => fn () => Store::factory()->approved()->create()->user,
    'moderator' => fn () => User::factory()->moderator()->create(),
    'admin' => fn () => User::factory()->admin()->create(),
]);

it('lands on the home page signed out, with the storefront for guests', function () {
    $this->actingAs(User::factory()->create())->post('/logout');

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('auth.user', null));
});

it('leaves staff areas closed after signing out', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->post('/logout')->assertRedirect('/');

    $this->get('/admin')->assertRedirect(route('login'));
});

it('sends a guest who posts to log out to the login page', function () {
    $this->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});
