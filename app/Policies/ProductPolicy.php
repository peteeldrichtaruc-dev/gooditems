<?php

namespace App\Policies;

use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\User;

/** Sellers manage their own store's products while the store is approved; staff can unpublish any. */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('access-vendor');
    }

    public function create(User $user): bool
    {
        return $user->can('access-vendor');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->can('access-vendor') && $product->store_id === $user->store?->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }

    /** Staff (moderators and admins) review what's on the storefront. */
    public function moderate(User $user): bool
    {
        return $user->can('access-admin');
    }

    public function unpublish(User $user, Product $product): bool
    {
        return $user->can('access-admin') && $product->isPublished();
    }

    /**
     * Anyone (guests too) can put a product in their basket if it's on sale:
     * published, from an approved store that has set its shipping fee, and not
     * from the shopper's own store. Stock is checked by validation, not here.
     */
    public function addToBasket(?User $user, Product $product): bool
    {
        $product->loadMissing('store');

        return $product->isPublished()
            && $product->store->status === StoreStatus::Approved
            && $product->store->shipping_fee_cents !== null
            && ($user === null || $product->store->user_id !== $user->id);
    }
}
