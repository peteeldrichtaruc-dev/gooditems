<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product on a price-tag board (StorefrontProduct in resources/js/types/storefront.ts).
 * Load it with Product::query()->visible()->forBoards().
 *
 * @mixin Product
 */
class StorefrontProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'price_cents' => $this->price_cents,
            'stock' => $this->stock,
            'image_url' => $this->primaryImage?->url(800),
            'image_srcset' => $this->primaryImage?->srcset(),
            'rating' => $this->ratingSummary(),
            // Subcategories borrow their aisle's icon.
            'category_icon' => ($this->category?->icon ?? $this->category?->parent?->icon)?->value,
            'store' => [
                'slug' => $this->store->slug,
                'name' => $this->store->name,
                'stall' => $this->store->stall_number,
            ],
        ];
    }
}
