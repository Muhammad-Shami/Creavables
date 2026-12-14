<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public object $order, public Collection $items, public ?string $trackingUrl = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ' . config('app.name') . ' order #' . $this->order->order_id . ' is confirmed');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-placed');
    }
}
