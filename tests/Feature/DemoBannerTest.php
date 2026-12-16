<?php

use App\Models\Store;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The demo site notice (DEMO_MODE): a shared prop every layout renders, and the
| error pages get it as their own prop. Off by default.
*/

const DEMO_DEFAULT_START = 'Demo site: payments run in the PayMongo sandbox';

it('is off by default', function () {
    expect(config('gooditems.demo.enabled'))->toBeFalse();

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('demoBanner', null))
        ->assertDontSee('Demo site notice');
});

it('is shared with every page when DEMO_MODE is on', function () {
    config(['gooditems.demo.enabled' => true]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('demoBanner', fn (string $text) => str_starts_with($text, DEMO_DEFAULT_START)
                && str_contains($text, 'Please do not enter real card or GCash details.')));
});

it('uses the wording from config', function () {
    config(['gooditems.demo.enabled' => true, 'gooditems.demo.banner' => 'Practice shop: nothing here is real.']);

    $this->get('/products')
        ->assertInertia(fn (Assert $page) => $page->where('demoBanner', 'Practice shop: nothing here is real.'));
});

it('reaches the sign-in page, both dashboards and the error pages', function () {
    config(['gooditems.demo.enabled' => true]);
    $store = Store::factory()->approved()->create();
    $admin = User::factory()->admin()->create();

    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demoBanner', fn ($t) => str_starts_with($t, DEMO_DEFAULT_START)));
    $this->actingAs($store->user)->get('/vendor')->assertInertia(fn (Assert $page) => $page->where('demoBanner', fn ($t) => str_starts_with($t, DEMO_DEFAULT_START)));
    $this->actingAs($admin)->get('/admin')->assertInertia(fn (Assert $page) => $page->where('demoBanner', fn ($t) => str_starts_with($t, DEMO_DEFAULT_START)));

    config(['app.debug' => false]);
    $this->get('/no-such-page')->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('demoBanner', fn ($t) => str_starts_with($t, DEMO_DEFAULT_START)));
});

it('leaves the error pages without it when off', function () {
    config(['app.debug' => false]);

    $this->get('/no-such-page')->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('demoBanner', null));
});
