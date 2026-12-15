<?php

namespace App\Actions\Reviews;

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HideReview
{
    /**
     * Takes a review off public pages and out of the averages. Logged; the
     * author still sees it with the reason. No email.
     */
    public function __invoke(Review $review, User $staff, string $reason): Review
    {
        return DB::transaction(function () use ($review, $staff, $reason) {
            $locked = Review::query()->lockForUpdate()->findOrFail($review->id);

            if ($locked->isHidden()) {
                throw ValidationException::withMessages(['reason' => 'Someone already hid this review. Reload to see it.']);
            }

            $locked->forceFill(['hidden_at' => now(), 'hidden_by' => $staff->id, 'hide_reason' => $reason])->save();
            ModerationLog::record($staff, ModerationAction::ReviewHidden, $locked, $reason);
            $locked->product->refreshRating();

            return $locked;
        });
    }
}
