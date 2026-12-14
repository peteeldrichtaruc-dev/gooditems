<?php

namespace App\Actions\Stores;

use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Models\ModerationLog;
use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreApproved;
use App\Notifications\StoreRejected;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A staff decision on a store application: approve (assigning the next stall
 * number) or reject with a reason. Locks the row so two reviewers can't decide
 * the same application twice; logs the decision and emails the owner after commit.
 */
class ReviewStore
{
    public function approve(Store $store, User $reviewer): Store
    {
        return DB::transaction(function () use ($store, $reviewer) {
            $store = $this->lockPending($store);

            // Lock the highest stall too, so concurrent approvals get distinct numbers.
            $last = Store::query()->whereNotNull('stall_number')->lockForUpdate()->max('stall_number');

            $store->status = StoreStatus::Approved;
            $store->stall_number = ((int) $last) + 1;
            $store->rejection_reason = null;
            $store->reviewed_at = now();
            $store->save();

            ModerationLog::record($reviewer, ModerationAction::StoreApproved, $store);
            $store->user->notify(new StoreApproved($store));

            return $store;
        });
    }

    public function reject(Store $store, User $reviewer, string $reason): Store
    {
        return DB::transaction(function () use ($store, $reviewer, $reason) {
            $store = $this->lockPending($store);

            $store->status = StoreStatus::Rejected;
            $store->rejection_reason = $reason;
            $store->reviewed_at = now();
            $store->save();

            ModerationLog::record($reviewer, ModerationAction::StoreRejected, $store, $reason);
            $store->user->notify(new StoreRejected($store));

            return $store;
        });
    }

    private function lockPending(Store $store): Store
    {
        $locked = Store::query()->with('user')->lockForUpdate()->findOrFail($store->id);

        if ($locked->status !== StoreStatus::Pending) {
            throw ValidationException::withMessages([
                'decision' => 'Someone already reviewed this application. Reload to see the decision.',
            ]);
        }

        return $locked;
    }
}
