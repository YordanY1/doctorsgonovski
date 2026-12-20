<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactFormMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    /**
     * "Reply" in the mail client goes straight to the patient when they left an e-mail.
     */
    public function build(): static
    {
        $doctorName = $this->contactMessage->doctorName();

        if (filled($this->contactMessage->email)) {
            $this->replyTo($this->contactMessage->email, $this->contactMessage->name);
        }

        return $this->subject('Запитване от сайта: '.$this->contactMessage->name.($doctorName ? " → {$doctorName}" : ''))
            ->view('emails.contact-form');
    }
}
