<?php

namespace App\Policies;

use App\Models\Payout;
use App\Models\User;

/**
 * Payouts move money, so only admins see and decide them; moderators don't.
 * Sellers ask for theirs through their own store (can:access-vendor).
 */
class PayoutPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-platform');
    }

    public function view(User $user, Payout $payout): bool
    {
        return $user->can('manage-platform');
    }

    public function decide(User $user, Payout $payout): bool
    {
        return $user->can('manage-platform');
    }

    public function create(User $user): bool
    {
        return $user->can('access-vendor');
    }
}
