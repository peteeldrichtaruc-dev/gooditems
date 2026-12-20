<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\StorefrontProductResource;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Support\Money;
use App\Support\PageMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Browsing the market: every product (/products, which is also search with
 * ?q=) and one aisle or subcategory (/categories/{slug}). Same page, same
 * filters: price range, in stock only, and sort. Filters live in the URL and
 * anything malformed is ignored rather than turned into an error.
 */
class BrowseController extends Controller
{
    public const PER_PAGE = 24;

    public const SORTS = ['newest', 'popular', 'price_asc', 'price_desc'];

    /** "Popular" counts what was ordered over this many days. */
    public const POPULAR_DAYS = 90;

    public function index(Request $request): Response
    {
        return $this->render($request, null);
    }

    public function category(Request $request, string $slug): Response
    {
        $category = Category::query()->with(['parent', 'children'])->where('slug', $slug)->firstOrFail();

        return $this->render($request, $category);
    }

    private function render(Request $request, ?Category $category): Response
    {
        $filters = $this->filters($request);

        $scope = Product::query()->visible()
            ->when($category, function (Builder $query) use ($category) {
                // An aisle includes its subcategories' products.
                $ids = $category->children->pluck('id')->push($category->id);
                $query->whereIn('category_id', $ids);
            })
            ->when($filters['q'] !== '', fn (Builder $query) => $query->search($filters['q']))
            ->when($filters['min'] !== null, fn (Builder $query) => $query->where('price_cents', '>=', Money::pesosToCentavos($filters['min'])))
            ->when($filters['max'] !== null, fn (Builder $query) => $query->where('price_cents', '<=', Money::pesosToCentavos($filters['max'])))
            ->when($filters['in_stock'], fn (Builder $query) => $query->where('stock', '>', 0));

        // The stall list counts matches before the stall filter itself, so ticking
        // one stall doesn't hide the others.
        $counts = (clone $scope)->toBase()
            ->selectRaw('store_id, count(*) as total')
            ->groupBy('store_id')
            ->pluck('total', 'store_id');
        $stalls = Store::query()->approved()->whereIn('id', $counts->keys())->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Store $store) => [
                'name' => $store->name,
                'slug' => $store->slug,
                'count' => (int) $counts[$store->id],
            ])
            ->values()->all();

        $query = (clone $scope)->forBoards()
            ->when($filters['stalls'] !== [], fn (Builder $query) => $query->whereIn(
                'store_id',
                Store::query()->whereIn('slug', $filters['stalls'])->select('id'),
            ));

        match ($filters['sort']) {
            'popular' => $query->orderByDesc(
                OrderItem::query()
                    ->selectRaw('coalesce(sum(order_items.quantity), 0)')
                    ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
                    ->whereColumn('order_items.product_id', 'products.id')
                    ->where('sub_orders.status', '!=', SubOrderStatus::Cancelled->value)
                    ->whereIn('sub_orders.order_id', Order::query()->releasedToStalls()->select('id'))
                    ->where('order_items.created_at', '>=', now()->subDays(self::POPULAR_DAYS)),
            )->latest('published_at')->latest('id'),
            'price_asc' => $query->orderBy('price_cents')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price_cents')->orderByDesc('id'),
            default => $query->latest('published_at')->latest('id'),
        };

        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        // The aisle's subcategories (or, on a subcategory, its siblings) to narrow by.
        $aisle = $category?->parent ?? $category;

        // Filters and sort don't make a new page for search engines: the canonical
        // URL keeps only the page number. Search results aren't indexed.
        $canonical = $category ? route('categories.show', $category->slug) : route('products.index');
        if ($products->currentPage() > 1) {
            $canonical .= '?page='.$products->currentPage();
        }
        $app = config('app.name');
        $description = $category
            ? ($category->blurb ? "{$category->name}: {$category->blurb}. " : "{$category->name}. ")."From independent Filipino stores at {$app}, each checked before it opens."
            : "Everything on the boards at {$app}: products from independent Filipino stores, each checked before it opens.";

        return Inertia::render('Storefront/Browse', [
            'meta' => PageMeta::make(
                description: $description,
                canonical: $canonical,
                image: $category?->imageUrl(),
                index: $filters['q'] === '',
            ),
            'category' => $category ? [
                'name' => $category->name,
                'slug' => $category->slug,
                'blurb' => $category->blurb,
                'icon' => ($category->icon ?? $category->parent?->icon)?->value,
                'parent' => $category->parent ? ['name' => $category->parent->name, 'slug' => $category->parent->slug] : null,
            ] : null,
            'aisle' => $aisle ? [
                'name' => $aisle->name,
                'slug' => $aisle->slug,
                'children' => $aisle->children()->get(['name', 'slug'])
                    ->map(fn (Category $child) => ['name' => $child->name, 'slug' => $child->slug])->all(),
            ] : null,
            'filters' => $filters,
            'stalls' => $stalls,
            'products' => [
                ...$products->toArray(),
                'data' => StorefrontProductResource::collection($products->getCollection())->resolve(),
            ],
        ]);
    }

    /** @return array{q: string, min: string|null, max: string|null, in_stock: bool, sort: string, stalls: string[]} */
    private function filters(Request $request): array
    {
        $peso = function (mixed $value): ?string {
            $value = is_string($value) ? str_replace([',', ' ', '₱'], '', trim($value)) : null;

            return $value !== null && $value !== '' && preg_match(Money::PESOS_PATTERN, $value) ? $value : null;
        };

        $min = $peso($request->query('min'));
        $max = $peso($request->query('max'));
        if ($min !== null && $max !== null && Money::pesosToCentavos($min) > Money::pesosToCentavos($max)) {
            [$min, $max] = [$max, $min];
        }

        $q = $request->query('q');
        $sort = $request->query('sort');

        return [
            'q' => is_string($q) ? mb_substr(trim($q), 0, 100) : '',
            'min' => $min,
            'max' => $max,
            'in_stock' => $request->boolean('in_stock'),
            'sort' => in_array($sort, self::SORTS, true) ? $sort : 'newest',
            'stalls' => $this->stallSlugs($request),
        ];
    }

    /** Stall slugs to narrow by: well-formed, unique, at most 20. Unknown slugs match nothing. @return string[] */
    private function stallSlugs(Request $request): array
    {
        $slugs = $request->query('stall');

        if (! is_array($slugs)) {
            return [];
        }

        return collect($slugs)
            ->filter(fn (mixed $slug) => is_string($slug) && preg_match('/^[a-z0-9-]{1,80}$/', $slug) === 1)
            ->unique()
            ->take(20)
            ->values()
            ->all();
    }
}
