<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the storefront home for guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/Home'));
});

it('renders the storefront home for signed-in users', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Home')
            ->where('auth.user.name', fn ($name) => filled($name)));
});

it('lands every storefront link on an honest placeholder', function (string $name, array $params) {
    $this->get(route($name, $params))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/ComingSoon')
            ->has('title')
            ->has('message'));
})->with([
    'cart' => ['cart', []],
]);
