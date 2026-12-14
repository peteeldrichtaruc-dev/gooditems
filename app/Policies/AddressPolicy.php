<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;

/** Addresses are private to their owner; staff never see them here. */
class AddressPolicy
{
    public function update(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }

    public function delete(User $user, Address $address): bool
    {
        return $this->update($user, $address);
    }

    /** Deliver an order to this address: the owner only. */
    public function use(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }
}
