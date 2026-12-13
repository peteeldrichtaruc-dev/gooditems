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
    'search' => ['search', []],
    'category' => ['categories.show', ['slug' => 'coffee-pantry']],
    'product' => ['products.show', ['slug' => 'benguet-arabica-250g']],
    'store' => ['stores.show', ['slug' => 'kape-bukid']],
    'cart' => ['cart', []],
    'sell' => ['sell', []],
]);

it('echoes the search term back without running a search', function () {
    $this->get(route('search', ['q' => 'kape']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/ComingSoon')
            ->where('message', fn (string $message) => str_contains($message, '“kape”')));
});
