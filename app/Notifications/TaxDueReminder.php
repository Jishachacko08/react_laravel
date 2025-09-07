<?php

namespace App\Notifications;

use App\Models\UserSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaxDueReminder extends Notification
{
    use Queueable;

    private $tax;

    public function __construct($tax)
    {
        $this->tax = $tax;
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
            ->subject('Tax Payment Reminder')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('This is a reminder for your upcoming tax payment.')
            ->line('Type: ' . ($this->taxTypeMap[$this->tax->tax_type] ?? 'Other'))
            ->line('Amount: $' . $this->tax->tax_amount)
            ->line('Due Date: ' . $this->tax->payment_date)
            ->line('Property: ' . ($this->tax->property ? $this->tax->property->name : 'Unknown'))
            ->action('View Tax', url('/taxes/' . $this->tax->id))
            ->line('Thank you for your attention!');
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'tax_due_reminder',
            'tax_id' => $this->tax->id,
            'amount' => $this->tax->tax_amount,
            'due_date' => $this->tax->payment_date,
        ];
    }

    private $taxTypeMap = [
        1 => 'property',
        2 => 'income',
        3 => 'other',
    ];
}