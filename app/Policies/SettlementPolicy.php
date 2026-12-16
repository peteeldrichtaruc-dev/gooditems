<?php

namespace App\Policies;

use App\Models\Settlement;
use App\Models\User;

/** Settlements are money: admins only. */
class SettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-platform');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-platform');
    }

    public function void(User $user, Settlement $settlement): bool
    {
        return $user->can('manage-platform') && ! $settlement->isVoided();
    }
}
