<?php

namespace App\Console\Commands;

use App\Actions\Problems\EscalateProblem;
use App\Enums\ProblemStatus;
use App\Models\ProblemReport;
use Illuminate\Console\Command;

/**
 * Runs every minute (routes/console.php): reports the stall didn't answer in
 * time, and returns it didn't mark received, go to the Gooditems team.
 */
class EscalateOverdueProblems extends Command
{
    protected $signature = 'problems:escalate-overdue';

    protected $description = 'Hand overdue problem reports to the Gooditems team';

    public function handle(EscalateProblem $escalate): int
    {
        $count = 0;

        $noReply = fn (ProblemReport $r) => $r->status === ProblemStatus::Open && $r->reply_due_at->isPast();
        ProblemReport::query()->where('status', ProblemStatus::Open)->where('reply_due_at', '<=', now())
            ->lazyById()->each(function (ProblemReport $report) use ($escalate, $noReply, &$count) {
                $count += (int) $escalate($report, EscalateProblem::STALL_NO_REPLY, $noReply);
            });

        $returnOverdue = fn (ProblemReport $r) => $r->status === ProblemStatus::AwaitingReturn
            && $r->return_received_at === null
            && $r->return_requested_at?->lte(now()->subDays(ProblemReport::RETURN_DAYS));
        ProblemReport::query()->where('status', ProblemStatus::AwaitingReturn)->whereNull('return_received_at')
            ->where('return_requested_at', '<=', now()->subDays(ProblemReport::RETURN_DAYS))
            ->lazyById()->each(function (ProblemReport $report) use ($escalate, $returnOverdue, &$count) {
                $count += (int) $escalate($report, EscalateProblem::RETURN_OVERDUE, $returnOverdue);
            });

        $this->info("Escalated {$count} report(s).");

        return self::SUCCESS;
    }
}
