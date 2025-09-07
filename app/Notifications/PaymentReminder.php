<?php

namespace App\Notifications;

use App\Models\UserSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReminder extends Notification
{
    use Queueable;

    private $collection;

    public function __construct($collection)
    {
        $this->collection = $collection;
    }

    public function via($notifiable)
    {
        $settings = UserSetting::where('user_id', $notifiable->id)->first();

        $channels = [];
        if ($settings && $settings->notifications_email && $settings->notifications_payments) {
            $channels[] = 'mail';
        }
        // Add other channels (e.g., 'database', 'push') if needed
        return $channels;
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Payment Reminder')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('This is a reminder for your upcoming payment.')
            ->line('Amount: $' . $this->collection->rent_amount)
            ->line('Due Date: ' . $this->collection->due_date)
            ->line('Property: ' . ($this->collection->property ? $this->collection->property->name : 'Unknown'))
            ->action('View Payment', url('/collections/' . $this->collection->id))
            ->line('Thank you for your attention!');
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'payment_reminder',
            'collection_id' => $this->collection->id,
            'amount' => $this->collection->rent_amount,
            'due_date' => $this->collection->due_date,
        ];
    }
}