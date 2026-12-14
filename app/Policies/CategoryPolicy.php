<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/** Categories are platform settings: admins only (moderators don't manage them). */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-platform');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-platform');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->can('manage-platform');
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->can('manage-platform');
    }
}
