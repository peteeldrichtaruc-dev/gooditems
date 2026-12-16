<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every order on the platform, for moderators and admins. Read-only: staff
 * look, the stalls move the parcels along.
 */
class OrderController extends Controller
{
    private const TABS = ['all', 'pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Order::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::TABS)],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'all';
        $like = '%'.$search.'%';

        $orders = Order::query()
            ->with(['user:id,name', 'subOrders:id,order_id,store_id,number,status', 'subOrders.store:id,name'])
            ->when($status !== 'all', fn (Builder $query) => $query->whereHas('subOrders', fn (Builder $query) => $query->where('status', $status)))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('number', 'like', $like)
                ->orWhere('recipient_name', 'like', $like)
                ->orWhereHas('user', fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orWhereHas('subOrders', fn (Builder $query) => $query->where('number', 'like', $like)
                    ->orWhereHas('store', fn (Builder $query) => $query->where('name', 'like', $like)))))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        // Orders with at least one parcel at each step (an order can count under several).
        $counts = SubOrder::query()->toBase()
            ->selectRaw('status, count(distinct order_id) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Admin/Orders/Index', [
            'filters' => ['q' => $search, 'status' => $status],
            'counts' => collect(self::TABS)->mapWithKeys(fn (string $tab) => [
                $tab => (int) ($tab === 'all' ? Order::count() : ($counts[$tab] ?? 0)),
            ]),
            'orders' => [
                ...$orders->toArray(),
                'data' => $orders->getCollection()->map(fn (Order $order) => [
                    'number' => $order->number,
                    'placed_at' => $order->created_at->toIso8601String(),
                    'shopper' => $order->user?->name,
                    'recipient_name' => $order->recipient_name,
                    'city' => $order->city,
                    'total_cents' => $order->total_cents,
                    'parcels' => $order->subOrders->map(fn (SubOrder $subOrder) => [
                        'number' => $subOrder->number,
                        'store' => $subOrder->store->name,
                        'status' => $subOrder->status->value,
                        'status_label' => $subOrder->status->label(),
                    ])->all(),
                ])->all(),
            ],
        ]);
    }

    public function show(Order $order): Response
    {
        Gate::authorize('viewAny', Order::class);

        $order->load(['payment', 'user:id,name,email', 'subOrders.store', 'subOrders.items.product.primaryImage']);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'number' => $order->number,
                'placed_at' => $order->created_at->toIso8601String(),
                'payment_label' => $order->paymentLabel(),
                'paid_online' => $order->paidOnline(),
                'items_cents' => $order->items_cents,
                'shipping_cents' => $order->shipping_cents,
                'total_cents' => $order->total_cents,
                'shopper' => $order->user ? ['name' => $order->user->name, 'email' => $order->user->email] : null,
                'delivery' => $order->delivery(),
                'parcels' => $order->subOrders->map(fn (SubOrder $subOrder) => [
                    'number' => $subOrder->number,
                    'status' => $subOrder->status->value,
                    'status_label' => $subOrder->status->label(),
                    'store' => [
                        'id' => $subOrder->store->id,
                        'name' => $subOrder->store->name,
                        'stall' => $subOrder->store->stall_number,
                    ],
                    'items_cents' => $subOrder->items_cents,
                    'shipping_cents' => $subOrder->shipping_cents,
                    'total_cents' => $subOrder->total_cents,
                    'courier' => $subOrder->courier,
                    'tracking_number' => $subOrder->tracking_number,
                    'cancel_reason' => $subOrder->cancel_reason,
                    'timeline' => $subOrder->setRelation('order', $order)->timeline(),
                    'items' => $subOrder->items->map(fn (OrderItem $item) => [
                        'id' => $item->id,
                        'name' => $item->product_name,
                        'sku' => $item->sku,
                        'unit_price_cents' => $item->unit_price_cents,
                        'quantity' => $item->quantity,
                        'line_cents' => $item->line_cents,
                        'image_url' => $item->product?->primaryImage?->url(400),
                    ])->all(),
                ])->all(),
            ],
        ]);
    }
}
