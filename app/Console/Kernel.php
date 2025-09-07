<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Jobs\SendPaymentAndTaxReminders;
use App\Models\Collection;
use Carbon\Carbon;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(function () {
            Collection::where('payment_status', 0) // pending
                ->where('due_date', '<', Carbon::today())
                ->update(['payment_status' => 2]); // overdue
        })->daily();
        $schedule->job(new \App\Jobs\CheckOverduePayments)->daily();
    }

    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}