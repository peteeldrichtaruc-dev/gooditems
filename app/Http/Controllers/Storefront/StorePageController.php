<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\StorefrontProductResource;
use App\Models\Store;
use App\Support\PageMeta;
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

        $app = config('app.name');

        return Inertia::render('Storefront/Store', [
            'meta' => PageMeta::make(
                description: rtrim($store->tagline, '. ').". Stall {$store->stall_number} at {$app}, shipping from {$store->town()}. ".($store->description ?? ''),
                canonical: route('stores.show', $store->slug),
                image: $store->bannerUrl() ?? $store->logoUrl(),
                type: 'profile',
            ),
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
                'stall' => $store->stall_number,
                'tagline' => $store->tagline,
                'description' => $store->description,
                'town' => $store->town(),
                'logo_url' => $store->logoUrl(400),
                'banner_url' => $store->bannerUrl(1600),
                'banner_srcset' => $store->bannerSrcset(),
                'shipping_fee_cents' => $store->shipping_fee_cents,
                'cod' => $store->takesCashOnDelivery(),
                'rating' => $store->ratingSummary(),
            ],
            'products' => StorefrontProductResource::collection(
                $store->products()->visible()->forBoards()->latest('published_at')->latest('id')->get(),
            )->resolve(),
            'isOwner' => $request->user()?->id === $store->user_id,
        ]);
    }
}
