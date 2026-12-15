<?php

namespace App\Actions\Stores;

use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Models\ModerationLog;
use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreSuspended;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuspendStore
{
    /**
     * Takes an approved store off the market: its products disappear (only
     * approved stores are public) and the seller dashboard closes, except for
     * orders already placed. Logged; the owner is emailed.
     */
    public function __invoke(Store $store, User $staff, string $reason): Store
    {
        return DB::transaction(function () use ($store, $staff, $reason) {
            $locked = Store::query()->with('user')->lockForUpdate()->findOrFail($store->id);

            if ($locked->status !== StoreStatus::Approved) {
                throw ValidationException::withMessages(['reason' => 'This store isn’t open any more. Reload to see what changed.']);
            }

            $locked->forceFill([
                'status' => StoreStatus::Suspended,
                'suspended_at' => now(),
                'suspension_reason' => $reason,
            ])->save();

            ModerationLog::record($staff, ModerationAction::StoreSuspended, $locked, $reason);
            $locked->user->notify(new StoreSuspended($locked));

            return $locked;
        });
    }
}
