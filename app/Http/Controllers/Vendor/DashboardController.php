<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Support\CodLimit;
use App\Support\StoreEarnings;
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
        $products = $store->products()->toBase()
            ->selectRaw("count(*) as total, sum(case when status = 'published' then 1 else 0 end) as published, sum(case when status = 'published' and stock = 0 then 1 else 0 end) as sold_out")
            ->first();
        $orders = $store->subOrders()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Vendor/Dashboard', [
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
                'stall_number' => $store->stall_number,
                'town' => $store->town(),
                'logo_url' => $store->logoUrl(400),
                'shipping_fee_cents' => $store->shipping_fee_cents,
            ],
            'checklist' => [
                ['key' => 'logo', 'label' => 'Add your logo', 'done' => $store->logo_path !== null],
                ['key' => 'banner', 'label' => 'Add a banner for your store page', 'done' => $store->banner_path !== null],
                ['key' => 'shipping', 'label' => 'Set your shipping fee', 'done' => $store->shipping_fee_cents !== null],
                ['key' => 'product', 'label' => 'Publish your first product', 'done' => (int) $products->published > 0],
            ],
            'orders' => [
                'new' => (int) ($orders['pending'] ?? 0),
                'packing' => (int) ($orders['processing'] ?? 0),
                'shipped' => (int) ($orders['shipped'] ?? 0),
            ],
            'earnings' => StoreEarnings::summary($store),
            'codLimit' => ['limit_cents' => CodLimit::cents(), 'blocked' => CodLimit::blocks($store)],
            'products' => [
                'total' => (int) $products->total,
                'published' => (int) $products->published,
                'drafts' => (int) $products->total - (int) $products->published,
                'sold_out' => (int) $products->sold_out,
            ],
        ]);
    }
}
