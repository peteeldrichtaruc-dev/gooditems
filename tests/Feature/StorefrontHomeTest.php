<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The home page runs on real data: aisles with products, the newest visible
| products, stores with products and a worked one-basket example. With nothing
| published, every section is empty and Home.vue shows its empty states.
*/

it('returns empty sections when nothing is published', function () {
    Category::factory()->create();
    Product::factory()->create(); // a draft
    Store::factory()->approved()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Home')
            ->where('featuredCategories', [])
            ->where('featuredProducts', [])
            ->where('featuredStores', [])
            ->where('exampleBasket', null));
});

it('shows the newest visible products as boards', function () {
    $older = Product::factory()->published()->create(['published_at' => now()->subDays(2)]);
    $newer = Product::factory()->published()->create(['published_at' => now()->subDay(), 'price_cents' => 65000, 'stock' => 2]);
    Product::factory()->create(); // draft
    Product::factory()->published()->for(Store::factory()->suspended())->create();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('featuredProducts', 2)
            ->where('featuredProducts.0', [
                'slug' => $newer->slug,
                'name' => $newer->name,
                'price_cents' => 65000,
                'stock' => 2,
                'image_url' => $newer->images()->first()->url(800),
                'image_srcset' => null,
                'rating' => null,
                'category_icon' => null,
                'store' => ['slug' => $newer->store->slug, 'name' => $newer->store->name, 'stall' => $newer->store->stall_number],
            ])
            ->where('featuredProducts.1.slug', $older->slug));
});

it('caps new arrivals at 8', function () {
    Product::factory()->count(10)->published()->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('featuredProducts', 8));
});

it('features aisles and stores that have something to sell', function () {
    $coffee = Category::factory()->create(['name' => 'Coffee & pantry', 'slug' => 'coffee-pantry', 'icon' => 'coffee', 'position' => 1]);
    $kitchen = Category::factory()->create(['slug' => 'kitchen-table', 'position' => 2]);
    Category::factory()->create(['slug' => 'empty-aisle', 'position' => 3]);
    $mugs = Category::factory()->childOf($kitchen)->create();

    $store = Store::factory()->approved()->create(['tagline' => 'Small-lot arabica']);
    Product::factory()->for($store)->published()->create(['category_id' => $coffee->id, 'published_at' => now()->subDay()]);
    Product::factory()->published()->create(['category_id' => $mugs->id]); // via its subcategory
    Store::factory()->approved()->create(); // nothing published

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('featuredCategories', 2)
            ->where('featuredCategories.0', ['slug' => 'coffee-pantry', 'name' => 'Coffee & pantry', 'blurb' => null, 'icon' => 'coffee'])
            ->where('featuredCategories.1.slug', 'kitchen-table')
            ->has('featuredStores', 2)
            ->has('featuredStores.1', fn (Assert $s) => $s
                ->where('slug', $store->slug)
                ->where('name', $store->name)
                ->where('stall', $store->stall_number)
                ->where('tagline', 'Small-lot arabica')
                ->whereType('town', 'string')
                ->missing('shipping_fee_cents')));
});

it('builds the example basket from two stores with their shipping fees', function () {
    $a = Store::factory()->approved()->create();
    $a->forceFill(['shipping_fee_cents' => 12000])->save();
    $b = Store::factory()->approved()->create();
    $b->forceFill(['shipping_fee_cents' => 9000])->save();
    Product::factory()->for($a)->published()->create(['price_cents' => 42000, 'published_at' => now()->subHour()]);
    Product::factory()->for($b)->published()->create(['price_cents' => 18500, 'published_at' => now()]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('exampleBasket.groups.0.store.slug', $b->slug)
            ->where('exampleBasket.groups.0.shipping_cents', 9000)
            ->where('exampleBasket.groups.0.items.0.price_cents', 18500)
            ->where('exampleBasket.groups.1.store.slug', $a->slug)
            ->where('exampleBasket.groups.1.shipping_cents', 12000));
});

it('leaves out the example basket without two stores that ship', function () {
    $a = Store::factory()->approved()->create();
    $a->forceFill(['shipping_fee_cents' => 12000])->save();
    Product::factory()->for($a)->published()->count(2)->create();
    Product::factory()->published()->create(); // its store has no shipping fee yet

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('exampleBasket', null));
});
