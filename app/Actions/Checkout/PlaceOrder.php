<?php

namespace App\Actions\Checkout;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Exceptions\CheckoutChanged;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Basket;
use App\Support\CodLimit;
use App\Support\Commission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Turns the shopper's basket into one Order with a SubOrder per store and
 * OrderItem copies, paid by Cash on Delivery or online. One transaction: the products are
 * locked, every line is checked again (still for sale, not the buyer's own,
 * enough stock), and the prices and shipping must match what the shopper
 * reviewed (the fingerprint). Anything different stops the order with a
 * CheckoutChanged message; nothing is saved and no stock moves.
 */
class PlaceOrder
{
    public function __invoke(User $user, Basket $basket, Address $address, string $fingerprint, PaymentMethod $method = PaymentMethod::CashOnDelivery): Order
    {
        return DB::transaction(function () use ($user, $basket, $address, $fingerprint, $method) {
            $lines = $basket->lines();

            if ($lines === []) {
                throw new CheckoutChanged('Your basket is empty, so there’s nothing to order.');
            }

            $products = Product::query()
                ->whereKey(array_keys($lines))
                ->with('store')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($lines as $productId => $quantity) {
                $product = $products->get($productId)
                    ?? throw new CheckoutChanged('An item in your basket was removed by its stall. Check your order again.');

                if (Gate::forUser($user)->denies('addToBasket', $product)) {
                    throw new CheckoutChanged("{$product->name} can’t be bought any more. Remove it from your basket to place your order.");
                }

                if ($product->stock < $quantity) {
                    throw new CheckoutChanged($product->stock <= 0
                        ? "{$product->name} just sold out. Remove it from your basket to place your order."
                        : "Only {$product->stock} {$product->name} left now. Check your order again.");
                }
            }

            if ($method === PaymentMethod::CashOnDelivery) {
                $blocked = $products->pluck('store')->unique('id')->filter(fn ($store) => CodLimit::blocks($store));
                if ($blocked->isNotEmpty()) {
                    throw new CheckoutChanged('Cash on Delivery isn’t available for '.$blocked->pluck('name')->join(', ', ' and ').'’s items right now. Pay online, or remove them from your basket to pay the rest by Cash on Delivery.');
                }
            }

            if (! hash_equals(self::fingerprint($lines, $products), $fingerprint)) {
                throw new CheckoutChanged('A price or shipping fee changed since you looked. Check the new totals, then place your order.');
            }

            return $this->create($user, $address, $lines, $products, $basket, $method);
        });
    }

    /**
     * What the shopper agreed to: each line's product, quantity and price, and
     * each store's shipping fee. Shown with the review, checked when placing.
     *
     * @param  array<int, int>  $lines
     * @param  Collection<int, Product>  $products  keyed by id, with store
     */
    public static function fingerprint(array $lines, Collection $products): string
    {
        $parts = [];
        foreach ($lines as $productId => $quantity) {
            $product = $products->get($productId);
            $parts[] = [$productId, $quantity, $product?->price_cents, $product?->store_id, $product?->store?->shipping_fee_cents];
        }
        sort($parts);

        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<int, int>  $lines
     * @param  Collection<int, Product>  $products
     */
    private function create(User $user, Address $address, array $lines, Collection $products, Basket $basket, PaymentMethod $method): Order
    {
        // Group by store, in basket order.
        $byStore = [];
        foreach ($lines as $productId => $quantity) {
            $product = $products->get($productId);
            $byStore[$product->store_id][] = [$product, $quantity];
        }

        $items = 0;
        $shipping = 0;
        foreach ($byStore as $storeLines) {
            $items += array_sum(array_map(fn (array $l) => $l[0]->price_cents * $l[1], $storeLines));
            $shipping += (int) $storeLines[0][0]->store->shipping_fee_cents;
        }

        $order = new Order([
            'number' => Order::newNumber(),
            'payment_method' => $method,
            'payment_status' => PaymentStatus::Unpaid,
            // Online orders hold their stock only this long while unpaid.
            'payment_expires_at' => $method === PaymentMethod::Online
                ? now()->addMinutes(config('services.paymongo.payment_window'))
                : null,
            'items_cents' => $items,
            'shipping_cents' => $shipping,
            'total_cents' => $items + $shipping,
            ...$address->only(['recipient_name', 'phone', 'street', 'barangay', 'city', 'province', 'region', 'postal_code']),
        ]);
        $order->user()->associate($user);
        $order->save();

        $i = 0;
        foreach ($byStore as $storeId => $storeLines) {
            $storeItems = array_sum(array_map(fn (array $l) => $l[0]->price_cents * $l[1], $storeLines));
            $storeShipping = (int) $storeLines[0][0]->store->shipping_fee_cents;
            // Gooditems' cut, fixed now: later rate changes don't touch this parcel.
            $rate = Commission::bpsFor($storeLines[0][0]->store);
            $commission = Commission::of($storeItems, $rate);

            $subOrder = $order->subOrders()->create([
                'number' => $order->number.'-'.++$i,
                'store_id' => $storeId,
                'status' => SubOrderStatus::Pending,
                'items_cents' => $storeItems,
                'shipping_cents' => $storeShipping,
                'total_cents' => $storeItems + $storeShipping,
                'commission_bps' => $rate,
                'commission_cents' => $commission,
                'net_cents' => $storeItems + $storeShipping - $commission,
            ]);

            foreach ($storeLines as [$product, $quantity]) {
                $subOrder->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_price_cents' => $product->price_cents,
                    'quantity' => $quantity,
                    'line_cents' => $product->price_cents * $quantity,
                ]);
                $product->decrement('stock', $quantity);
            }
        }

        foreach (array_keys($lines) as $productId) {
            $basket->forget($productId);
        }

        return $order;
    }
}
