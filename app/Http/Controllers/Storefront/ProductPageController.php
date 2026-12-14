<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\StorefrontProductResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Basket;
use App\Support\PageMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A product's public page. Only visible products (published, from an approved
 * store) exist here; anything else is a 404, for its seller too.
 */
class ProductPageController extends Controller
{
    public const RELATED = 4;

    public function __invoke(Request $request, string $slug): Response
    {
        $product = Product::query()->visible()
            ->with(['store', 'images', 'category.parent'])
            ->where('slug', $slug)
            ->firstOrFail();

        $canEdit = $request->user()?->can('update', $product) ?? false;
        $category = $product->category;
        $aisle = $category?->parent ?? $category;

        $app = config('app.name');
        $meta = PageMeta::make(
            description: $product->description ?: "{$product->name}, sold by {$product->store->name} at {$app}.",
            canonical: route('products.show', $product->slug),
            image: $product->images->first()?->url(),
            type: 'product',
            extra: [
                'product:price:amount' => number_format($product->price_cents / 100, 2, '.', ''),
                'product:price:currency' => 'PHP',
                'product:availability' => $product->stock > 0 ? 'in stock' : 'out of stock',
            ],
        );

        return Inertia::render('Storefront/Product', [
            'meta' => $meta,
            'product' => [
                'slug' => $product->slug,
                'name' => $product->name,
                'description' => $product->description,
                'price_cents' => $product->price_cents,
                'compare_at_cents' => $product->compare_at_cents,
                'stock' => $product->stock,
                'category_icon' => $aisle?->icon?->value,
                'images' => $product->images->map(fn (ProductImage $image, int $i) => [
                    'url' => $image->url(),
                    // Sellers may skip the description; the name (and position) stands in.
                    'alt' => $image->alt ?: ($i === 0 ? $product->name : "{$product->name}, photo ".($i + 1)),
                ])->all(),
                'trail' => collect([$category?->parent, $category])->filter()
                    ->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->values()->all(),
                'store' => [
                    'slug' => $product->store->slug,
                    'name' => $product->store->name,
                    'stall' => $product->store->stall_number,
                    'town' => $product->store->town(),
                    'logo_url' => $product->store->logoUrl(),
                    'shipping_fee_cents' => $product->store->shipping_fee_cents,
                ],
            ],
            // Below the fold and not the page's main content: loaded right after the
            // page, with skeleton boards in its place (DESIGN.md › Loading & feedback).
            'related' => Inertia::defer(fn () => StorefrontProductResource::collection($this->related($product))->resolve()),
            'hasRelated' => $product->category_id !== null,
            'can' => [
                // The seller sees "This is your product" instead of the buy area.
                'edit' => $canEdit,
                // On sale to this shopper (the store has a shipping fee, not their own).
                'addToBasket' => Gate::allows('addToBasket', $product),
            ],
            // How many are already in the shopper's basket (caps the stepper).
            'inBasket' => Basket::for($request)->quantityOf($product),
            'editUrl' => $canEdit ? route('vendor.products.edit', $product) : null,
        ]);
    }

    /**
     * Other visible products from the same category, then from the rest of its
     * aisle, newest first.
     *
     * @return Collection<int, Product>
     */
    private function related(Product $product): Collection
    {
        if (! $product->category) {
            return collect();
        }

        $base = fn () => Product::query()->visible()->forBoards()
            ->whereKeyNot($product->id)
            ->latest('published_at')->latest('id');

        $related = $base()->where('category_id', $product->category_id)->limit(self::RELATED)->get();

        if ($related->count() < self::RELATED) {
            $aisle = $product->category->parent ?? $product->category;
            $aisleIds = $aisle->children()->pluck('id')->push($aisle->id);

            $related = $related->concat(
                $base()->whereIn('category_id', $aisleIds)
                    ->whereKeyNot($related->pluck('id'))
                    ->limit(self::RELATED - $related->count())
                    ->get(),
            );
        }

        return $related->values();
    }
}
