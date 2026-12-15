<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = $request->user()->orders()
            ->with('subOrders.store', 'subOrders.items')
            ->paginate(10)
            ->through(fn (Order $order) => [
                'number' => $order->number,
                'placed_at' => $order->placedAt(),
                'total_cents' => $order->total_cents,
                'item_count' => (int) $order->subOrders->sum(fn (SubOrder $s) => $s->items->sum('quantity')),
                'stalls' => $order->subOrders->map(fn (SubOrder $s) => [
                    'name' => $s->store->name,
                    'status' => $s->status->value,
                    'status_label' => $s->status->label(),
                ])->values(),
            ]);

        return Inertia::render('Account/Orders/Index', ['orders' => $orders]);
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load('subOrders.store', 'subOrders.items.product.primaryImage', 'subOrders.items.product.store', 'subOrders.items.product.category.parent');

        return Inertia::render('Account/Orders/Show', [
            'justPlaced' => (bool) $request->session()->get('order_placed'),
            'order' => [
                'number' => $order->number,
                'placed_at' => $order->placedAt(),
                'payment' => $order->payment_method->label(),
                'items_cents' => $order->items_cents,
                'shipping_cents' => $order->shipping_cents,
                'total_cents' => $order->total_cents,
                'delivery' => $order->delivery(),
                'email' => $request->user()->email,
                'sub_orders' => $order->subOrders->map(fn (SubOrder $s) => [
                    'number' => $s->number,
                    'status' => $s->status->value,
                    'status_label' => $s->status->label(),
                    'store' => ['name' => $s->store->name, 'slug' => $s->store->slug, 'stall' => $s->store->stall_number],
                    'items_cents' => $s->items_cents,
                    'shipping_cents' => $s->shipping_cents,
                    'total_cents' => $s->total_cents,
                    'courier' => $s->courier,
                    'tracking_number' => $s->tracking_number,
                    'cancel_reason' => $s->cancel_reason,
                    'timeline' => $s->setRelation('order', $order)->timeline(),
                    'items' => $s->items->map(fn (OrderItem $i) => [
                        'id' => $i->id,
                        'name' => $i->product_name,
                        // Link only while the product is still for sale.
                        'slug' => $i->product?->isVisible() ? $i->product->slug : null,
                        'image_url' => $i->product?->primaryImage?->url(),
                        'category_icon' => ($i->product?->category?->icon ?? $i->product?->category?->parent?->icon)?->value,
                        'unit_price_cents' => $i->unit_price_cents,
                        'quantity' => $i->quantity,
                        'line_cents' => $i->line_cents,
                    ])->values(),
                ])->values(),
            ],
        ]);
    }
}
