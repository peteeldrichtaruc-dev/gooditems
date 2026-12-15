<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Accounts in /admin/users: admins only. Nobody acts on their own account,
 * and the platform always keeps at least one active admin.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-platform');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('manage-platform');
    }

    public function suspend(User $user, User $target): bool
    {
        return $user->can('manage-platform')
            && ! $user->is($target)
            && ! $target->isSuspended()
            && ! $this->isLastAdmin($target);
    }

    public function reinstate(User $user, User $target): bool
    {
        return $user->can('manage-platform') && ! $user->is($target) && $target->isSuspended();
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->can('manage-platform') && ! $user->is($target) && ! $target->isSuspended();
    }

    /** The only admin who can still sign in. */
    public static function isLastAdmin(User $target): bool
    {
        return $target->role === UserRole::Admin
            && User::query()->where('role', UserRole::Admin)->whereNull('suspended_at')->whereKeyNot($target->id)->doesntExist();
    }
}
