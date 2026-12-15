<?php

namespace App\Console\Commands;

use App\Actions\Payments\ExpireUnpaidOrder;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Console\Command;

/** Runs every minute (routes/console.php): lets go of online orders not paid in time. */
class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Cancel online orders whose time to pay ran out and put their stock back';

    public function handle(ExpireUnpaidOrder $expire): int
    {
        $counts = ['expired' => 0, 'paid' => 0, 'skipped' => 0];

        Order::query()
            ->where('payment_method', PaymentMethod::Online)
            ->where('payment_status', PaymentStatus::Unpaid)
            ->where('payment_expires_at', '<=', now())
            ->with('payment')
            ->orderBy('payment_expires_at')
            ->each(function (Order $order) use ($expire, &$counts) {
                $counts[$expire($order)]++;
            });

        $this->info("Expired {$counts['expired']}, found paid {$counts['paid']}, left for later {$counts['skipped']}.");

        return self::SUCCESS;
    }
}
