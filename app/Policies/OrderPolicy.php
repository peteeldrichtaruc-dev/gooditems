<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** The shopper who placed it. Staff read-only access arrives with chunk 6. */
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }
}
