<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** The shopper who placed it, on their own order page. */
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    /** Staff (moderators and admins) read every order in /admin. Read-only: there is no update. */
    public function viewAny(User $user): bool
    {
        return $user->can('access-admin');
    }
}
