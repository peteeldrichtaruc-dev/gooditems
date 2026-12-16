<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\ProblemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\ShipSubOrderRequest;
use App\Models\SubOrder;
use App\Support\Commission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The stall's orders: one row per parcel, newest first. */
class OrderController extends Controller
{
    private const TABS = ['all', 'pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SubOrder::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::TABS)],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'all';
        $store = $request->user()->store;

        $orders = $store->subOrders()
            ->with('order:id,created_at,recipient_name,city,payment_method,payment_status')
            ->withSum('items as item_count', 'quantity')
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('number', 'like', '%'.$search.'%')
                ->orWhereHas('order', fn (Builder $query) => $query->where('recipient_name', 'like', '%'.$search.'%'))))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = $store->subOrders()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Vendor/Orders/Index', [
            'filters' => ['q' => $search, 'status' => $status],
            'counts' => collect(self::TABS)->mapWithKeys(fn (string $tab) => [
                $tab => (int) ($tab === 'all' ? $counts->sum() : ($counts[$tab] ?? 0)),
            ]),
            'orders' => [
                ...$orders->toArray(),
                'data' => $orders->getCollection()->map(fn (SubOrder $subOrder) => [
                    'number' => $subOrder->number,
                    'placed_at' => $subOrder->order->created_at->toIso8601String(),
                    'recipient_name' => $subOrder->order->recipient_name,
                    'city' => $subOrder->order->city,
                    'item_count' => (int) $subOrder->item_count,
                    'total_cents' => $subOrder->total_cents,
                    'paid_online' => $subOrder->order->paidOnline(),
                    'status' => $subOrder->status->value,
                    'status_label' => $subOrder->status->sellerLabel(),
                ])->all(),
            ],
        ]);
    }

    public function show(SubOrder $subOrder): Response
    {
        Gate::authorize('view', $subOrder);

        $subOrder->load(['order', 'items.product.primaryImage', 'items.product.store', 'problemReports']);
        $problem = $subOrder->problemReports->first();
        $storeId = $subOrder->store_id;

        return Inertia::render('Vendor/Orders/Show', [
            'order' => [
                'number' => $subOrder->number,
                'placed_at' => $subOrder->order->created_at->toIso8601String(),
                'status' => $subOrder->status->value,
                'status_label' => $subOrder->status->sellerLabel(),
                'items_cents' => $subOrder->items_cents,
                'shipping_cents' => $subOrder->shipping_cents,
                'total_cents' => $subOrder->total_cents,
                'commission_label' => Commission::percent($subOrder->commission_bps),
                'commission_cents' => $subOrder->commission_cents,
                'net_cents' => $subOrder->net_cents,
                'payment_label' => $subOrder->order->paidOnline() ? 'Paid online' : $subOrder->order->payment_method->label(),
                'paid_online' => $subOrder->order->paidOnline(),
                'courier' => $subOrder->courier,
                'tracking_number' => $subOrder->tracking_number,
                'cancel_reason' => $subOrder->cancel_reason,
                'delivery' => $subOrder->order->delivery(),
                'timeline' => $subOrder->timeline(),
                // The latest problem report, shown above everything while it needs the stall.
                'problem' => $problem ? [
                    'id' => $problem->id,
                    'reference' => $problem->reference(),
                    'reason' => $problem->reason->label(),
                    'status' => $problem->status->value,
                    'status_label' => $problem->status->label(),
                    'needs_you' => in_array($problem->status, [ProblemStatus::Open, ProblemStatus::AwaitingReturn], true),
                    'reply_due_at' => $problem->status === ProblemStatus::Open ? $problem->reply_due_at->toIso8601String() : null,
                ] : null,
                'items' => $subOrder->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->product_name,
                    'sku' => $item->sku,
                    'unit_price_cents' => $item->unit_price_cents,
                    'quantity' => $item->quantity,
                    'line_cents' => $item->line_cents,
                    'image_url' => $item->product?->primaryImage?->url(400),
                    // Link back to the seller's product while it still exists in this store.
                    'product_id' => $item->product?->store_id === $storeId ? $item->product_id : null,
                ])->all(),
            ],
            'can' => [
                'update' => Gate::allows('update', $subOrder),
                'cancel' => Gate::allows('update', $subOrder) && $subOrder->status->canCancel(),
            ],
            'couriers' => ShipSubOrderRequest::COURIERS,
        ]);
    }
}
