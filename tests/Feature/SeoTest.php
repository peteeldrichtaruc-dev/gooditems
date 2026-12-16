<?php

use App\Http\Controllers\Seo\SitemapController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 12, step 1: sitemap, robots.txt and structured data.
*/

function jsonLd(Assert $page): array
{
    $json = $page->toArray()['props']['meta']['json_ld'];

    return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
}

it('lists only public pages in the sitemap', function () {
    $aisle = Category::factory()->create(['slug' => 'kitchen-table']);
    $mugs = Category::factory()->childOf($aisle)->create(['slug' => 'mugs-cups']);
    Category::factory()->create(['slug' => 'empty-aisle']);

    $open = Store::factory()->approved()->withShippingFee()->create(['slug' => 'luwad-studio']);
    $closed = Store::factory()->suspended()->create(['slug' => 'closed-stall']);
    Store::factory()->create(['slug' => 'pending-stall']);

    Product::factory()->for($open)->published()->create(['slug' => 'ash-glaze-mug', 'category_id' => $mugs->id]);
    Product::factory()->for($open)->create(['slug' => 'draft-bowl', 'category_id' => $mugs->id]);
    Product::factory()->for($closed)->published()->create(['slug' => 'hidden-plate']);

    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = $response->getContent();
    expect($xml)
        ->toContain('<loc>'.route('home').'</loc>')
        ->toContain('<loc>'.route('products.index').'</loc>')
        ->toContain('<loc>'.route('stores.index').'</loc>')
        ->toContain('<loc>'.route('categories.show', 'kitchen-table').'</loc>')
        ->toContain('<loc>'.route('categories.show', 'mugs-cups').'</loc>')
        ->toContain('<loc>'.route('stores.show', 'luwad-studio').'</loc>')
        ->toContain('<loc>'.route('products.show', 'ash-glaze-mug').'</loc>')
        ->not->toContain('empty-aisle')
        ->not->toContain('closed-stall')
        ->not->toContain('pending-stall')
        ->not->toContain('draft-bowl')
        ->not->toContain('hidden-plate')
        ->toContain('<lastmod>');

    // Valid XML with one <url> per page, the Stalls page and the four legal documents included.
    $doc = simplexml_load_string($xml);
    expect($doc)->not->toBeFalse()->and(count($doc->url))->toBe(11)
        ->and($xml)->toContain('<loc>'.route('legal.refunds').'</loc>');
});

it('caches the sitemap for an hour', function () {
    $store = Store::factory()->approved()->withShippingFee()->create();
    $this->get('/sitemap.xml')->assertOk();

    Product::factory()->for($store)->published()->create(['slug' => 'added-later']);
    expect($this->get('/sitemap.xml')->getContent())->not->toContain('added-later');

    Cache::forget(SitemapController::CACHE_KEY);
    expect($this->get('/sitemap.xml')->getContent())->toContain('added-later');
});

it('keeps crawlers out of private areas in production and points to the sitemap', function () {
    app()->detectEnvironment(fn () => 'production');

    $body = $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->getContent();

    expect($body)
        ->toContain("User-agent: *\n")
        ->toContain("Disallow: /admin\n")
        ->toContain("Disallow: /vendor\n")
        ->toContain("Disallow: /account\n")
        ->toContain("Disallow: /checkout\n")
        ->toContain('Sitemap: '.route('sitemap'))
        ->not->toContain("Disallow: /\n");
});

it('asks crawlers to stay away outside production', function () {
    expect($this->get('/robots.txt')->assertOk()->getContent())
        ->toBe("User-agent: *\nDisallow: /\n");
});

it('describes a product for search engines', function () {
    $aisle = Category::factory()->create(['name' => 'Kitchen & table', 'slug' => 'kitchen-table']);
    $mugs = Category::factory()->childOf($aisle)->create(['name' => 'Mugs & cups', 'slug' => 'mugs-cups']);
    $store = Store::factory()->approved()->withShippingFee(12000)->create(['name' => 'Luwad Studio', 'slug' => 'luwad-studio']);
    $product = Product::factory()->for($store)->published()->create([
        'name' => 'Ash glaze mug', 'slug' => 'ash-glaze-mug', 'category_id' => $mugs->id,
        'description' => 'Stoneware, holds 300 ml.', 'price_cents' => 65000, 'stock' => 3, 'sku' => 'LS-SECRET',
    ]);
    $product->images()->create(['path' => 'products/front.jpg', 'position' => 0]);
    reviewOf($product, 5);
    reviewOf($product, 4);

    $this->get('/products/ash-glaze-mug')->assertOk()->assertInertia(function (Assert $page) use ($product) {
        [$data, $crumbs] = jsonLd($page);

        expect($data)
            ->toMatchArray([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => 'Ash glaze mug',
                'description' => 'Stoneware, holds 300 ml.',
                'url' => route('products.show', 'ash-glaze-mug'),
            ])
            ->and($data['image'])->toBe($product->images()->orderBy('position')->get()->map->url()->all())
            ->and($data['image'])->toHaveCount(2)
            ->and($data['offers'])->toMatchArray([
                '@type' => 'Offer',
                'price' => '650.00',
                'priceCurrency' => 'PHP',
                'availability' => 'https://schema.org/InStock',
            ])
            ->and($data['offers']['seller'])->toMatchArray(['name' => 'Luwad Studio', 'url' => route('stores.show', 'luwad-studio')])
            ->and($data['offers']['shippingDetails']['shippingRate'])->toMatchArray(['value' => '120.00', 'currency' => 'PHP'])
            ->and($data['aggregateRating'])->toMatchArray(['ratingValue' => 4.5, 'reviewCount' => 2, 'bestRating' => 5])
            ->and(json_encode($data))->not->toContain('LS-SECRET');

        expect($crumbs['@type'])->toBe('BreadcrumbList')
            ->and(collect($crumbs['itemListElement'])->pluck('name')->all())
            ->toBe([config('app.name'), 'Kitchen & table', 'Mugs & cups', 'Ash glaze mug'])
            ->and($crumbs['itemListElement'][3]['position'])->toBe(4);
    });
});

it('leaves out ratings when there are none and marks sold-out products', function () {
    $store = Store::factory()->approved()->withShippingFee()->create();
    Product::factory()->for($store)->published()->create(['slug' => 'sold-out-bag', 'stock' => 0, 'description' => null, 'category_id' => null]);

    $this->get('/products/sold-out-bag')->assertOk()->assertInertia(function (Assert $page) {
        [$data, $crumbs] = jsonLd($page);

        expect($data)->not->toHaveKey('aggregateRating')
            ->not->toHaveKey('description')
            ->and($data['offers']['availability'])->toBe('https://schema.org/OutOfStock')
            ->and($crumbs['itemListElement'])->toHaveCount(2);
    });
});

it('escapes product text so it cannot break out of the script tag', function () {
    $store = Store::factory()->approved()->withShippingFee()->create();
    Product::factory()->for($store)->published()->create([
        'slug' => 'odd-name', 'name' => 'Mug </script><script>alert(1)</script> & co',
    ]);

    $this->get('/products/odd-name')->assertOk()->assertInertia(function (Assert $page) {
        $raw = $page->toArray()['props']['meta']['json_ld'];

        expect($raw)->not->toContain('<')->not->toContain('>')->not->toContain('&')
            ->and(jsonLd($page)[0]['name'])->toBe('Mug </script><script>alert(1)</script> & co');
    });
});

it('describes the site and its search on the home page', function () {
    $this->get('/')->assertOk()->assertInertia(function (Assert $page) {
        [$site, $org] = jsonLd($page);

        expect($site['@type'])->toBe('WebSite')
            ->and($site['potentialAction']['target']['urlTemplate'])->toBe(route('products.index').'?q={search_term_string}')
            ->and($org)->toMatchArray(['@type' => 'Organization', 'name' => config('app.name'), 'url' => route('home')]);
    });
});

it('adds no structured data to other storefront pages', function () {
    $store = Store::factory()->approved()->withShippingFee()->create(['slug' => 'luwad-studio']);

    $this->get('/stores/luwad-studio')->assertOk()->assertInertia(fn (Assert $page) => $page->where('meta.json_ld', null));
    $this->get('/products')->assertOk()->assertInertia(fn (Assert $page) => $page->where('meta.json_ld', null));
});
