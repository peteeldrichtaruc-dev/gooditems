<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Seller dashboard home: the stall at a glance and a setup checklist. Products,
 * orders and earnings join it in chunks 2, 6 and 8.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $store = $request->user()->store;

        return Inertia::render('Vendor/Dashboard', [
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
                'stall_number' => $store->stall_number,
                'town' => $store->town(),
                'logo_url' => $store->logoUrl(),
                'shipping_fee_cents' => $store->shipping_fee_cents,
            ],
            'checklist' => [
                ['key' => 'logo', 'label' => 'Add your logo', 'done' => $store->logo_path !== null],
                ['key' => 'banner', 'label' => 'Add a banner for your store page', 'done' => $store->banner_path !== null],
                ['key' => 'shipping', 'label' => 'Set your shipping fee', 'done' => $store->shipping_fee_cents !== null],
            ],
        ]);
    }
}
