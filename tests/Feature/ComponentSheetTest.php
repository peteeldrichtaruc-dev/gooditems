<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The local-only component reference sheet (/dev/components) and the toast
| flash convention it demonstrates: Inertia::flash('toast', [type, message]).
*/

// Laravel only skips CSRF (request forgery) checks in the testing environment, so switching
// environments here would turn them back on for these requests.
beforeEach(fn () => $this->withoutMiddleware(PreventRequestForgery::class));

function asEnvironment(string $environment): void
{
    app()->detectEnvironment(fn () => $environment);
}

it('is hidden outside the local environment', function (string $environment) {
    asEnvironment($environment);

    $this->get(route('dev.components'))->assertNotFound();
    $this->post(route('dev.components.toast'), ['type' => 'success'])->assertNotFound();
})->with(['production', 'staging', 'testing']);

it('renders both design registers locally', function (?string $register, string $expected) {
    asEnvironment('local');

    $this->get(route('dev.components', array_filter(['register' => $register])))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dev/Components')
            ->where('register', $expected)
            ->has('rows', 3)
            ->where('pagination.current_page', 2)
            ->where('pagination.last_page', 7)
            ->where('pagination.from', 21)
            ->where('pagination.to', 40)
            ->has('pagination.links'));
})->with([
    'storefront' => [null, 'brand'],
    'dashboard' => ['product', 'product'],
    'anything else falls back to storefront' => ['other', 'brand'],
]);

it('flashes a toast for the next page only', function (string $type) {
    asEnvironment('local');

    $this->from(route('dev.components'))
        ->post(route('dev.components.toast'), ['type' => $type])
        ->assertRedirect(route('dev.components'))
        ->assertInertiaFlash('toast.type', $type)
        ->assertInertiaFlash('toast.message');

    $this->get(route('dev.components'))
        ->assertInertia(fn (Assert $page) => $page->hasFlash('toast.type', $type));

    // Flash data is one-time: the following page no longer carries it.
    $this->get(route('dev.components'))
        ->assertInertia(fn (Assert $page) => $page->missingFlash('toast'));
})->with(['success', 'error']);
