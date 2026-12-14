<?php

namespace App\Http\Resources;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A stall card (StorefrontStore in resources/js/types/storefront.ts).
 *
 * @mixin Store
 */
class StorefrontStoreResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'stall' => $this->stall_number,
            'town' => $this->town(),
            'tagline' => $this->tagline,
        ];
    }
}
