<?php

namespace App\Actions\Users;

use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Models\ModerationLog;
use App\Models\Store;
use App\Models\User;
use App\Notifications\AccountSuspended;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuspendUser
{
    /**
     * Blocks an account: every session is deleted and the remember-me token
     * rotated, so they're signed out everywhere and can't sign in again. An
     * approved store they own is suspended with the same reason (reinstating
     * the account later doesn't reopen it). Logged; the person is emailed.
     */
    public function __invoke(User $target, User $admin, string $reason): User
    {
        return DB::transaction(function () use ($target, $admin, $reason) {
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);

            if ($locked->isSuspended() || UserPolicy::isLastAdmin($locked)) {
                throw ValidationException::withMessages(['reason' => 'This account can’t be suspended any more. Reload to see what changed.']);
            }

            $locked->forceFill([
                'suspended_at' => now(),
                'suspension_reason' => $reason,
                'remember_token' => Str::random(60),
            ])->save();
            DB::table('sessions')->where('user_id', $locked->id)->delete();
            ModerationLog::record($admin, ModerationAction::UserSuspended, $locked, $reason);

            $store = Store::query()->where('user_id', $locked->id)->lockForUpdate()->first();
            if ($store?->status === StoreStatus::Approved) {
                $store->forceFill(['status' => StoreStatus::Suspended, 'suspended_at' => now(), 'suspension_reason' => $reason])->save();
                ModerationLog::record($admin, ModerationAction::StoreSuspended, $store, $reason);
            }

            $locked->notify(new AccountSuspended($reason, $store?->status === StoreStatus::Suspended ? $store->name : null));

            return $locked;
        });
    }
}
