<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\StorefrontDemoData;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Storefront home. Until chunk 3 the data comes from StorefrontDemoData in the
     * local environment only; everywhere else the sections are empty and the page
     * shows its empty states. Chunk 3 swaps these arrays for Eloquent queries.
     */
    public function __invoke(): Response
    {
        $demo = StorefrontDemoData::enabled();

        $products = $demo ? StorefrontDemoData::products() : [];
        $stores = $demo ? StorefrontDemoData::stores() : [];

        return Inertia::render('Storefront/Home', [
            'featuredProducts' => $products,
            'featuredStores' => array_map(
                fn (array $store) => collect($store)->except('shipping_fee_cents')->all(),
                $stores,
            ),
            'exampleBasket' => $this->exampleBasket($products, $stores),
        ]);
    }

    /**
     * A worked one-checkout example built from the first product of the first two
     * stores that have featured products. Null when fewer than two stores qualify.
     *
     * @param  list<array<string, mixed>>  $products
     * @param  list<array<string, mixed>>  $stores
     * @return array{groups: list<array<string, mixed>>}|null
     */
    private function exampleBasket(array $products, array $stores): ?array
    {
        $shippingBySlug = collect($stores)->pluck('shipping_fee_cents', 'slug');

        $groups = collect($products)
            ->filter(fn (array $product) => $product['stock'] > 0 && $shippingBySlug->has($product['store']['slug']))
            ->unique(fn (array $product) => $product['store']['slug'])
            ->take(2)
            ->map(fn (array $product) => [
                'store' => $product['store'],
                'items' => [['name' => $product['name'], 'qty' => 1, 'price_cents' => $product['price_cents']]],
                'shipping_cents' => $shippingBySlug[$product['store']['slug']],
            ])
            ->values();

        return $groups->count() === 2 ? ['groups' => $groups->all()] : null;
    }
}
