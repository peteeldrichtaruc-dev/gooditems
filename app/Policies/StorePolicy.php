<?php

namespace App\Policies;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    /** The owner edits an approved store from the seller dashboard. */
    public function update(User $user, Store $store): bool
    {
        return $store->user_id === $user->id && $store->status === StoreStatus::Approved;
    }

    /** Staff (moderators and admins) list and open store applications in /admin. */
    public function viewAny(User $user): bool
    {
        return $user->can('access-admin');
    }

    public function view(User $user, Store $store): bool
    {
        return $user->can('access-admin');
    }

    /** Approve or reject: staff, and only while the application is in review. */
    public function review(User $user, Store $store): bool
    {
        return $user->can('access-admin') && $store->status === StoreStatus::Pending;
    }

    /** Staff suspend an approved store (with a reason). */
    public function suspend(User $user, Store $store): bool
    {
        return $user->can('access-admin') && $store->status === StoreStatus::Approved;
    }

    /** Staff open a suspended store again. */
    public function reinstate(User $user, Store $store): bool
    {
        return $user->can('access-admin') && $store->status === StoreStatus::Suspended;
    }

    /** Apply to sell: one store per user. Email confirmation is checked by the `verified` middleware. */
    public function create(User $user): bool
    {
        return ! $user->store()->exists();
    }

    /** Change an application that is still in review, or fix and resend a rejected one. */
    public function updateApplication(User $user, Store $store): bool
    {
        return $store->user_id === $user->id && $store->status->isEditableApplication();
    }
}
