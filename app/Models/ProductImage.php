<?php

namespace App\Models;

use App\Models\Concerns\HasImageVariants;
use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A product photo. Position 0 is the main photo. */
#[Fillable(['path', 'alt', 'position'])]
class ProductImage extends Model
{
    use HasImageVariants;

    protected function casts(): array
    {
        return ['position' => 'integer', 'variants' => 'array'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function imageColumns(): array
    {
        return ['path' => 'variants'];
    }

    /** The photo, or its smallest copy at least $width wide. */
    public function url(?int $width = null): string
    {
        return (string) Media::url($this->path, $this->variants, $width);
    }

    public function srcset(): ?string
    {
        return Media::srcset($this->path, $this->variants);
    }
}
