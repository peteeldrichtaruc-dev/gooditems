<?php

namespace App\Policies;

use App\Models\SubOrder;
use App\Models\User;

/**
 * A stall's orders. Only the owner of an approved store sees and moves its
 * own parcels; staff read orders through the admin area (chunk 6, step 3).
 */
class SubOrderPolicy
{
    /** Approved stores, and suspended ones for the orders they already have. */
    public function viewAny(User $user): bool
    {
        return $user->can('fulfil-orders');
    }

    public function view(User $user, SubOrder $subOrder): bool
    {
        return $user->can('fulfil-orders')
            && $subOrder->store_id === $user->store?->id
            && $subOrder->order->isReleasedToStalls();
    }

    public function update(User $user, SubOrder $subOrder): bool
    {
        return $this->view($user, $subOrder);
    }
}
