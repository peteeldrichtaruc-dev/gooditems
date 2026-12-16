<?php

namespace App\Http\Controllers\Seo;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Support\Legal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * /sitemap.xml: every public page worth indexing. Only what a shopper can open:
 * visible products, approved stores and categories with something on them.
 * Filtered, sorted and search pages stay out (they canonicalise to these).
 *
 * One file holds up to 50,000 URLs; split into a sitemap index well before that.
 */
class SitemapController extends Controller
{
    public const CACHE_KEY = 'sitemap.xml';

    public const CACHE_SECONDS = 3600;

    public function __invoke(): Response
    {
        $xml = Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => $this->build());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.self::CACHE_SECONDS,
        ]);
    }

    private function build(): string
    {
        $urls = [];

        $latestProduct = Product::query()->visible()->max('updated_at');
        $urls[] = [route('home'), $latestProduct];
        $urls[] = [route('products.index'), $latestProduct];
        $urls[] = [route('stores.index'), Store::query()->where('status', StoreStatus::Approved)->max('updated_at')];

        Category::query()
            ->where(fn (Builder $q) => $q
                ->whereHas('products', fn (Builder $p) => $p->visible())
                ->orWhereHas('children.products', fn (Builder $p) => $p->visible()))
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->each(function (Category $category) use (&$urls) {
                $urls[] = [route('categories.show', $category->slug), $category->updated_at];
            });

        Store::query()->where('status', StoreStatus::Approved)
            ->withMax(['products' => fn (Builder $p) => $p->visible()], 'updated_at')
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at'])
            ->each(function (Store $store) use (&$urls) {
                $urls[] = [route('stores.show', $store->slug), max($store->updated_at, $this->date($store->products_max_updated_at))];
            });

        foreach (array_keys(Legal::DOCUMENTS) as $document) {
            $urls[] = [route('legal.'.$document), Legal::document($document)['effective']];
        }

        Product::query()->visible()->orderBy('id')
            ->select(['id', 'slug', 'updated_at'])
            ->lazyById(1000)
            ->each(function (Product $product) use (&$urls) {
                $urls[] = [route('products.show', $product->slug), $product->updated_at];
            });

        $body = collect($urls)->map(function (array $url) {
            [$loc, $modified] = $url;
            $lastmod = $modified ? '<lastmod>'.$this->date($modified)->toAtomString().'</lastmod>' : '';

            return '<url><loc>'.e($loc).'</loc>'.$lastmod.'</url>';
        })->implode("\n");

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$body."\n"
            .'</urlset>'."\n";
    }

    private function date(mixed $value): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value);
    }
}
