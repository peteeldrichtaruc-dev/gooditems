<?php

namespace App\Actions\Products;

use App\Enums\ModerationAction;
use App\Enums\ProductStatus;
use App\Models\ModerationLog;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductUnpublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff take a product off the storefront with a reason: it goes back to the
 * seller's drafts with the reason attached, the action is logged, and the
 * seller is emailed. The seller can fix it and publish again.
 */
class UnpublishProduct
{
    public function __invoke(Product $product, User $staff, string $reason): Product
    {
        return DB::transaction(function () use ($product, $staff, $reason) {
            $locked = Product::query()->with('store.user')->lockForUpdate()->findOrFail($product->id);

            if ($locked->status !== ProductStatus::Published) {
                throw ValidationException::withMessages([
                    'reason' => 'This product isn’t published any more. Reload to see it.',
                ]);
            }

            $locked->status = ProductStatus::Draft;
            $locked->unpublished_reason = $reason;
            $locked->unpublished_at = now();
            $locked->save();

            ModerationLog::record($staff, ModerationAction::ProductUnpublished, $locked, $reason);
            $locked->store->user->notify(new ProductUnpublished($locked));

            return $locked;
        });
    }
}
