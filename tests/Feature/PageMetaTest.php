<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Support\PageMeta;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Vite as ViteFacade;
use Illuminate\Support\HtmlString;
use Inertia\Testing\AssertableInertia as Assert;

/** Vite as after a build: built files get a hash in their name. */
function hashedVite(): void
{
    ViteFacade::clearResolvedInstance();
    app()->instance(Vite::class, new class extends Vite
    {
        public function __invoke($entrypoints, $buildDirectory = null)
        {
            return new HtmlString('');
        }

        public function asset($asset, $buildDirectory = null)
        {
            return asset('build/assets/'.pathinfo($asset, PATHINFO_FILENAME).'-Hx3k9q.'.pathinfo($asset, PATHINFO_EXTENSION));
        }
    });
}

/*
| Chunk 3, step 3: search and sharing tags on storefront pages. The page
| renders them from the `meta` prop (PageMeta component) into the SSR head.
*/

it('cleans and shortens descriptions, and marks pages that shouldn’t be indexed', function () {
    $meta = PageMeta::make(str_repeat("Hand-thrown \n\n mug. ", 30), 'https://example.test/x', index: false);

    expect($meta['description'])->not->toContain("\n")
        ->and(mb_strlen($meta['description']))->toBeLessThanOrEqual(163)
        ->and($meta['robots'])->toBe('noindex, follow')
        ->and(PageMeta::make('Short.', 'https://example.test')['robots'])->toBeNull();
});

it('describes a product with its photo, price and availability', function () {
    $product = Product::factory()->published()->create([
        'name' => 'Stoneware mug',
        'slug' => 'stoneware-mug',
        'description' => "Wheel-thrown in Marikina.\n\nEach one varies.",
        'price_cents' => 65000,
        'stock' => 0,
    ]);

    $this->get('/products/stoneware-mug')->assertInertia(fn (Assert $page) => $page
        ->where('meta.description', 'Wheel-thrown in Marikina. Each one varies.')
        ->where('meta.canonical', route('products.show', 'stoneware-mug'))
        ->where('meta.image', fn (string $url) => str_ends_with($url, "/storage/products/{$product->id}/main.jpg"))
        ->where('meta.type', 'product')
        ->where('meta.robots', null)
        ->where('meta.extra', [
            'product:price:amount' => '650.00',
            'product:price:currency' => 'PHP',
            'product:availability' => 'out of stock',
        ]));
});

it('falls back to a plain sentence and the Gooditems sign when a product has neither', function () {
    hashedVite();
    $store = Store::factory()->approved()->create(['name' => 'Luwad Studio']);
    Product::factory()->published()->for($store)->create(['name' => 'Bowl', 'slug' => 'bowl', 'description' => ''])->images()->delete();

    $this->get('/products/bowl')->assertInertia(fn (Assert $page) => $page
        ->where('meta.description', 'Bowl, sold by Luwad Studio at '.config('app.name').'.')
        ->where('meta.image', url('build/assets/gooditems-social-Hx3k9q.png'))
        ->where('meta.extra.og:image:width', '1200')
        ->where('meta.extra.og:image:height', '630'));
});

it('keeps only the page number in a category’s canonical URL', function () {
    Category::factory()->create(['name' => 'Kitchen & table', 'slug' => 'kitchen-table', 'blurb' => 'Stoneware, wood, linen']);

    $this->get('/categories/kitchen-table?sort=price_asc&min=100&in_stock=1')->assertInertia(fn (Assert $page) => $page
        ->where('meta.canonical', route('categories.show', 'kitchen-table'))
        ->where('meta.description', fn (string $d) => str_starts_with($d, 'Kitchen & table: Stoneware, wood, linen.'))
        ->where('meta.robots', null));

    Product::factory()->count(25)->published()->create(['category_id' => Category::where('slug', 'kitchen-table')->value('id')]);

    $this->get('/categories/kitchen-table?page=2&sort=price_desc')->assertInertia(fn (Assert $page) => $page
        ->where('meta.canonical', route('categories.show', 'kitchen-table').'?page=2'));
});

it('keeps search results out of search engines', function () {
    $this->get('/products?q=mug')->assertInertia(fn (Assert $page) => $page
        ->where('meta.canonical', route('products.index'))
        ->where('meta.robots', 'noindex, follow'));

    $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('meta.robots', null));
});

it('describes a store with its stall, town and banner', function () {
    $store = Store::factory()->approved()->create([
        'name' => 'Luwad Studio',
        'slug' => 'luwad-studio',
        'tagline' => 'Wheel-thrown stoneware.',
        'description' => 'Two potters in Marikina.',
        'banner_path' => 'stores/banner.jpg',
    ]);

    $this->get('/stores/luwad-studio')->assertInertia(fn (Assert $page) => $page
        ->where('meta.description', "Wheel-thrown stoneware. Stall {$store->stall_number} at ".config('app.name').", shipping from {$store->town()}. Two potters in Marikina.")
        ->where('meta.canonical', route('stores.show', 'luwad-studio'))
        ->where('meta.image', fn (string $url) => str_ends_with($url, '/storage/stores/banner.jpg'))
        ->where('meta.type', 'profile'));
});

it('gives the home page its description and canonical URL', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('meta.canonical', route('home'))
        ->where('meta.description', fn (string $d) => str_contains($d, 'independent Filipino stores')));
});

it('shares the Gooditems sign by default, as an absolute hashed URL', function () {
    hashedVite();

    expect(PageMeta::DEFAULT_IMAGE)->toBe('resources/images/brand/generated/gooditems-social.png')
        ->and(file_exists(base_path(PageMeta::DEFAULT_IMAGE)))->toBeTrue()
        ->and(getimagesize(base_path(PageMeta::DEFAULT_IMAGE)))->toMatchArray([0 => 1200, 1 => 630]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('meta.image', url('build/assets/gooditems-social-Hx3k9q.png'))
        ->where('meta.image', fn (string $url) => str_starts_with($url, 'https://') || str_starts_with($url, 'http://')));
});

it('keeps a page’s own picture instead of the sign', function () {
    hashedVite();
    $meta = PageMeta::make('A mug.', 'https://example.test/x', 'https://example.test/mug.jpg');

    expect($meta['image'])->toBe('https://example.test/mug.jpg')
        ->and($meta['extra'])->toBe([]);
});
