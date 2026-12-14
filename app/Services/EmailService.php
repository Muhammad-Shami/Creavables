<?php

namespace App\Services;

use App\Mail\AdminNotificationMail;
use App\Mail\ContactAcknowledgementMail;
use App\Mail\ContactReplyMail;
use App\Mail\CustomCakeRequestReceivedMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\WelcomeMail;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends all customer and admin emails.
 * In development the mailer points at the Mailtrap sandbox (see MAIL_* in .env).
 * A failed email is logged and never stops an order, registration or message from being saved.
 */
class EmailService
{
    public function sendWelcome(object $user): bool
    {
        return $this->send($user->email ?? null, new WelcomeMail($user));
    }

    public function sendOrderPlaced(int $orderId, bool $notifyAdmin = true): bool
    {
        $order = DB::table('orders')->where('order_id', $orderId)->first();
        if (!$order) {
            return false;
        }

        $sent = $this->send($this->orderRecipient($order), new OrderPlacedMail($order, $this->orderItems($orderId), $this->trackingUrl($order)));

        if (!$notifyAdmin) {
            return $sent;
        }

        $this->sendToAdmin(new AdminNotificationMail(
            'New order #' . $order->order_id,
            [
                'Customer' => $order->customer_name,
                'Phone' => $order->phone,
                'Email' => $this->orderRecipient($order) ?: 'Not provided',
                'City' => $order->city ?: '-',
                'Total' => 'Rs. ' . number_format((float) $order->total, 2),
                'Payment' => $order->payment_method,
            ],
            route('admin.order-details', $order->order_id),
            'View order',
        ));

        return $sent;
    }

    public function sendStatusUpdate(int $orderId, string $status): bool
    {
        $order = DB::table('orders')->where('order_id', $orderId)->first();
        if (!$order) {
            return false;
        }

        $message = WhatsAppService::STATUS_MESSAGES[$status] ?? "your order status is now {$status}.";

        return $this->send($this->orderRecipient($order), new OrderStatusUpdatedMail($order, $status, $message, $this->trackingUrl($order)));
    }

    public function sendContactReceived(object $contact): bool
    {
        $this->sendToAdmin(new AdminNotificationMail(
            'New contact message: ' . $contact->subject,
            [
                'From' => $contact->name,
                'Email' => $contact->email,
                'Subject' => $contact->subject,
                'Message' => $contact->message,
            ],
            route('admin.contact-messages.show', $contact->message_id),
            'Read message',
            $contact->email,
            $contact->name,
        ));

        return $this->send($contact->email, new ContactAcknowledgementMail($contact));
    }

    public function sendContactReply(object $contact, string $reply): bool
    {
        return $this->send($contact->email, new ContactReplyMail($contact, $reply));
    }

    public function sendCustomCakeRequestReceived(object $customRequest): bool
    {
        $this->sendToAdmin(new AdminNotificationMail(
            'New custom cake request #' . $customRequest->request_id,
            [
                'Customer' => $customRequest->customer_name,
                'Phone' => $customRequest->phone,
                'Email' => $customRequest->email ?: 'Not provided',
                'Flavour' => $customRequest->flavour,
                'Size' => $customRequest->size,
                'Preferred date' => $customRequest->preferred_date ? \Illuminate\Support\Carbon::parse($customRequest->preferred_date)->format('d M Y') : 'Not specified',
                'Design' => $customRequest->design_description,
            ],
            route('admin.custom-cake-requests.show', $customRequest->request_id),
            'Review request',
            $customRequest->email ?: null,
            $customRequest->customer_name,
        ));

        return $this->send($customRequest->email ?? null, new CustomCakeRequestReceivedMail($customRequest));
    }

    private function sendToAdmin(Mailable $mailable): bool
    {
        return $this->send(config('mail.admin_address'), $mailable);
    }

    private function send(?string $to, Mailable $mailable): bool
    {
        if (blank($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($to)->send($mailable);
            return true;
        } catch (Throwable $e) {
            Log::warning('Email could not be sent', [
                'mail' => class_basename($mailable),
                'to' => $to,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    // Order email, or the email of the customer account that placed it.
    private function orderRecipient(object $order): ?string
    {
        if (!empty($order->email)) {
            return $order->email;
        }

        return $order->user_id
            ? DB::table('users')->where('user_id', $order->user_id)->value('email')
            : null;
    }

    private function orderItems(int $orderId)
    {
        return DB::table('order_details as od')
            ->leftJoin('products as p', 'od.product_id', '=', 'p.product_id')
            ->where('od.order_id', $orderId)
            ->select('od.quantity', 'od.option_name', 'od.custom_details', 'od.unit_price', 'od.subtotal', 'p.name as product_name')
            ->get();
    }

    private function trackingUrl(object $order): ?string
    {
        $customRequestToken = DB::table('custom_cake_requests')->where('order_id', $order->order_id)->value('token');
        if ($customRequestToken) {
            return route('custom-cake.track', $customRequestToken);
        }

        return $order->user_id ? route('my-orders.details', $order->order_id) : null;
    }
}
