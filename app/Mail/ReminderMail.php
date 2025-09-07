<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $tenant;
    public $collection;

    public function __construct($tenant, $collection)
    {
        $this->tenant = $tenant;
        $this->collection = $collection;
    }

    public function build()
    {
        return $this->subject('Rent Due Reminder')
                    ->view('reports.reminder');
    }
}

