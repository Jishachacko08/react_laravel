<?php

namespace App\Jobs;

use App\Models\Collection;
use App\Models\Tax;
use App\Notifications\PaymentReminder;
use App\Notifications\TaxDueReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class SendPaymentAndTaxReminders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        // Collections: Check for payments due within 3 days
        $collections = Collection::where('payment_status', 0) // pending
            ->whereNull('deleted_at')
            ->where('due_date', '>=', now())
            ->where('due_date', '<=', now()->addDays(3))
            ->get();

        foreach ($collections as $collection) {
            Notification::send($collection->user, new PaymentReminder($collection));
        }

        // Taxes: Check for taxes due within 3 days
        $taxes = Tax::where('status', 'pending')
            ->whereNull('deleted_at')
            ->where('payment_date', '>=', now())
            ->where('payment_date', '<=', now()->addDays(3))
            ->get();

        foreach ($taxes as $tax) {
            Notification::send($tax->user, new TaxDueReminder($tax));
        }
    }
}