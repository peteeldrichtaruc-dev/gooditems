<?php

namespace App\Actions\Users;

use App\Enums\ModerationAction;
use App\Enums\UserRole;
use App\Models\ModerationLog;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeRole
{
    /** Customer, moderator or admin. Never leaves the platform without an active admin. Logged. */
    public function __invoke(User $target, User $admin, UserRole $role): User
    {
        return DB::transaction(function () use ($target, $admin, $role) {
            // Lock every admin row so two demotions can't both pass the last-admin check.
            User::query()->where('role', UserRole::Admin)->lockForUpdate()->get();
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);

            if ($locked->role === $role) {
                return $locked;
            }
            if ($role !== UserRole::Admin && UserPolicy::isLastAdmin($locked)) {
                throw ValidationException::withMessages(['role' => "{$locked->name} is the only admin. Make someone else an admin first."]);
            }

            $from = $locked->role->label();
            $locked->role = $role;
            $locked->save();
            ModerationLog::record($admin, ModerationAction::RoleChanged, $locked, "From {$from} to {$role->label()}.");

            return $locked;
        });
    }
}
