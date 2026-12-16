<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductImage;

/**
 * schema.org JSON-LD for search engines, rendered into the SSR head by
 * PageMeta.vue. Only facts the page itself shows: no SKU, no invented brand.
 */
class StructuredData
{
    /**
     * @param  list<array{name: string, url: string}>  $trail  Home first, the product last.
     * @return list<array<string, mixed>>
     */
    public static function product(Product $product, array $trail): array
    {
        $store = $product->store;
        $url = route('products.show', $product->slug);

        $offer = [
            '@type' => 'Offer',
            'url' => $url,
            'price' => number_format($product->price_cents / 100, 2, '.', ''),
            'priceCurrency' => 'PHP',
            'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller' => ['@type' => 'Organization', 'name' => $store->name, 'url' => route('stores.show', $store->slug)],
        ];

        if ($store->shipping_fee_cents !== null) {
            $offer['shippingDetails'] = [
                '@type' => 'OfferShippingDetails',
                'shippingRate' => [
                    '@type' => 'MonetaryAmount',
                    'value' => number_format($store->shipping_fee_cents / 100, 2, '.', ''),
                    'currency' => 'PHP',
                ],
                'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'PH'],
            ];
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'url' => $url,
            'image' => $product->images->map(fn (ProductImage $image) => $image->url())->values()->all(),
            'offers' => $offer,
        ];

        if ($product->description) {
            $data['description'] = $product->description;
        }

        if ($product->rating_count > 0) {
            $data['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $product->ratingAverage(),
                'reviewCount' => $product->rating_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        return [$data, self::breadcrumbs($trail)];
    }

    /**
     * @param  list<array{name: string, url: string}>  $trail
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($trail)->values()->map(fn (array $crumb, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ])->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function home(): array
    {
        $app = config('app.name');
        $home = route('home');

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $app,
                'url' => $home,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('products.index').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $app,
                'url' => $home,
                'logo' => url('/icon-512.png'),
            ],
        ];
    }

    /**
     * One script's worth of JSON, safe inside <script>: "<", ">" and "&" are
     * escaped, so text like "</script>" in a product name can't break out.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public static function encode(array $items): ?string
    {
        if ($items === []) {
            return null;
        }

        return json_encode(
            count($items) === 1 ? $items[0] : $items,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }
}
