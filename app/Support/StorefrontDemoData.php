<?php

namespace App\Support;

/**
 * Fictional storefront content for local development only.
 *
 * Shapes match the props in resources/js/types/storefront.ts. Delete this class in
 * roadmap chunk 3, when HomeController switches to Eloquent queries and seeders.
 */
class StorefrontDemoData
{
    public static function enabled(): bool
    {
        return app()->isLocal() && config('gooditems.demo_data');
    }

    /** @return list<array{slug: string, name: string, blurb: string|null, icon: string|null}> */
    public static function categories(): array
    {
        return [
            ['slug' => 'coffee-pantry', 'name' => 'Coffee & pantry', 'blurb' => 'Beans, tablea, jams', 'icon' => 'coffee'],
            ['slug' => 'kitchen-table', 'name' => 'Kitchen & table', 'blurb' => 'Stoneware, wood, linen', 'icon' => 'kitchen'],
            ['slug' => 'bags-woven', 'name' => 'Bags & woven goods', 'blurb' => 'Bayong, totes, banig', 'icon' => 'bag'],
            ['slug' => 'bath-body', 'name' => 'Bath & body', 'blurb' => 'Soap, oils, balms', 'icon' => 'bath'],
            ['slug' => 'home-decor', 'name' => 'Home & decor', 'blurb' => 'Lamps, candles, prints', 'icon' => 'lamp'],
            ['slug' => 'snacks-pasalubong', 'name' => 'Snacks & pasalubong', 'blurb' => 'Pili, otap, dried mango', 'icon' => 'snack'],
        ];
    }

    /** @return list<array{slug: string, name: string, stall: int, town: string, tagline: string, shipping_fee_cents: int}> */
    public static function stores(): array
    {
        return [
            ['slug' => 'kape-bukid', 'name' => 'Kape Bukid', 'stall' => 12, 'town' => 'La Trinidad, Benguet', 'tagline' => 'Small-lot arabica roasted every Monday', 'shipping_fee_cents' => 12000],
            ['slug' => 'luwad-studio', 'name' => 'Luwad Studio', 'stall' => 7, 'town' => 'Marikina City', 'tagline' => 'Wheel-thrown stoneware for everyday use', 'shipping_fee_cents' => 15000],
            ['slug' => 'habi-lane', 'name' => 'Habi Lane', 'stall' => 21, 'town' => 'Paoay, Ilocos Norte', 'tagline' => 'Inabel throws, runners and pouches', 'shipping_fee_cents' => 13000],
            ['slug' => 'sabon-ni-lola', 'name' => 'Sabon ni Lola', 'stall' => 3, 'town' => 'Lipa, Batangas', 'tagline' => 'Cold-process soap with coconut and calamansi', 'shipping_fee_cents' => 9000],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function products(): array
    {
        $stores = collect(self::stores())->keyBy('slug')
            ->map(fn (array $store) => ['slug' => $store['slug'], 'name' => $store['name'], 'stall' => $store['stall']]);

        $product = fn (string $slug, string $name, int $priceCents, int $stock, string $store, string $icon) => [
            'slug' => $slug,
            'name' => $name,
            'price_cents' => $priceCents,
            'stock' => $stock,
            'image_url' => null,
            'category_icon' => $icon,
            'store' => $stores[$store],
        ];

        return [
            $product('benguet-arabica-250g', 'Benguet arabica, medium roast, 250 g', 42000, 18, 'kape-bukid', 'coffee'),
            $product('ash-glaze-mug', 'Stoneware mug, ash glaze, 350 ml', 65000, 2, 'luwad-studio', 'kitchen'),
            $product('inabel-table-runner', 'Inabel table runner, binakol weave', 129900, 6, 'habi-lane', 'bag'),
            $product('calamansi-soap-bar', 'Calamansi and coconut soap bar', 18500, 40, 'sabon-ni-lola', 'bath'),
            $product('tablea-pack', 'Tablea tsokolate, 10 pieces', 26000, 0, 'kape-bukid', 'snack'),
            $product('serving-bowl-large', 'Serving bowl, speckled white, 24 cm', 148000, 4, 'luwad-studio', 'kitchen'),
            $product('inabel-coin-pouch', 'Inabel coin pouch with zip', 32000, 25, 'habi-lane', 'bag'),
            $product('tanglad-body-oil', 'Tanglad body oil, 100 ml', 39500, 9, 'sabon-ni-lola', 'bath'),
        ];
    }
}
