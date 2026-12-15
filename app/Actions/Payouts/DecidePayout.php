<?php

namespace App\Actions\Payouts;

use App\Enums\ModerationAction;
use App\Enums\PayoutStatus;
use App\Models\ModerationLog;
use App\Models\Payout;
use App\Models\User;
use App\Notifications\PayoutDeclined;
use App\Notifications\PayoutPaid;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An admin marks a requested payout paid (with the transfer reference) or
 * declines it (with a reason). Each is decided once, logged, and the seller
 * is emailed after the change is saved.
 */
class DecidePayout
{
    public function paid(Payout $payout, User $admin, string $reference): void
    {
        $this->decide($payout, $admin, PayoutStatus::Paid, ['reference' => $reference],
            ModerationAction::PayoutPaid, Money::format($payout->amount_cents)." sent. Reference {$reference}.");
    }

    public function decline(Payout $payout, User $admin, string $reason): void
    {
        $this->decide($payout, $admin, PayoutStatus::Declined, ['decline_reason' => $reason],
            ModerationAction::PayoutDeclined, $reason);
    }

    /** @param array<string, string> $fields */
    private function decide(Payout $payout, User $admin, PayoutStatus $status, array $fields, ModerationAction $action, string $log): void
    {
        DB::transaction(function () use ($payout, $admin, $status, $fields, $action, $log) {
            $locked = Payout::query()->whereKey($payout->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== PayoutStatus::Requested) {
                throw ValidationException::withMessages([
                    'payout' => 'Someone already handled this payout. Reload to see what was decided.',
                ]);
            }

            $locked->forceFill([...$fields, 'status' => $status, 'decided_by' => $admin->id, 'decided_at' => now()])->save();
            ModerationLog::record($admin, $action, $locked, $log);

            $owner = $locked->store->user;
            $owner?->notify($status === PayoutStatus::Paid ? new PayoutPaid($locked) : new PayoutDeclined($locked));

            $payout->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
