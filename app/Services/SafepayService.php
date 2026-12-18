<?php

namespace App\Services;

use App\Models\OrderStatusUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SafepayService
{
    private function env(): string
    {
        return config('services.safepay.env') === 'production'
            ? 'production'
            : 'sandbox';
    }

    private function apiBase(): string
    {
        return $this->env() === 'production'
            ? 'https://api.getsafepay.com'
            : 'https://sandbox.api.getsafepay.com';
    }

    private function secretKey(): string
    {
        $key = (string) config('services.safepay.secret_key');

        if ($key === '') {
            throw new RuntimeException('Safepay secret key is not configured.');
        }

        return $key;
    }

    /**
     * Create a Safepay payment tracker.
     */
    public function createTracker(float $amount, int $orderId): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'X-SFPY-MERCHANT-SECRET' => $this->secretKey(),
                'Accept' => 'application/json',
            ])
            ->post($this->apiBase() . '/order/payments/v3/', [
                'merchant_api_key' => config('services.safepay.public_key'),
                'intent' => 'CYBERSOURCE',
                'mode' => 'payment',
                'entry_mode' => 'raw',
                'currency' => 'PKR',
                'amount' => (int) round($amount * 100),
                'metadata' => [
                    'order_id' => (string) $orderId,
                ],
                'include_fees' => false,
            ]);

        $tracker = $response->json('data.tracker.token');

        if (!$response->successful() || !$tracker) {
            Log::error('Safepay tracker creation failed', [
                'http_status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new RuntimeException(
                'Safepay could not create the payment tracker.'
            );
        }

        return $tracker;
    }

    /**
     * Generate a short-lived authentication token.
     */
    public function createAuthToken(): string
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'X-SFPY-MERCHANT-SECRET' => $this->secretKey(),
                'Accept' => 'application/json',
            ])
            ->post($this->apiBase() . '/client/passport/v1/token');

        $token = $response->json('data');

        if (!$response->successful() || !is_string($token) || $token === '') {
            Log::error('Safepay authentication token creation failed', [
                'http_status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new RuntimeException(
                'Safepay could not generate an authentication token.'
            );
        }

        return $token;
    }

    /**
     * Generate the hosted checkout URL.
     */
    public function checkoutUrl(
        string $tracker,
        string $authToken,
        string $redirectUrl,
        string $cancelUrl
    ): string {
        return \Safepay\Checkout::constructURL([
            'environment' => $this->env(),
            'tracker' => $tracker,
            'tbt' => $authToken,
            'source' => 'hosted',
            'redirect_url' => $redirectUrl,
            'cancel_url' => $cancelUrl,
        ]);
    }

    /**
     * Verify payment directly with Safepay.
     */
    public function verifyPayment(string $tracker): bool
    {
        $response = Http::timeout(30)
            ->withHeaders([
                'X-SFPY-MERCHANT-SECRET' => $this->secretKey(),
                'Accept' => 'application/json',
            ])
            ->get(
                $this->apiBase() . '/reporter/api/v1/payments/' .
                    rawurlencode($tracker)
            );

        if (!$response->successful()) {
            Log::warning('Safepay payment verification failed', [
                'http_status' => $response->status(),
            ]);

            return false;
        }

        return $response->json('data.tracker.state') === 'TRACKER_ENDED';
    }

    /**
     * Temporary compatibility for the existing controller.
     * The actual verification is performed through Safepay's API,
     * not by trusting a signature supplied in the redirect.
     */
    public function isValidSignature(string $tracker, string $signature): bool
    {
        return $this->verifyPayment($tracker);
    }

    /**
     * Release stock when an unpaid Safepay order is cancelled.
     */
    public function releaseUnpaidOrder(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $order = DB::table('orders')
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (
                !$order ||
                $order->payment_method !== 'Safepay' ||
                $order->payment_status !== 'Unpaid' ||
                $order->status !== 'Pending'
            ) {
                return false;
            }

            if ($order->stock_deducted) {
                $quantities = DB::table('order_details')
                    ->where('order_id', $orderId)
                    ->whereNull('custom_details')
                    ->select(
                        'product_id',
                        DB::raw('SUM(quantity) as quantity')
                    )
                    ->groupBy('product_id')
                    ->get();

                foreach ($quantities as $item) {
                    DB::table('products')
                        ->where('product_id', $item->product_id)
                        ->increment('stock', $item->quantity);
                }
            }

            DB::table('orders')
                ->where('order_id', $orderId)
                ->update([
                    'status' => 'Cancelled',
                    'payment_status' => 'Failed',
                    'stock_deducted' => false,
                ]);

            OrderStatusUpdate::record($orderId, 'Cancelled');

            return true;
        });
    }
}
