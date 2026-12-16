<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\StorefrontProductResource;
use App\Http\Resources\StorefrontStoreResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Support\PageMeta;
use App\Support\StructuredData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Storefront home: aisles with something on them, the newest products,
     * stores with products, and a worked one-basket example. Each section is
     * empty (and shows its empty state) until sellers have published products.
     */
    public function __invoke(): Response
    {
        $products = Product::query()->visible()->forBoards()
            ->latest('published_at')->latest('id')
            ->limit(8)
            ->get();

        $stores = Store::query()
            ->where('status', StoreStatus::Approved)
            ->whereHas('products', fn (Builder $query) => $query->visible())
            ->withMax(['products' => fn ($query) => $query->visible()], 'published_at')
            ->orderByDesc('products_max_published_at')
            ->limit(4)
            ->get();

        $app = config('app.name');

        return Inertia::render('Storefront/Home', [
            'meta' => PageMeta::make(
                description: "{$app} is a market of independent Filipino stores, each checked before it opens. Fill one basket from many stores and pay once, including cash on delivery.",
                canonical: route('home'),
                schema: StructuredData::home(),
            ),
            'featuredCategories' => $this->featuredCategories(),
            'featuredProducts' => StorefrontProductResource::collection($products)->resolve(),
            'featuredStores' => StorefrontStoreResource::collection($stores)->resolve(),
            'exampleBasket' => $this->exampleBasket($products),
        ]);
    }

    /**
     * Top-level categories (in the admins' order) with at least one visible
     * product in them or in one of their subcategories.
     *
     * @return list<array<string, mixed>>
     */
    private function featuredCategories(): array
    {
        $hasProducts = fn (Builder $query) => $query->visible();

        return Category::query()->topLevel()->ordered()
            ->where(fn (Builder $query) => $query
                ->whereHas('products', $hasProducts)
                ->orWhereHas('children.products', $hasProducts))
            ->get()
            ->map(fn (Category $category) => [
                'slug' => $category->slug,
                'name' => $category->name,
                'blurb' => $category->blurb,
                'icon' => $category->icon?->value,
            ])->all();
    }

    /**
     * A worked one-checkout example: the first in-stock product of the first two
     * stores (with a shipping fee) among the newest products. Null when fewer than
     * two stores qualify.
     *
     * @param  Collection<int, Product>  $products
     * @return array{groups: list<array<string, mixed>>}|null
     */
    private function exampleBasket(Collection $products): ?array
    {
        $fees = Store::query()->whereIn('id', $products->pluck('store_id'))->pluck('shipping_fee_cents', 'id');

        $groups = $products
            ->filter(fn (Product $product) => $product->stock > 0 && $fees->get($product->store_id) !== null)
            ->unique('store_id')
            ->take(2)
            ->map(fn (Product $product) => [
                'store' => ['slug' => $product->store->slug, 'name' => $product->store->name, 'stall' => $product->store->stall_number],
                'items' => [['name' => $product->name, 'qty' => 1, 'price_cents' => $product->price_cents]],
                'shipping_cents' => $fees[$product->store_id],
            ])
            ->values();

        return $groups->count() === 2 ? ['groups' => $groups->all()] : null;
    }
}
