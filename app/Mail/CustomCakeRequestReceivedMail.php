<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomCakeRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public object $customRequest)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your custom cake request #' . $this->customRequest->request_id . ' has been received');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.custom-cake-received');
    }
}
