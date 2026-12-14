<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\BasketItemRequest;
use App\Models\Product;
use App\Support\Basket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Add, change and remove basket lines, for guests (session) and signed-in
 * shoppers (database). Stock, visibility and ownership are always checked on
 * the server against the product as it is now; no price is ever stored.
 */
class BasketItemController extends Controller
{
    public function store(BasketItemRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('addToBasket', $product);

        $basket = Basket::for($request);
        $had = $basket->quantityOf($product);
        $wanted = $had + $request->quantity();

        if ($product->stock <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Sold out. This stall has none left.']);
        }

        if ($had >= $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => "You already have all {$product->stock} in your basket.",
            ]);
        }

        $basket->set($product, min($wanted, $product->stock));

        if ($wanted > $product->stock) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => "Only {$product->stock} left, so your basket has {$product->stock}.",
            ]);
        }

        return back();
    }

    public function update(BasketItemRequest $request, Product $product): RedirectResponse
    {
        $basket = Basket::for($request);

        if ($basket->quantityOf($product) === 0) {
            abort(404);
        }

        // Unavailable now (unpublished, store closed, own product): it can only be removed.
        if (Gate::denies('addToBasket', $product)) {
            throw ValidationException::withMessages([
                'quantity' => 'This item isn’t available any more. Remove it from your basket.',
            ]);
        }

        if ($product->stock <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Sold out. Remove it from your basket.']);
        }

        $quantity = min($request->quantity(), $product->stock);
        $basket->set($product, $quantity);

        if ($request->quantity() > $product->stock) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => "Only {$product->stock} left, so your basket has {$product->stock}.",
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Basket::for($request)->remove($product);

        return back();
    }
}
