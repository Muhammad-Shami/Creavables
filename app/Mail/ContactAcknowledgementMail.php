<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactAcknowledgementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public object $contact)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We received your message: ' . $this->contact->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-acknowledgement');
    }
}
