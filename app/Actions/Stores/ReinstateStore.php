<?php

namespace App\Actions\Stores;

use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Models\ModerationLog;
use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreReinstated;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinstateStore
{
    /** Opens a suspended store again. Logged; the owner is emailed. */
    public function __invoke(Store $store, User $staff, ?string $note = null): Store
    {
        return DB::transaction(function () use ($store, $staff, $note) {
            $locked = Store::query()->with('user')->lockForUpdate()->findOrFail($store->id);

            if ($locked->status !== StoreStatus::Suspended) {
                throw ValidationException::withMessages(['note' => 'This store isn’t suspended any more. Reload to see what changed.']);
            }

            $locked->forceFill(['status' => StoreStatus::Approved, 'suspended_at' => null, 'suspension_reason' => null])->save();

            ModerationLog::record($staff, ModerationAction::StoreReinstated, $locked, $note);
            $locked->user->notify(new StoreReinstated($locked));

            return $locked;
        });
    }
}
