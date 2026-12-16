<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Support\PageMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Stalls page (/stores): every approved store, newest first, with a name
 * search and an aisle filter (stalls with something published in it).
 */
class StoreIndexController extends Controller
{
    public const PER_PAGE = 12;

    public function __invoke(Request $request): Response
    {
        $q = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $slug = is_string($request->query('category')) ? $request->query('category') : '';
        // An aisle includes its subcategories; an unknown slug is ignored, not an error.
        $category = $slug !== '' ? Category::query()->with('children')->where('slug', $slug)->first() : null;

        $visible = fn (Builder $query) => $query->visible();

        $stores = Store::query()
            ->where('status', StoreStatus::Approved)
            ->when($q !== '', fn (Builder $query) => $query->where('name', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->when($category, fn (Builder $query) => $query->whereHas('products', fn (Builder $products) => $products
                ->visible()
                ->whereIn('category_id', $category->children->pluck('id')->push($category->id))))
            ->withCount(['products' => $visible])
            // The stall's rating from its visible products, for the whole page at once.
            ->withSum(['products as rating_count_total' => $visible], 'rating_count')
            ->withSum(['products as rating_sum_total' => $visible], 'rating_sum')
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $canonical = route('stores.index').($stores->currentPage() > 1 ? '?page='.$stores->currentPage() : '');
        $app = config('app.name');

        return Inertia::render('Storefront/Stores', [
            'meta' => PageMeta::make(
                description: "Every stall at {$app}: independent Filipino stores, each checked by our team before it opens and shipping its own orders.",
                canonical: $canonical,
                // Searches and filters aren't pages of their own for search engines.
                index: $q === '' && $category === null,
            ),
            'filters' => ['q' => $q, 'category' => $category?->slug ?? ''],
            'category' => $category ? ['name' => $category->name, 'slug' => $category->slug] : null,
            'stores' => [
                ...$stores->toArray(),
                'data' => $stores->getCollection()->map(fn (Store $store) => [
                    'slug' => $store->slug,
                    'name' => $store->name,
                    'stall' => $store->stall_number,
                    'tagline' => $store->tagline,
                    'town' => $store->town(),
                    'logo_url' => $store->logoUrl(400),
                    'products_count' => (int) $store->products_count,
                    'rating' => ($count = (int) $store->rating_count_total) > 0
                        ? ['average' => round(((int) $store->rating_sum_total) / $count, 1), 'count' => $count]
                        : null,
                    'cod' => $store->takesCashOnDelivery(),
                ])->all(),
            ],
            'hasStalls' => $q !== '' || $category !== null
                ? Store::query()->where('status', StoreStatus::Approved)->exists()
                : $stores->total() > 0,
        ]);
    }
}
