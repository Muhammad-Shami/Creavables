<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public object $order, public string $status, public string $statusMessage, public ?string $trackingUrl = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Order #' . $this->order->order_id . ' update: ' . $this->status);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-status');
    }
}
