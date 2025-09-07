<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Carbon\Carbon;

class PaymentReminderNotification extends Notification
{
    use Queueable;

    protected $collection;

    public function __construct($collection)
    {
        $this->collection = $collection;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Payment Reminder')
            ->line('Dear ' . $notifiable->name . ',')
            ->line('This is a reminder that your payment of $' . $this->collection->rent_amount . ' is overdue.')
            ->line('Due Date: ' . Carbon::parse($this->collection->due_date)->toDateString())
            ->line('Please make the payment at your earliest convenience.')
            ->action('View Details', url('/collections/' . $this->collection->id))
            ->line('Thank you for your prompt attention.');
    }
}