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
    public function createTracker(float $amount, int $orderId, array $metadata = []): string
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
                'metadata' => $metadata ?: [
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
        // Safepay's fetch-payment API first, then the reporter API used before.
        $paths = [
            '/order/payments/v3/' . rawurlencode($tracker),
            '/reporter/api/v1/payments/' . rawurlencode($tracker),
        ];

        $seen = [];
        foreach ($paths as $path) {
            try {
                $response = Http::timeout(15)
                    ->withHeaders([
                        'X-SFPY-MERCHANT-SECRET' => $this->secretKey(),
                        'Accept' => 'application/json',
                    ])
                    ->get($this->apiBase() . $path);
            } catch (\Throwable $exception) {
                $seen[] = ['path' => strtok($path, '/') ?: $path, 'error' => $exception->getMessage()];
                continue;
            }

            $state = self::trackerState($response->json());
            if ($state === 'TRACKER_ENDED') {
                return true;
            }

            $seen[] = [
                'path' => strtok($path, '/') ?: $path,
                'http_status' => $response->status(),
                'state' => $state,
                'keys' => self::shape($response->json()),
            ];
        }

        Log::info('Safepay payment not completed yet', ['checks' => $seen]);

        return false;
    }

    // The tracker state, wherever this API version puts it.
    public static function trackerState(mixed $body): ?string
    {
        foreach (['data.tracker.state', 'data.state', 'tracker.state', 'state', 'data.payment.tracker.state'] as $key) {
            $value = data_get($body, $key);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    // Field names only (no values), to see the response layout in the log.
    private static function shape(mixed $body, int $depth = 0): mixed
    {
        if (!is_array($body) || $depth > 2) {
            return is_array($body) ? '[...]' : gettype($body);
        }

        $shape = [];
        foreach (array_slice($body, 0, 15, true) as $key => $value) {
            $shape[$key] = self::shape($value, $depth + 1);
        }

        return $shape;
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
     * Amount Safepay reports in a webhook payload, as sent. Null when the payload has none.
     */
    public static function paidAmount(array $payload): ?float
    {
        foreach (['data.amount', 'data.tracker.amount', 'data.payment.amount', 'data.charge.amount', 'data.order.amount'] as $path) {
            $value = data_get($payload, $path);
            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    /**
     * The tracker is created in paisa (rupees x 100); accept the amount reported in paisa or rupees.
     */
    public static function amountMatches(?float $paid, float $expectedRupees): bool
    {
        if ($paid === null) {
            return true;
        }

        $expectedPaisa = (int) round($expectedRupees * 100);

        return abs($paid - $expectedPaisa) < 1 || abs($paid - round($expectedRupees, 2)) < 0.01;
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
