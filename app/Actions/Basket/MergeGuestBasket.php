<?php

namespace App\Actions\Basket;

use App\Models\Product;
use App\Models\User;
use App\Support\Basket;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

/**
 * On sign-in (and sign-up), move the guest basket from the session into the
 * user's basket. Quantities add up, capped at the stock left. Products from
 * the user's own store are dropped (sellers can't buy from themselves), and
 * the count of dropped items is returned so the shopper can be told.
 */
class MergeGuestBasket
{
    /** @return int how many items from the user's own store were taken out */
    public function __invoke(User $user, Session $session): int
    {
        $guestLines = array_map('intval', (array) $session->get(Basket::SESSION_KEY, []));
        $session->forget(Basket::SESSION_KEY);

        if ($guestLines === []) {
            return 0;
        }

        $basket = new Basket($user, $session);
        $products = Product::query()->whereKey(array_keys($guestLines))->with('store')->get()->keyBy('id');
        $ownItems = 0;

        DB::transaction(function () use ($guestLines, $products, $basket, $user, &$ownItems) {
            foreach ($guestLines as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product || $quantity <= 0) {
                    continue;
                }

                if ($product->store->user_id === $user->id) {
                    $ownItems += $quantity;

                    continue;
                }

                $merged = $basket->quantityOf($product) + $quantity;
                // Cap at what's left; a sold-out line keeps its quantity and shows as sold out.
                $basket->set($product, $product->stock > 0 ? min($merged, $product->stock) : $merged);
            }
        });

        return $ownItems;
    }
}
