<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Filter by stall on /products and the aisle pages: the stall list shows only
| approved stalls with visible products, counts ignore the stall filter, and
| malformed stall values are dropped rather than turned into errors.
*/

/** The product names a page shows, sorted so order doesn't matter. */
function stallFilterNames(string $url): array
{
    $names = [];
    test()->get($url)->assertOk()->assertInertia(function (Assert $page) use (&$names) {
        $names = collect($page->toArray()['props']['products']['data'])->pluck('name')->sort()->values()->all();
    });

    return $names;
}

beforeEach(function () {
    $this->kawayan = Store::factory()->approved()->create(['name' => 'Bahay Kawayan', 'slug' => 'bahay-kawayan']);
    $this->luwad = Store::factory()->approved()->create(['name' => 'Luwad', 'slug' => 'luwad']);

    Product::factory()->published()->for($this->kawayan)->create(['name' => 'Bamboo bowl']);
    Product::factory()->published()->for($this->kawayan)->create(['name' => 'Rattan tote']);
    Product::factory()->published()->for($this->luwad)->create(['name' => 'Clay mug']);

    // Neither of these may appear in the stall list or the results.
    Product::factory()->for($this->kawayan)->create(['name' => 'Draft bowl']);
    Product::factory()->published()->for(Store::factory()->suspended()->create(['name' => 'Closed', 'slug' => 'closed']))
        ->create(['name' => 'Closed stall item']);
});

it('lists approved stalls with visible product counts', function () {
    $this->get('/products')->assertInertia(fn (Assert $page) => $page
        ->where('stalls', [
            ['name' => 'Bahay Kawayan', 'slug' => 'bahay-kawayan', 'count' => 2],
            ['name' => 'Luwad', 'slug' => 'luwad', 'count' => 1],
        ])
        ->where('filters.stalls', []));
});

it('narrows results to the chosen stalls', function () {
    expect(stallFilterNames('/products?stall[]=bahay-kawayan'))->toBe(['Bamboo bowl', 'Rattan tote']);
    expect(stallFilterNames('/products?stall[]=bahay-kawayan&stall[]=luwad'))
        ->toBe(['Bamboo bowl', 'Clay mug', 'Rattan tote']);
});

it('keeps every stall in the list while one is selected', function () {
    $this->get('/products?stall[]=luwad')->assertInertia(fn (Assert $page) => $page
        ->where('filters.stalls', ['luwad'])
        ->where('stalls', [
            ['name' => 'Bahay Kawayan', 'slug' => 'bahay-kawayan', 'count' => 2],
            ['name' => 'Luwad', 'slug' => 'luwad', 'count' => 1],
        ]));
});

it('ignores malformed stall values and matches nothing for an unknown stall', function () {
    expect(stallFilterNames('/products?stall=bahay-kawayan'))
        ->toBe(['Bamboo bowl', 'Clay mug', 'Rattan tote']);
    expect(stallFilterNames('/products?stall[]=Bad%20Slug!&stall[]='))
        ->toBe(['Bamboo bowl', 'Clay mug', 'Rattan tote']);
    expect(stallFilterNames('/products?stall[]=no-such-stall'))->toBe([]);
});

it('limits the stall filter to the aisle being browsed', function () {
    $aisle = Category::factory()->create(['name' => 'Kitchen & table', 'slug' => 'kitchen-table']);
    Product::factory()->published()->for($this->luwad)->create(['name' => 'Table mug', 'category_id' => $aisle->id]);

    $this->get('/categories/kitchen-table?stall[]=luwad')->assertInertia(fn (Assert $page) => $page
        ->where('stalls', [['name' => 'Luwad', 'slug' => 'luwad', 'count' => 1]])
        ->where('filters.stalls', ['luwad']));

    expect(stallFilterNames('/categories/kitchen-table?stall[]=luwad'))->toBe(['Table mug']);
});
