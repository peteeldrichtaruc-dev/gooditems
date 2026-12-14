<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Basket\SummarizeBasket;
use App\Actions\Checkout\PlaceOrder;
use App\Exceptions\CheckoutChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Models\Address;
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
                description: 'Check your order and place it with Cash on Delivery.',
                canonical: route('checkout.show'),
                index: false,
            ),
            ...$summary,
            'addresses' => $request->user()->addresses()->get()->map->toCard()->values(),
            'fingerprint' => PlaceOrder::fingerprint($lines, $products),
        ]);
    }

    public function store(PlaceOrderRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $address = Address::findOrFail($request->validated('address_id'));
        Gate::authorize('use', $address);

        try {
            $order = $placeOrder($request->user(), Basket::for($request), $address, $request->validated('fingerprint'));
        } catch (CheckoutChanged $e) {
            return redirect()->route('checkout.show')->withErrors(['basket' => $e->getMessage()]);
        }

        $request->user()->notify(new OrderPlaced($order));
        $order->load('subOrders.store.user');
        foreach ($order->subOrders as $subOrder) {
            $subOrder->store->user->notify(new NewOrderReceived($subOrder));
        }

        return redirect()->route('account.orders.show', $order)->with('order_placed', true);
    }
}
