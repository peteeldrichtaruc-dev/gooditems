<?php

namespace App\Models;

use App\Enums\CategoryIcon;
use App\Models\Concerns\HasImageVariants;
use App\Support\Media;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A product category, one level deep: top-level categories are the storefront's
 * aisles; each may have subcategories. Position orders siblings.
 */
#[Fillable(['name', 'slug', 'blurb', 'icon', 'parent_id'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    use HasImageVariants;

    protected function casts(): array
    {
        return [
            'icon' => CategoryIcon::class,
            'position' => 'integer',
            'image_variants' => 'array',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    /** @param Builder<Category> $query */
    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /** @param Builder<Category> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /** Siblings: categories with the same parent (or the other top-level ones). */
    public static function siblingsOf(?int $parentId): Builder
    {
        return self::query()->where('parent_id', $parentId);
    }

    public static function imageColumns(): array
    {
        return ['image_path' => 'image_variants'];
    }

    public function imageUrl(?int $width = null): ?string
    {
        return Media::url($this->image_path, $this->image_variants, $width);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
