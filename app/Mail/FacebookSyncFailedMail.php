<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FacebookSyncFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $reason) {}

    public function build(): static
    {
        return $this->subject('Синхронизацията с Facebook спря да работи')
            ->view('emails.facebook-sync-failed');
    }
}
