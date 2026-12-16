<?php

namespace App\Console\Commands;

use App\Models\ProblemReport;
use App\Models\Refund;
use Illuminate\Console\Command;

/**
 * Runs hourly (routes/console.php): GCash and bank refunds the shopper didn't
 * confirm or dispute within the days allowed count as received.
 */
class ConfirmProblemRefunds extends Command
{
    protected $signature = 'problems:confirm-refunds';

    protected $description = 'Count unconfirmed GCash and bank refunds as received after the days allowed';

    public function handle(): int
    {
        $count = Refund::query()
            ->where('method', '!=', Refund::METHOD_PAYMONGO)
            ->where('status', '!=', 'failed')
            ->whereNull('confirmed_at')
            ->whereNull('disputed_at')
            ->where('created_at', '<=', now()->subDays(ProblemReport::CONFIRM_DAYS))
            ->update(['confirmed_at' => now()]);

        $this->info("Confirmed {$count} refund(s).");

        return self::SUCCESS;
    }
}
