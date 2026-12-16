<?php

namespace App\Http\Controllers\Account;

use App\Actions\Payments\ConfirmReturnedPayment;
use App\Actions\Payments\StartOnlinePayment;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Exceptions\PayMongoUnavailable;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProblemReport;
use App\Models\Review;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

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
                    'status_label' => $order->awaitingPayment() ? 'Waiting for payment' : $s->status->label(),
                ])->values(),
            ]);

        return Inertia::render('Account/Orders/Index', ['orders' => $orders]);
    }

    public function show(Request $request, Order $order, ConfirmReturnedPayment $confirm): Response
    {
        Gate::authorize('view', $order);

        // Back from PayMongo and still unpaid: ask PayMongo once, on the full
        // visit only (the page's follow-up checks are partial reloads).
        if ($request->query('payment') === 'done' && ! $request->header('X-Inertia-Partial-Data')) {
            if ($confirm($order)) {
                $order->refresh();
            }
        }

        $order->load('payment', 'subOrders.store', 'subOrders.items.product.primaryImage', 'subOrders.items.product.store', 'subOrders.items.product.category.parent', 'subOrders.items.review', 'subOrders.problemReports');

        return Inertia::render('Account/Orders/Show', [
            'justPlaced' => (bool) $request->session()->get('order_placed'),
            // Back from PayMongo: done (waiting for the webhook) or cancelled.
            'returnedFrom' => in_array($request->query('payment'), ['done', 'cancelled'], true) ? $request->query('payment') : null,
            'order' => [
                'number' => $order->number,
                'placed_at' => $order->placedAt(),
                'payment' => $order->paymentLabel(),
                'payment_method' => $order->payment_method->value,
                'payment_status' => $order->payment_status->value,
                'awaiting_payment' => $order->awaitingPayment(),
                'payment_expires_at' => $order->awaitingPayment() ? $order->payment_expires_at?->toIso8601String() : null,
                'can_pay' => $request->user()->can('pay', $order),
                'refunded_cents' => $order->payment?->refunded_cents ?? 0,
                // Paid after the hold ended: refunded in full.
                'late_refund' => $order->payment_status === PaymentStatus::Failed
                    && in_array($order->payment?->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true),
                'items_cents' => $order->items_cents,
                'shipping_cents' => $order->shipping_cents,
                'total_cents' => $order->total_cents,
                'delivery' => $order->delivery(),
                'email' => $request->user()->email,
                'sub_orders' => $order->subOrders->map(fn (SubOrder $s) => [
                    'number' => $s->number,
                    'status' => $s->status->value,
                    'status_label' => $order->awaitingPayment() ? 'Waiting for payment' : $s->status->label(),
                    'store' => ['name' => $s->store->name, 'slug' => $s->store->slug, 'stall' => $s->store->stall_number],
                    'items_cents' => $s->items_cents,
                    'shipping_cents' => $s->shipping_cents,
                    'total_cents' => $s->total_cents,
                    'courier' => $s->courier,
                    'tracking_number' => $s->tracking_number,
                    'cancel_reason' => $s->cancel_reason,
                    // Cancelled after being paid online: its share is refunded.
                    'refunded' => $order->paidOnline() && $s->status === SubOrderStatus::Cancelled,
                    'timeline' => $s->setRelation('order', $order)->timeline(),
                    'can_report' => $request->user()->can('create', [ProblemReport::class, $s]),
                    'report_until' => ProblemReport::reportDeadline($s)?->timezone('Asia/Manila')->format('F j'),
                    'problem' => ($p = $s->problemReports->first()) ? [
                        'id' => $p->id,
                        'status' => $p->status->value,
                        'status_label' => $p->status->label(),
                        'reason' => $p->reason->label(),
                    ] : null,
                    'items' => $s->items->map(fn (OrderItem $i) => [
                        'id' => $i->id,
                        'review' => $i->review ? ['rating' => $i->review->rating] : null,
                        'can_review' => $request->user()->can('create', [Review::class, $i->setRelation('subOrder', $s->setRelation('order', $order))]),
                        'name' => $i->product_name,
                        // Link only while the product is still for sale.
                        'slug' => $i->product?->isVisible() ? $i->product->slug : null,
                        'image_url' => $i->product?->primaryImage?->url(400),
                        'category_icon' => ($i->product?->category?->icon ?? $i->product?->category?->parent?->icon)?->value,
                        'unit_price_cents' => $i->unit_price_cents,
                        'quantity' => $i->quantity,
                        'line_cents' => $i->line_cents,
                    ])->values(),
                ])->values(),
            ],
        ]);
    }

    /** Back to PayMongo for an online order that's still waiting. */
    public function pay(Order $order, StartOnlinePayment $startPayment): SymfonyResponse
    {
        Gate::authorize('pay', $order);

        try {
            return Inertia::location($startPayment($order));
        } catch (PayMongoUnavailable) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'We couldn’t open the payment page. Try again in a moment.']);

            return back();
        }
    }
}
