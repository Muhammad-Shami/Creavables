<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends order updates through the official WhatsApp Cloud API.
 * If the credentials are missing, nothing is sent and the order flow continues normally.
 */
class WhatsAppService
{
    // Customer-friendly text for each order status.
    private const STATUS_MESSAGES = [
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
        return filled(config('services.whatsapp.token')) && filled(config('services.whatsapp.phone_number_id'));
    }

    public function sendOrderConfirmation(object $order): bool
    {
        $message = 'thank you for your order of Rs. ' . number_format((float) $order->total, 2) . '. We will keep you updated here.';

        return $this->sendOrderUpdate($order, $message);
    }

    public function sendStatusUpdate(object $order, string $status): bool
    {
        return $this->sendOrderUpdate($order, self::STATUS_MESSAGES[$status] ?? "your order status is now {$status}.");
    }

    private function sendOrderUpdate(object $order, string $message): bool
    {
        // Only customers who opted in receive WhatsApp messages.
        if (empty($order->whatsapp_opt_in) || !$this->isConfigured()) {
            return false;
        }

        $phone = $this->formatPhone((string) $order->phone);
        if ($phone === '') {
            return false;
        }

        $url = 'https://graph.facebook.com/' . config('services.whatsapp.api_version')
            . '/' . config('services.whatsapp.phone_number_id') . '/messages';

        try {
            $response = Http::withToken(config('services.whatsapp.token'))
                ->timeout(10)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $phone,
                    'type' => 'template',
                    'template' => [
                        'name' => config('services.whatsapp.template'),
                        'language' => ['code' => config('services.whatsapp.language')],
                        'components' => [[
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $order->customer_name],
                                ['type' => 'text', 'text' => '#' . $order->order_id],
                                ['type' => 'text', 'text' => $message],
                            ],
                        ]],
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('WhatsApp message failed', ['order_id' => $order->order_id, 'status' => $response->status()]);
                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('WhatsApp message error', ['order_id' => $order->order_id, 'error' => $e->getMessage()]);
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
