<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\StorefrontProductResource;
use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Support\Basket;
use App\Support\PageMeta;
use App\Support\StructuredData;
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

    public const REVIEWS = 10;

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
        $trail = [
            ['name' => $app, 'url' => route('home')],
            ...collect([$category?->parent, $category])->filter()
                ->map(fn ($c) => ['name' => $c->name, 'url' => route('categories.show', $c->slug)])->values()->all(),
            ['name' => $product->name, 'url' => route('products.show', $product->slug)],
        ];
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
            schema: StructuredData::product($product, $trail),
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
                    'url' => $image->url(1600),
                    'srcset' => $image->srcset(),
                    'thumb_url' => $image->url(400),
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
                    'logo_url' => $product->store->logoUrl(400),
                    'shipping_fee_cents' => $product->store->shipping_fee_cents,
                    'cod' => $product->store->takesCashOnDelivery(),
                ],
            ],
            // Below the fold and not the page's main content: loaded right after the
            // page, with skeleton boards in its place (DESIGN.md › Loading & feedback).
            'related' => Inertia::defer(fn () => StorefrontProductResource::collection($this->related($product))->resolve()),
            'hasRelated' => $product->category_id !== null,
            // In the server HTML (search engines and the first look); the reviews
            // themselves load right after the page.
            'rating' => $product->ratingSummary() ? [
                ...$product->ratingSummary(),
                'breakdown' => $this->breakdown($product),
            ] : null,
            'reviews' => Inertia::defer(fn () => $this->reviews($product, $request)),
            'reportDays' => ProblemReport::REPORT_DAYS,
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

    /** How many visible reviews gave 5, 4, 3, 2 and 1 stars. */
    private function breakdown(Product $product): array
    {
        $counts = $product->reviews()->visible()->toBase()
            ->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');

        return collect([5, 4, 3, 2, 1])->map(fn (int $stars) => ['stars' => $stars, 'count' => (int) ($counts[$stars] ?? 0)])->all();
    }

    /** The newest visible reviews; "Show more" asks for 10 more at a time. */
    private function reviews(Product $product, Request $request): array
    {
        $shown = min(max((int) $request->query('reviews', self::REVIEWS), self::REVIEWS), 200);

        return $product->reviews()->visible()
            ->with('user', 'orderItem.subOrder.order')
            ->latest()->latest('id')
            ->limit($shown)
            ->get()
            ->map(fn (Review $r) => [
                'id' => $r->id,
                'rating' => $r->rating,
                'body' => $r->body,
                'author' => $r->user?->publicName() ?? 'A former shopper',
                'created_at' => $r->created_at->timezone('Asia/Manila')->format('j M Y'),
                'bought_at' => $r->orderItem->subOrder->order->created_at->timezone('Asia/Manila')->format('M Y'),
                'reply' => $r->reply,
                'replied_at' => $r->replied_at?->timezone('Asia/Manila')->format('j M Y'),
            ])->all();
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
