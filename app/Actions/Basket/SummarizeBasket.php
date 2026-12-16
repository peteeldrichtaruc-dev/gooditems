<?php

namespace App\Actions\Basket;

use App\Models\Product;
use App\Support\Basket;
use App\Support\CodLimit;
use Illuminate\Support\Facades\Gate;

/**
 * The basket as the shopper sees it, priced now from the products (nothing is
 * stored with a price): lines grouped by store in the order they were added,
 * a subtotal and flat shipping fee per store, and the grand total.
 *
 * It also tidies the basket: lines for products that no longer exist are
 * dropped, and a quantity above the stock left is lowered to it (with a
 * notice). Lines that can't be bought now (sold out, unpublished, store
 * closed, own store) stay, marked, and are left out of every total.
 * Checkout (chunk 5) reuses this to price the order again on the server.
 */
class SummarizeBasket
{
    /**
     * @return array{
     *     groups: list<array<string, mixed>>,
     *     notices: list<string>,
     *     totals: array{items_cents: int, shipping_cents: int, total_cents: int, count: int},
     *     cod_blocked: list<string>,
     *     problems: int,
     * }
     */
    public function __invoke(Basket $basket): array
    {
        $lines = $basket->lines();
        $products = Product::query()
            ->whereKey(array_keys($lines))
            ->with(['store', 'primaryImage', 'category.parent'])
            ->get()
            ->keyBy('id');

        $groups = [];
        $notices = [];

        foreach ($lines as $productId => $quantity) {
            $product = $products->get($productId);

            if (! $product) {
                $basket->forget($productId);

                continue;
            }

            $problem = $this->problem($product);

            if (! $problem && $quantity > $product->stock) {
                $basket->set($product, $product->stock);
                $notices[] = "Only {$product->stock} {$product->name} left, so we lowered your basket to {$product->stock}.";
                $quantity = $product->stock;
            }

            $store = $product->store;
            $groups[$store->id] ??= [
                'store' => [
                    'slug' => $store->slug,
                    'name' => $store->name,
                    'stall' => $store->stall_number,
                    'town' => $store->town(),
                ],
                'items' => [],
                'subtotal_cents' => 0,
                'shipping_cents' => 0,
                // Cash on Delivery is off while the store owes over the limit.
                'cod' => ! CodLimit::blocks($store),
            ];

            $groups[$store->id]['items'][] = [
                'slug' => $product->slug,
                'name' => $product->name,
                'image_url' => $product->primaryImage?->url(400),
                'category_icon' => ($product->category?->icon ?? $product->category?->parent?->icon)?->value,
                'price_cents' => $product->price_cents,
                'quantity' => $quantity,
                'stock' => $product->stock,
                'line_cents' => $problem ? 0 : $product->price_cents * $quantity,
                'problem' => $problem,
            ];

            if (! $problem) {
                $groups[$store->id]['subtotal_cents'] += $product->price_cents * $quantity;
                // Flat fee per store per order, once it has something to ship.
                $groups[$store->id]['shipping_cents'] = (int) $store->shipping_fee_cents;
            }
        }

        $groups = array_values($groups);
        $items = array_sum(array_column($groups, 'subtotal_cents'));
        $shipping = array_sum(array_column($groups, 'shipping_cents'));

        return [
            'groups' => $groups,
            'notices' => $notices,
            'totals' => [
                'items_cents' => $items,
                'shipping_cents' => $shipping,
                'total_cents' => $items + $shipping,
                'count' => array_sum(array_map(
                    fn (array $g) => array_sum(array_map(fn (array $i) => $i['problem'] ? 0 : $i['quantity'], $g['items'])),
                    $groups,
                )),
            ],
            // Stalls with something to buy whose items can't be paid by Cash on Delivery now.
            'cod_blocked' => array_values(array_map(
                fn (array $g) => $g['store']['name'],
                array_filter($groups, fn (array $g) => ! $g['cod'] && $g['subtotal_cents'] > 0),
            )),
            'problems' => count(array_filter(
                array_merge(...array_map(fn (array $g) => $g['items'], $groups) ?: [[]]),
                fn (array $i) => $i['problem'] !== null,
            )),
        ];
    }

    /** Why a line can't be bought right now, in the shopper's words; null if it can. */
    private function problem(Product $product): ?string
    {
        if (Gate::denies('addToBasket', $product)) {
            return 'No longer available';
        }

        return $product->stock <= 0 ? 'Sold out' : null;
    }
}
