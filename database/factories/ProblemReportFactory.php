<?php

namespace Database\Factories;

use App\Enums\ProblemOutcome;
use App\Enums\ProblemReason;
use App\Enums\ProblemStatus;
use App\Models\ProblemReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Give it the parcel: ProblemReport::factory()->for($parcel)->create(). The
 * shopper is the parcel's buyer unless set.
 *
 * @extends Factory<ProblemReport>
 */
class ProblemReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reason' => ProblemReason::Damaged,
            'note' => 'One of the mugs arrived with a crack along the rim.',
            'wanted' => ProblemOutcome::Refund,
            'status' => ProblemStatus::Open,
            'reply_due_at' => now()->addDays(ProblemReport::REPLY_DAYS),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ProblemReport $report) {
            $report->user_id ??= $report->subOrder?->order?->user_id;
        });
    }

    public function resolved(): static
    {
        return $this->state(['status' => ProblemStatus::Resolved, 'resolved_at' => now()]);
    }
}
