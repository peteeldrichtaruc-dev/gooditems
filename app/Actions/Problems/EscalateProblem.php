<?php

namespace App\Actions\Problems;

use App\Enums\ProblemStatus;
use App\Models\ProblemReport;
use App\Notifications\ProblemEscalatedToStall;
use App\Notifications\ProblemUpdated;
use Illuminate\Support\Facades\DB;

/** Hands a report to the Gooditems team, and tells the shopper and the stall. */
class EscalateProblem
{
    public const STALL_NO_REPLY = 'stall_no_reply';

    public const RETURN_OVERDUE = 'return_overdue';

    public const SHOPPER = 'shopper';

    public const REFUND_NOT_RECEIVED = 'refund_not_received';

    /** @param  callable(ProblemReport): bool  $stillDue  checked again with the row locked */
    public function __invoke(ProblemReport $report, string $reason, callable $stillDue, ?string $note = null): bool
    {
        return DB::transaction(function () use ($report, $reason, $stillDue, $note) {
            $locked = ProblemReport::query()->with('subOrder.order.user', 'subOrder.store.user')->lockForUpdate()->find($report->id);
            if (! $locked || ! $stillDue($locked)) {
                return false;
            }

            $locked->forceFill([
                'status' => ProblemStatus::Escalated,
                'escalated_at' => now(),
                'escalation_reason' => $reason,
                'escalation_note' => $note,
                // Back to staff from a resolved report: it's open again until they decide.
                'resolved_at' => null,
            ])->save();

            $locked->subOrder->order->user?->notify(new ProblemUpdated($locked, ProblemUpdated::ESCALATED));
            $locked->subOrder->store->user?->notify(new ProblemEscalatedToStall($locked));

            return true;
        });
    }
}
