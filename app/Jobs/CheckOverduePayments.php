<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Collection;
use Illuminate\Support\Facades\Notification;
use App\Notifications\PaymentStatusNotification;

class CheckOverduePayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        $today = now()->startOfDay();

        $overdueCollections = Collection::where('payment_status', 0) // Pending
            ->where('due_date', '<', $today)
            ->get();

        foreach ($overdueCollections as $collection) {
            $collection->update([
                'payment_status' => 2, // Overdue
                'updated_by' => null, // System update, no specific user
            ]);

            // Notification will be triggered by the model's updating event
        }
    }
}