<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A store's public page. Only approved stores exist publicly: pending,
 * rejected and suspended stores are a plain 404 (not a hint that they exist).
 */
class StorePageController extends Controller
{
    public function __invoke(Request $request, string $slug): Response
    {
        $store = Store::query()
            ->where('slug', $slug)
            ->where('status', StoreStatus::Approved)
            ->firstOrFail();

        return Inertia::render('Storefront/Store', [
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
                'stall' => $store->stall_number,
                'tagline' => $store->tagline,
                'description' => $store->description,
                'town' => $store->town(),
                'logo_url' => $store->logoUrl(),
                'banner_url' => $store->bannerUrl(),
                'shipping_fee_cents' => $store->shipping_fee_cents,
            ],
            'products' => $store->products()->visible()
                ->with(['primaryImage', 'category.parent'])
                ->latest('published_at')
                ->latest('id')
                ->get()
                ->map(fn (Product $product) => [
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'price_cents' => $product->price_cents,
                    'stock' => $product->stock,
                    'image_url' => $product->primaryImage?->url(),
                    'category_icon' => ($product->category?->icon ?? $product->category?->parent?->icon)?->value,
                    'store' => ['slug' => $store->slug, 'name' => $store->name, 'stall' => $store->stall_number],
                ])->all(),
            'isOwner' => $request->user()?->id === $store->user_id,
        ]);
    }
}
