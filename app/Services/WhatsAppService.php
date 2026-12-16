<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends WhatsApp messages through Brevo using approved templates.
 * If the settings are missing, nothing is sent and the website continues normally.
 */
class WhatsAppService
{
    // Customer-friendly text for each order status.
    public const STATUS_MESSAGES = [
        'Pending' => 'we have received your order and will confirm it shortly.',
        'Confirmed' => 'your order has been confirmed.',
        'Baking' => 'your treats are now being baked.',
        'Decorating' => 'your treats are being decorated.',
        'Out for Delivery' => 'your order is out for delivery.',
        'Delivered' => 'your order has been delivered. Enjoy!',
        'Cancelled' => 'your order has been cancelled. Please contact us if you have any questions.',
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.whatsapp.api_key')) && filled(config('services.whatsapp.sender'))
            && filled(config('services.whatsapp.update_template'));
    }

    public function sendOrderConfirmation(object $order): bool
    {
        $message = 'thank you for your order of Rs. ' . number_format((float) $order->total, 2) . '. We will keep you updated here.';

        return $this->sendOrderUpdate($order, $message);
    }

    public function sendStatusUpdate(object $order, string $status): bool
    {
        $message = self::STATUS_MESSAGES[$status] ?? "your order status is now {$status}.";
        if ($status === 'Delivered') {
            $message = 'your order has been delivered. Thank you for shopping with us!';
        }

        return $this->sendOrderUpdate($order, $message);
    }

    // Message about a custom cake request. $request is a CustomCakeRequest.
    public function sendCakeUpdate(object $request, string $message): bool
    {
        if (empty($request->whatsapp_opt_in)) {
            return false;
        }

        return $this->sendTemplate((string) $request->phone, config('services.whatsapp.update_template'), [
            'NAME' => $request->customer_name,
            'REFERENCE' => 'cake request #' . $request->request_id,
            'MESSAGE' => $message,
        ]);
    }

    // Offers, announcements and greetings, sent only to people who subscribed.
    public function sendOffer(object $subscriber, string $message): bool
    {
        return $this->sendTemplate((string) $subscriber->phone, config('services.whatsapp.offer_template'), [
            'NAME' => $subscriber->name,
            'MESSAGE' => $message,
        ]);
    }

    private function sendOrderUpdate(object $order, string $message): bool
    {
        // Only customers who opted in receive WhatsApp messages.
        if (empty($order->whatsapp_opt_in)) {
            return false;
        }

        return $this->sendTemplate((string) $order->phone, config('services.whatsapp.update_template'), [
            'NAME' => $order->customer_name,
            'REFERENCE' => 'order #' . $order->order_id,
            'MESSAGE' => $message,
        ]);
    }

    private function sendTemplate(string $phone, mixed $templateId, array $params): bool
    {
        $phone = $this->formatPhone($phone);
        if (!$this->isConfigured() || blank($templateId) || $phone === '') {
            return false;
        }

        try {
            $response = Http::withHeaders(['api-key' => config('services.whatsapp.api_key')])
                ->acceptJson()
                ->timeout(10)
                ->post('https://api.brevo.com/v3/whatsapp/sendMessage', [
                    'senderNumber' => preg_replace('/\D+/', '', (string) config('services.whatsapp.sender')),
                    'contactNumbers' => [$phone],
                    'templateId' => (int) $templateId,
                    'params' => $params,
                ]);

            if ($response->failed()) {
                Log::warning('WhatsApp message failed', ['status' => $response->status(), 'code' => $response->json('code')]);
                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('WhatsApp message error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    // Converts local numbers like 0300 1234567 into international format 923001234567.
    public function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            return config('services.whatsapp.country_code') . substr($digits, 1);
        }

        return $digits;
    }
}
