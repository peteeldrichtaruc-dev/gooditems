<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Basket\SummarizeBasket;
use App\Actions\Checkout\PlaceOrder;
use App\Actions\Payments\StartOnlinePayment;
use App\Enums\PaymentMethod;
use App\Exceptions\CheckoutChanged;
use App\Exceptions\PayMongoUnavailable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use App\Support\Basket;
use App\Support\PageMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController extends Controller
{
    public function show(Request $request, SummarizeBasket $summarize): Response|RedirectResponse
    {
        $basket = Basket::for($request);
        $summary = $summarize($basket);

        if ($summary['groups'] === []) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Your basket is empty. Add something to check out.']);

            return redirect()->route('basket');
        }

        $lines = $basket->lines();
        $products = Product::query()->whereKey(array_keys($lines))->with('store')->get()->keyBy('id');

        return Inertia::render('Storefront/Checkout', [
            'meta' => PageMeta::make(
                description: 'Check your order and place it, paid by Cash on Delivery or online.',
                canonical: route('checkout.show'),
                index: false,
            ),
            ...$summary,
            'addresses' => $request->user()->addresses()->get()->map->toCard()->values(),
            'fingerprint' => PlaceOrder::fingerprint($lines, $products),
            'onlinePayments' => (bool) config('services.paymongo.secret_key'),
            'paymentWindow' => (int) config('services.paymongo.payment_window'),
        ]);
    }

    public function store(PlaceOrderRequest $request, PlaceOrder $placeOrder, StartOnlinePayment $startPayment): HttpResponse
    {
        $address = Address::findOrFail($request->validated('address_id'));
        Gate::authorize('use', $address);
        $method = PaymentMethod::from($request->validated('payment_method'));

        if ($method === PaymentMethod::Online && ! config('services.paymongo.secret_key')) {
            return redirect()->route('checkout.show')->withErrors(['payment_method' => 'Online payment isn’t available right now. Choose Cash on Delivery.']);
        }

        try {
            $order = $placeOrder($request->user(), Basket::for($request), $address, $request->validated('fingerprint'), $method);
        } catch (CheckoutChanged $e) {
            return redirect()->route('checkout.show')->withErrors(['basket' => $e->getMessage()]);
        }

        if ($method === PaymentMethod::Online) {
            // The order and its stock are held; the stalls and emails wait for the payment.
            try {
                return Inertia::location($startPayment($order));
            } catch (PayMongoUnavailable) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'We saved your order but couldn’t open the payment page. Try “Pay now” again.']);

                return redirect()->route('account.orders.show', $order);
            }
        }

        $this->announce($order);

        return redirect()->route('account.orders.show', $order)->with('order_placed', true);
    }

    /** The shopper's confirmation and each stall's new-order email. */
    private function announce(Order $order): void
    {
        $order->user->notify(new OrderPlaced($order));
        $order->load('subOrders.store.user');
        foreach ($order->subOrders as $subOrder) {
            $subOrder->store->user->notify(new NewOrderReceived($subOrder));
        }
    }
}
