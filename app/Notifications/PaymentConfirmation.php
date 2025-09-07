<?php

namespace App\Notifications;

use App\Models\UserSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentConfirmation extends Notification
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
        return $channels;
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Payment Confirmation')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('Your payment has been successfully received.')
            ->line('Amount: $' . $this->collection->rent_amount)
            ->line('Paid Date: ' . $this->collection->payment_date)
            ->line('Property: ' . ($this->collection->property ? $this->collection->property->name : 'Unknown'))
            ->action('View Payment', url('/collections/' . $this->collection->id))
            ->line('Thank you for your payment!');
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'payment_confirmation',
            'collection_id' => $this->collection->id,
            'amount' => $this->collection->rent_amount,
            'paid_date' => $this->collection->payment_date,
        ];
    }
}