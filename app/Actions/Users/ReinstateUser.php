<?php

namespace App\Actions\Users;

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinstateUser
{
    /** Lets the person sign in again. Their store stays as it is (reinstate it separately). Logged; no email. */
    public function __invoke(User $target, User $admin, ?string $note = null): User
    {
        return DB::transaction(function () use ($target, $admin, $note) {
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);

            if (! $locked->isSuspended()) {
                throw ValidationException::withMessages(['note' => 'This account isn’t suspended any more. Reload to see what changed.']);
            }

            $locked->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
            ModerationLog::record($admin, ModerationAction::UserReinstated, $locked, $note);

            return $locked;
        });
    }
}
