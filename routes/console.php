<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Online orders not paid in time give their stock back.
Schedule::command('orders:expire-unpaid')->everyMinute()->withoutOverlapping();
// Problem reports the stall didn't answer, or returns it didn't confirm, go to staff.
Schedule::command('problems:escalate-overdue')->everyMinute()->withoutOverlapping();
// GCash and bank refunds count as received when the shopper doesn't answer in time.
Schedule::command('problems:confirm-refunds')->hourly()->withoutOverlapping();
