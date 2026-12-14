<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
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
            // Products arrive in chunk 2.
            'products' => [],
            'isOwner' => $request->user()?->id === $store->user_id,
        ]);
    }
}
