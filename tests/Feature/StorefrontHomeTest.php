<?php

use App\Support\StorefrontDemoData;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The home page shows demo data only in the local environment. Everywhere else,
| production included, its sections are empty and the page shows its empty states.
| (Inertia assertions check the props the page renders from; Home.vue shows the
| EmptyState for each empty section.)
*/

function useEnvironment(string $env): void
{
    app()->detectEnvironment(fn () => $env);
}

it('returns empty sections in production', function () {
    useEnvironment('production');

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Home')
            ->where('featuredProducts', [])
            ->where('featuredStores', [])
            ->where('exampleBasket', null)
            ->where('navCategories', []));
});

it('never shows demo data in production, even with the demo flag on', function () {
    useEnvironment('production');
    config(['gooditems.demo_data' => true]);

    expect(StorefrontDemoData::enabled())->toBeFalse();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('featuredProducts', [])
            ->where('featuredStores', []));
});

it('returns demo data in the local environment', function () {
    useEnvironment('local');
    config(['gooditems.demo_data' => true]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Home')
            ->has('featuredProducts', count(StorefrontDemoData::products()), fn (Assert $product) => $product
                ->whereType('slug', 'string')
                ->whereType('name', 'string')
                ->whereType('price_cents', 'integer')
                ->whereType('stock', 'integer')
                ->where('image_url', null)
                ->whereType('category_icon', 'string')
                ->has('store', fn (Assert $store) => $store
                    ->whereType('slug', 'string')
                    ->whereType('name', 'string')
                    ->whereType('stall', 'integer')))
            ->has('featuredStores', count(StorefrontDemoData::stores()), fn (Assert $store) => $store
                ->whereType('slug', 'string')
                ->whereType('name', 'string')
                ->whereType('stall', 'integer')
                ->whereType('town', 'string')
                ->whereType('tagline', 'string')
                ->missing('shipping_fee_cents'))
            ->has('exampleBasket.groups', 2)
            ->has('navCategories', count(StorefrontDemoData::categories())));
});

it('builds the example basket from two different stores with their shipping fees', function () {
    useEnvironment('local');
    config(['gooditems.demo_data' => true]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('exampleBasket.groups.0.store.slug', 'kape-bukid')
            ->where('exampleBasket.groups.0.shipping_cents', 12000)
            ->where('exampleBasket.groups.1.store.slug', 'luwad-studio')
            ->where('exampleBasket.groups.1.items.0.price_cents', 65000));
});

it('shows the empty states locally when demo data is switched off', function () {
    useEnvironment('local');
    config(['gooditems.demo_data' => false]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('featuredProducts', [])
            ->where('featuredStores', [])
            ->where('exampleBasket', null));
});
