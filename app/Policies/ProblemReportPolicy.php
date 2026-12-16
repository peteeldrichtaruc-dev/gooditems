<?php

namespace App\Policies;

use App\Enums\ProblemStatus;
use App\Enums\SubOrderStatus;
use App\Models\ProblemReport;
use App\Models\SubOrder;
use App\Models\User;

class ProblemReportPolicy
{
    /**
     * Report a problem with a parcel: the shopper's own, delivered, within
     * REPORT_DAYS of delivery, with nothing already open on it.
     */
    public function create(User $user, SubOrder $subOrder): bool
    {
        $subOrder->loadMissing('order');

        return $subOrder->order->user_id === $user->id
            && $subOrder->status === SubOrderStatus::Delivered
            && ProblemReport::reportDeadline($subOrder)?->isFuture() === true
            && ! $subOrder->problemReports()->active()->exists();
    }

    /** The shopper who reported it. */
    public function view(User $user, ProblemReport $report): bool
    {
        return $report->user_id === $user->id;
    }

    /** The stall that sold the parcel (approved, or suspended and finishing its orders). */
    public function viewAsStall(User $user, ProblemReport $report): bool
    {
        $report->loadMissing('subOrder');

        return $user->can('fulfil-orders') && $report->subOrder->store_id === $user->store?->id;
    }

    /**
     * Reply to it: the stall, while it's still in its hands (not escalated or
     * resolved), or to send a replacement staff decided on.
     */
    public function respond(User $user, ProblemReport $report): bool
    {
        return $this->viewAsStall($user, $report)
            && (in_array($report->status, [ProblemStatus::Open, ProblemStatus::AwaitingReturn], true) || $report->replacementOwed());
    }

    /** The reporter asks staff to look again at the stall's answer. */
    public function escalate(User $user, ProblemReport $report): bool
    {
        return $report->user_id === $user->id && $report->canBeEscalated();
    }

    /** The reporter confirms or disputes a refund sent to them. */
    public function confirmRefund(User $user, ProblemReport $report): bool
    {
        return $report->user_id === $user->id;
    }

    /** Moderators and admins. */
    public function viewAsStaff(User $user): bool
    {
        return $user->can('access-admin');
    }

    /** Moderators and admins decide escalated reports; final in the app. */
    public function decide(User $user, ProblemReport $report): bool
    {
        return $user->can('access-admin') && $report->status === ProblemStatus::Escalated;
    }
}
