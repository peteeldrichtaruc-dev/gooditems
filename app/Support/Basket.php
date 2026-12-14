<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

/**
 * The current shopper's basket, as product id => quantity. Signed-in shoppers'
 * baskets are in the database (carts, cart_items); guests' are in the session.
 * Controllers use this and don't care which. It holds quantities only: prices,
 * stock and availability are always read fresh from the products.
 */
class Basket
{
    public const SESSION_KEY = 'basket';

    public function __construct(
        private readonly ?User $user,
        private readonly Session $session,
    ) {}

    public static function for(Request $request): self
    {
        return new self($request->user(), $request->session());
    }

    /** @return array<int, int> product id => quantity, in the order they were added */
    public function lines(): array
    {
        if ($this->user) {
            $cart = $this->cart(create: false);

            return $cart
                ? $cart->items()->orderBy('id')->pluck('quantity', 'product_id')->map(fn ($q) => (int) $q)->all()
                : [];
        }

        return array_map('intval', (array) $this->session->get(self::SESSION_KEY, []));
    }

    public function quantityOf(Product $product): int
    {
        return $this->lines()[$product->id] ?? 0;
    }

    /** Total items: 2 mugs and 1 bag count as 3. */
    public function count(): int
    {
        return array_sum($this->lines());
    }

    /** Set a product's quantity; 0 or less removes it. */
    public function set(Product $product, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($product);

            return;
        }

        if ($this->user) {
            $this->cart()->items()->updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $quantity],
            );

            return;
        }

        $lines = $this->lines();
        $lines[$product->id] = $quantity;
        $this->session->put(self::SESSION_KEY, $lines);
    }

    public function remove(Product $product): void
    {
        $this->forget($product->id);
    }

    /** Remove a line by product id (also for products that no longer exist). */
    public function forget(int $productId): void
    {
        if ($this->user) {
            $this->cart(create: false)?->items()->where('product_id', $productId)->delete();

            return;
        }

        $lines = $this->lines();
        unset($lines[$productId]);
        $this->session->put(self::SESSION_KEY, $lines);
    }

    private function cart(bool $create = true): ?Cart
    {
        return $create
            ? Cart::query()->firstOrCreate(['user_id' => $this->user->id])
            : Cart::query()->where('user_id', $this->user->id)->first();
    }
}
