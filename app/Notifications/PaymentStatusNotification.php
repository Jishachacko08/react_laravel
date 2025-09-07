<?php

namespace App\Notifications;

use App\Models\Collection;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Log;

class PaymentStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $collection;

    public function __construct(Collection $collection)
    {
        $this->collection = $collection; // Use the passed model directly
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $status = $this->mapPaymentStatus($this->collection->payment_status);
        $tenant = $this->collection->tenant ? $this->collection->tenant->name : 'Unknown Tenant';
        $property = $this->collection->property ? $this->collection->property->name : 'Unknown Property';
        $amount = $this->collection->rent_amount ?? 0.00;
        $dueDate = $this->collection->due_date ? $this->collection->due_date->toDateString() : 'Unknown';

        \Log::info('Sending notification', [
            'collection_id' => $this->collection->id,
            'payment_status' => $this->collection->payment_status,
            'mapped_status' => $status,
        ]);

        $subject = '';
        $messageBody = '';

        switch ($status) {
            case 'pending':
                $subject = 'Payment Pending Notification';
                $messageBody = "Dear {$tenant},\n\nA payment of {$amount} for {$property} is pending. Due date: {$dueDate}.";
                break;
            case 'overdue':
                $subject = 'Payment Overdue Notification';
                $messageBody = "Dear {$tenant},\n\nA payment of {$amount} for {$property} is overdue. Due date was {$dueDate}. Please take action.";
                break;
            case 'paid':
                $subject = 'Payment Received Notification';
                $messageBody = "Dear {$tenant},\n\nA payment of {$amount} for {$property} has been received on {$this->collection->payment_date?->toDateString()}.";
                break;
            default:
                Log::warning('Invalid payment status in notification', [
                    'collection_id' => $this->collection->id,
                    'payment_status' => $this->collection->payment_status,
                ]);
                return null;
        }

        return (new MailMessage)
                    ->subject($subject)
                    ->greeting("Hello {$tenant}!")
                    ->line($messageBody)
                    ->action('View Details', url('/collections/' . $this->collection->id))
                    ->line('Thank you for using our platform!');
    }

    private function mapPaymentStatus($status)
    {
        switch ($status) {
            case 0:
                return 'pending';
            case 1:
                return 'paid';
            case 2:
                return 'overdue';
            default:
                return 'pending';
        }
    }
}