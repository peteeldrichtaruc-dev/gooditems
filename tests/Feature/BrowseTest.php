<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 3, step 2: all products (and search), aisle and subcategory pages,
| with price, stock and sort filters in the URL.
*/

/** The product names on the page, in order. */
function names(Assert $page): array
{
    return collect($page->toArray()['props']['products']['data'])->pluck('name')->all();
}

function browse(string $url): array
{
    $names = [];
    test()->get($url)->assertOk()->assertInertia(function (Assert $page) use (&$names) {
        $page->component('Storefront/Browse');
        $names = names($page);
    });

    return $names;
}

describe('all products', function () {
    it('lists what shoppers can see, newest first', function () {
        Product::factory()->published()->create(['name' => 'Older', 'published_at' => now()->subDays(2)]);
        Product::factory()->published()->create(['name' => 'Newer', 'published_at' => now()->subDay()]);
        Product::factory()->create(['name' => 'Draft']);
        Product::factory()->published()->for(Store::factory()->suspended())->create(['name' => 'Suspended store']);

        expect(browse('/products'))->toBe(['Newer', 'Older']);

        $this->get('/products')->assertInertia(fn (Assert $page) => $page
            ->where('category', null)
            ->where('aisle', null)
            ->where('products.total', 2)
            ->where('filters', ['q' => '', 'min' => null, 'max' => null, 'in_stock' => false, 'sort' => 'newest', 'stalls' => []]));
    });

    it('pages 24 at a time and keeps filters in the page links', function () {
        Product::factory()->count(30)->published()->create(['stock' => 5]);

        $this->get('/products?in_stock=1&page=2')->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 6)
            ->where('products.current_page', 2)
            ->where('products.total', 30)
            ->where('products.links.1.url', fn (string $url) => str_contains($url, 'in_stock=1')));
    });

    it('shows an empty result when nothing is published', function () {
        $this->get('/products')->assertOk()->assertInertia(fn (Assert $page) => $page->where('products.data', [])->where('products.total', 0));
    });
});

describe('categories', function () {
    it('shows an aisle with its subcategories’ products', function () {
        $aisle = Category::factory()->create(['name' => 'Kitchen & table', 'slug' => 'kitchen-table', 'icon' => 'kitchen', 'blurb' => 'Stoneware, wood, linen']);
        $mugs = Category::factory()->childOf($aisle)->create(['name' => 'Mugs & cups', 'slug' => 'mugs-cups', 'position' => 1]);
        $plates = Category::factory()->childOf($aisle)->create(['name' => 'Plates', 'slug' => 'plates', 'position' => 2]);
        Product::factory()->published()->create(['name' => 'Mug', 'category_id' => $mugs->id, 'published_at' => now()]);
        Product::factory()->published()->create(['name' => 'Plate', 'category_id' => $plates->id, 'published_at' => now()->subDay()]);
        Product::factory()->published()->create(['name' => 'Tray', 'category_id' => $aisle->id, 'published_at' => now()->subDays(2)]);
        Product::factory()->published()->create(['name' => 'Elsewhere']);

        expect(browse('/categories/kitchen-table'))->toBe(['Mug', 'Plate', 'Tray']);

        $this->get('/categories/kitchen-table')->assertInertia(fn (Assert $page) => $page
            ->where('category', ['name' => 'Kitchen & table', 'slug' => 'kitchen-table', 'blurb' => 'Stoneware, wood, linen', 'icon' => 'kitchen', 'parent' => null])
            ->where('aisle.children', [['name' => 'Mugs & cups', 'slug' => 'mugs-cups'], ['name' => 'Plates', 'slug' => 'plates']]));
    });

    it('narrows to a subcategory, with its aisle for the trail and siblings', function () {
        $aisle = Category::factory()->create(['name' => 'Kitchen & table', 'slug' => 'kitchen-table', 'icon' => 'kitchen']);
        $mugs = Category::factory()->childOf($aisle)->create(['name' => 'Mugs & cups', 'slug' => 'mugs-cups']);
        $plates = Category::factory()->childOf($aisle)->create();
        Product::factory()->published()->create(['name' => 'Mug', 'category_id' => $mugs->id]);
        Product::factory()->published()->create(['name' => 'Plate', 'category_id' => $plates->id]);

        expect(browse('/categories/mugs-cups'))->toBe(['Mug']);

        $this->get('/categories/mugs-cups')->assertInertia(fn (Assert $page) => $page
            ->where('category.parent', ['name' => 'Kitchen & table', 'slug' => 'kitchen-table'])
            ->where('category.icon', 'kitchen')
            ->where('aisle.slug', 'kitchen-table')
            ->has('aisle.children', 2));
    });

    it('returns 404 for an unknown category', function () {
        $this->get('/categories/nothing-here')->assertNotFound();
    });
});

describe('search', function () {
    beforeEach(function () {
        Product::factory()->published()->create(['name' => 'Stoneware mug, ash glaze', 'description' => 'Wheel-thrown in Marikina.', 'published_at' => now()]);
        Product::factory()->published()->create(['name' => 'Serving bowl', 'description' => 'Ash glaze, speckled.', 'published_at' => now()->subDay()]);
        Product::factory()->published()->create(['name' => '100% cotton runner', 'description' => 'Woven.', 'published_at' => now()->subDays(2)]);
        Product::factory()->create(['name' => 'Draft mug']);
    });

    it('finds words in names and descriptions, ignoring case', function () {
        expect(browse('/products?q=ASH'))->toBe(['Stoneware mug, ash glaze', 'Serving bowl'])
            ->and(browse('/products?q=marikina'))->toBe(['Stoneware mug, ash glaze']);
    });

    it('needs every word to appear somewhere', function () {
        expect(browse('/products?q=ash+mug'))->toBe(['Stoneware mug, ash glaze'])
            ->and(browse('/products?q=ash+teapot'))->toBe([]);
    });

    it('treats % and _ as plain characters', function () {
        expect(browse('/products?q=%25'))->toBe(['100% cotton runner'])
            ->and(browse('/products?q=_'))->toBe([]);
    });

    it('searches within a category too', function () {
        $aisle = Category::factory()->create(['slug' => 'bowls']);
        Product::factory()->published()->create(['name' => 'Ash bowl', 'category_id' => $aisle->id]);

        expect(browse('/categories/bowls?q=ash'))->toBe(['Ash bowl']);
    });

    it('sends the old search address to the results page with the query', function () {
        $this->get('/search?q=ash+mug')->assertRedirect('/products?q=ash%20mug');
    });
});

describe('filters and sorting', function () {
    beforeEach(function () {
        Product::factory()->published()->create(['name' => 'Soap', 'price_cents' => 18500, 'stock' => 40, 'published_at' => now()->subDays(3)]);
        Product::factory()->published()->create(['name' => 'Mug', 'price_cents' => 65000, 'stock' => 0, 'published_at' => now()->subDays(2)]);
        Product::factory()->published()->create(['name' => 'Throw', 'price_cents' => 285000, 'stock' => 5, 'published_at' => now()->subDay()]);
    });

    it('filters by a price range in pesos, inclusive', function () {
        expect(browse('/products?min=185&max=650'))->toBe(['Mug', 'Soap'])
            ->and(browse('/products?min=₱1,000'))->toBe(['Throw'])
            ->and(browse('/products?max=184.99'))->toBe([]);
    });

    it('swaps a reversed range and ignores nonsense', function () {
        expect(browse('/products?min=650&max=185'))->toBe(['Mug', 'Soap'])
            ->and(browse('/products?min=cheap&max=-5&sort=random'))->toBe(['Throw', 'Mug', 'Soap']);

        $this->get('/products?min=650&max=185&sort=random')->assertInertia(fn (Assert $page) => $page
            ->where('filters.min', '185')
            ->where('filters.max', '650')
            ->where('filters.sort', 'newest'));
    });

    it('hides sold-out products when asked', function () {
        expect(browse('/products?in_stock=1'))->toBe(['Throw', 'Soap']);
    });

    it('sorts by price both ways', function () {
        expect(browse('/products?sort=price_asc'))->toBe(['Soap', 'Mug', 'Throw'])
            ->and(browse('/products?sort=price_desc'))->toBe(['Throw', 'Mug', 'Soap']);
    });
});
