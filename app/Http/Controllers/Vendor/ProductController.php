<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The seller's products: list (search, status filter, stock), add, edit with
 * ordered photos, and delete.
 */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'published', 'draft'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'all';
        $store = $request->user()->store;

        $products = $store->products()
            ->with(['primaryImage', 'category:id,name'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('sku', 'like', '%'.$search.'%')))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = $store->products()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Vendor/Products/Index', [
            'filters' => ['q' => $search, 'status' => $status],
            'counts' => [
                'all' => (int) $counts->sum(),
                'published' => (int) ($counts['published'] ?? 0),
                'draft' => (int) ($counts['draft'] ?? 0),
            ],
            'products' => [
                ...$products->toArray(),
                'data' => $products->getCollection()->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'status' => $product->status->value,
                    'status_label' => $product->status->label(),
                    'price_cents' => $product->price_cents,
                    'stock' => $product->stock,
                    'stock_state' => $product->stockState(),
                    'image_url' => $product->primaryImage?->url(),
                    'unpublished_by_staff' => $product->unpublished_reason !== null,
                ])->all(),
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('Vendor/Products/Form', [
            'product' => null,
            'categoryOptions' => $this->categoryOptions(),
            'maxImages' => ProductRequest::MAX_IMAGES,
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = new Product;
            $product->store()->associate($request->user()->store);
            $this->fill($product, $request);
            $product->save();
            $this->syncImages($product, $request);

            return $product;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $product->isPublished()
            ? "Published {$product->name}."
            : "Saved {$product->name} as a draft."]);

        return to_route('vendor.products.edit', $product);
    }

    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);

        $product->load('images');

        return Inertia::render('Vendor/Products/Form', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'slug_locked' => $product->slugLocked(),
                'description' => $product->description ?? '',
                'category_id' => $product->category_id,
                'price' => $product->price_cents === null ? '' : Money::centavosToPesos($product->price_cents),
                'compare_at' => $product->compare_at_cents === null ? '' : Money::centavosToPesos($product->compare_at_cents),
                'stock' => $product->stock,
                'sku' => $product->sku ?? '',
                'status' => $product->status->value,
                'unpublished_reason' => $product->unpublished_reason,
                'unpublished_at' => $product->unpublished_at?->toIso8601String(),
                'images' => $product->images->map(fn (ProductImage $image) => [
                    'id' => $image->id,
                    'url' => $image->url(),
                    'alt' => $image->alt ?? '',
                ])->all(),
            ],
            'categoryOptions' => $this->categoryOptions(),
            'maxImages' => ProductRequest::MAX_IMAGES,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $wasPublished = $product->isPublished();

        DB::transaction(function () use ($request, $product) {
            $this->fill($product, $request);
            $product->save();
            $this->syncImages($product, $request);
        });

        $message = match (true) {
            ! $wasPublished && $product->isPublished() => "Published {$product->name}.",
            $wasPublished && ! $product->isPublished() => "Moved {$product->name} back to drafts. Shoppers can’t see it now.",
            default => "Saved {$product->name}.",
        };
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('vendor.products.edit', $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $paths = $product->images()->pluck('path')->all();
        $product->delete();
        Storage::disk('public')->delete($paths);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Deleted {$product->name}."]);

        return to_route('vendor.products.index');
    }

    private function fill(Product $product, ProductRequest $request): void
    {
        $product->fill([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'category_id' => $request->validated('category_id'),
            'price_cents' => $request->centavos('price'),
            'compare_at_cents' => $request->centavos('compare_at'),
            'stock' => (int) $request->validated('stock'),
            'sku' => $request->validated('sku'),
        ]);

        if (! $product->slugLocked()) {
            $product->slug = $request->validated('slug') ?: Product::uniqueSlug($request->validated('name'), $product->id);
        }

        $product->status = ProductStatus::from($request->validated('status'));
        if ($product->isPublished() && $product->published_at === null) {
            $product->published_at = now();
        }

        // Publishing again after staff unpublished it: the reason stays in the moderation log.
        if ($product->isPublished()) {
            $product->unpublished_reason = null;
            $product->unpublished_at = null;
        }
    }

    /** Keep, reorder, describe, add and remove photos to match the submitted list. */
    private function syncImages(Product $product, ProductRequest $request): void
    {
        $existing = $product->images()->get()->keyBy('id');
        $kept = [];
        $stored = [];

        try {
            foreach ($request->imageEntries() as $position => $entry) {
                $alt = isset($entry['alt']) && $entry['alt'] !== '' ? (string) $entry['alt'] : null;

                if (! empty($entry['id']) && $existing->has((int) $entry['id'])) {
                    $image = $existing[(int) $entry['id']];
                    $image->update(['position' => $position, 'alt' => $alt]);
                    $kept[] = $image->id;
                } elseif (($entry['file'] ?? null) instanceof UploadedFile) {
                    $path = $entry['file']->store("products/{$product->id}", 'public');
                    $stored[] = $path;
                    $kept[] = $product->images()->create(['path' => $path, 'alt' => $alt, 'position' => $position])->id;
                }
            }
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }

        $removed = $existing->except($kept);
        if ($removed->isNotEmpty()) {
            ProductImage::whereKey($removed->modelKeys())->delete();
            DB::afterCommit(fn () => Storage::disk('public')->delete($removed->pluck('path')->all()));
        }
    }

    /** @return list<array{value: int, label: string}> */
    private function categoryOptions(): array
    {
        $options = [];
        foreach (Category::query()->topLevel()->ordered()->with('children')->get() as $aisle) {
            $options[] = ['value' => $aisle->id, 'label' => $aisle->name];
            foreach ($aisle->children as $child) {
                $options[] = ['value' => $child->id, 'label' => "{$aisle->name} › {$child->name}"];
            }
        }

        return $options;
    }
}
