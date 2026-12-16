<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\UnpublishProduct;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnpublishProductRequest;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff review what's on the storefront: published products across stores,
 * searchable and filterable by store, each with an "unpublish with a reason".
 */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('moderate', Product::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'store' => ['nullable', 'integer'],
        ]);
        $search = trim($filters['q'] ?? '');
        $storeId = $filters['store'] ?? null;

        $products = Product::query()
            ->where('status', ProductStatus::Published)
            ->with(['store:id,name,slug,status', 'primaryImage', 'category:id,name'])
            ->when($storeId, fn ($query) => $query->where('store_id', $storeId))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('sku', 'like', '%'.$search.'%')))
            ->latest('published_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Admin/Products/Index', [
            'filters' => ['q' => $search, 'store' => $storeId],
            'storeOptions' => Store::query()->whereHas('products', fn ($query) => $query->where('status', ProductStatus::Published))
                ->orderBy('name')->get(['id', 'name'])
                ->map(fn (Store $store) => ['value' => $store->id, 'label' => $store->name])->all(),
            'products' => [
                ...$products->toArray(),
                'data' => $products->getCollection()->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'category' => $product->category?->name,
                    'price_cents' => $product->price_cents,
                    'stock' => $product->stock,
                    'image_url' => $product->primaryImage?->url(400),
                    'store' => ['id' => $product->store->id, 'name' => $product->store->name, 'slug' => $product->store->slug],
                    'published_at' => $product->published_at?->toIso8601String(),
                ])->all(),
            ],
        ]);
    }

    public function unpublish(UnpublishProductRequest $request, Product $product, UnpublishProduct $unpublish): RedirectResponse
    {
        $unpublish($product, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Unpublished {$product->name}. We emailed the seller."]);

        return back();
    }
}
