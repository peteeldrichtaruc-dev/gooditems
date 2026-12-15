<?php

namespace App\Policies;

use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Rate something you bought: your own order, its parcel delivered, the
     * product still exists and isn't from your own store, not rated yet.
     * The same for every role.
     */
    public function create(User $user, OrderItem $item): bool
    {
        $parcel = $item->subOrder;

        return $parcel->order->user_id === $user->id
            && $parcel->status === SubOrderStatus::Delivered
            && $item->product !== null
            && $item->product->store->user_id !== $user->id
            && $item->review === null;
    }

    /** Staff (moderators and admins) see every review in /admin. */
    public function moderate(User $user): bool
    {
        return $user->can('access-admin');
    }

    /** Staff hide a review that breaks the rules, once. */
    public function hide(User $user, Review $review): bool
    {
        return $this->moderate($user) && ! $review->isHidden();
    }

    /** The stall's reviews page. */
    public function viewAny(User $user): bool
    {
        return $user->can('access-vendor');
    }

    /** The stall replies once to a visible review of its own product. */
    public function reply(User $user, Review $review): bool
    {
        return $user->can('access-vendor')
            && $review->product->store_id === $user->store->id
            && $review->reply === null
            && ! $review->isHidden();
    }
}
