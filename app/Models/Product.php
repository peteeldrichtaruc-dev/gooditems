<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A store's product. Prices are integer centavos. Drafts can be incomplete;
 * publishing needs a category, a price and at least one photo.
 */
#[Fillable(['name', 'description', 'category_id', 'price_cents', 'compare_at_cents', 'stock', 'sku'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** Stock at or below this (and above 0) shows as "low". */
    public const LOW_STOCK = 5;

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'price_cents' => 'integer',
            'compare_at_cents' => 'integer',
            'stock' => 'integer',
            'rating_count' => 'integer',
            'rating_sum' => 'integer',
            'published_at' => 'datetime',
            'unpublished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    /** @return HasOne<ProductImage, $this> */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('position', 0);
    }

    /**
     * What shoppers can see: published, from an approved store.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ProductStatus::Published)
            ->whereHas('store', fn (Builder $store) => $store->where('status', StoreStatus::Approved));
    }

    /**
     * What a price-tag board needs (StorefrontProductResource).
     *
     * @param  Builder<Product>  $query
     */
    public function scopeForBoards(Builder $query): void
    {
        $query->with(['store:id,slug,name,stall_number', 'primaryImage', 'category.parent']);
    }

    /**
     * Words in the name or description. Every word must appear somewhere
     * (so "ash mug" finds "Stoneware mug, ash glaze").
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, string $terms): void
    {
        $words = array_slice(array_filter(preg_split('/\s+/', trim($terms)) ?: []), 0, 6);

        foreach ($words as $word) {
            // "!" escapes LIKE wildcards the same way on MySQL and SQLite.
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
            $query->where(fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("description LIKE ? ESCAPE '!'", [$like]));
        }
    }

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Published;
    }

    /** The same rule as scopeVisible, for one loaded product (load its store). */
    public function isVisible(): bool
    {
        return $this->isPublished() && $this->store->status === StoreStatus::Approved;
    }

    /** The web address is fixed once the product has ever been published. */
    public function slugLocked(): bool
    {
        return $this->published_at !== null;
    }

    /** @return 'in_stock'|'low'|'sold_out' */
    public function stockState(): string
    {
        return match (true) {
            $this->stock === 0 => 'sold_out',
            $this->stock <= self::LOW_STOCK => 'low',
            default => 'in_stock',
        };
    }

    /** A site-wide unique slug from $base: "mug", then "mug-2", "mug-3"… */
    public static function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($base), 130, '') ?: 'product';
        $taken = self::query()
            ->where(fn ($query) => $query->where('slug', $base)->orWhere('slug', 'like', $base.'-%'))
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('slug')
            ->all();

        if (! in_array($base, $taken, true)) {
            return $base;
        }

        for ($n = 2; in_array("{$base}-{$n}", $taken, true); $n++);

        return "{$base}-{$n}";
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Recounts the rating from visible reviews (after a review is added or hidden). */
    public function refreshRating(): void
    {
        $visible = $this->reviews()->visible();
        $this->forceFill([
            'rating_count' => (clone $visible)->count(),
            'rating_sum' => (int) (clone $visible)->sum('rating'),
        ])->save();
    }

    /** The average to one decimal, or null with no reviews. */
    public function ratingAverage(): ?float
    {
        return $this->rating_count > 0 ? round($this->rating_sum / $this->rating_count, 1) : null;
    }

    /** For boards and pages: null with no reviews (never "0 stars"). */
    public function ratingSummary(): ?array
    {
        return $this->rating_count > 0
            ? ['average' => $this->ratingAverage(), 'count' => $this->rating_count]
            : null;
    }
}
