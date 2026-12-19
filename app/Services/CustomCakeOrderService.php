<?php

namespace App\Services;

use App\Models\CustomCakeRequest;
use App\Models\Order;
use App\Models\OrderStatusUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Turns a quoted custom cake request into a confirmed order once its advance is paid.
 * Used by the admin (advance received by hand) and by the Safepay webhook (advance paid online).
 */
class CustomCakeOrderService
{
    public function convert(int $requestId, float $finalPrice, float $advanceAmount, string $paymentMethod, ?string $paymentReference = null): int
    {
        if ($advanceAmount + 0.001 < Order::advanceFor($finalPrice)) {
            throw new RuntimeException('The advance must be at least ' . Order::ADVANCE_PERCENT . '% of the final price.');
        }

        return DB::transaction(function () use ($requestId, $finalPrice, $advanceAmount, $paymentMethod, $paymentReference) {
            $customRequest = CustomCakeRequest::where('request_id', $requestId)->lockForUpdate()->first();
            if (!$customRequest) {
                throw new RuntimeException('This custom cake request no longer exists.');
            }
            if ($customRequest->order_id) {
                throw new RuntimeException('This request already has an order.');
            }
            if ($customRequest->status === 'Declined') {
                throw new RuntimeException('A declined request cannot be converted into an order.');
            }

            $customProduct = DB::table('products')->whereRaw('LOWER(name) = ?', ['customized cake'])->first();
            if (!$customProduct) {
                throw new RuntimeException('The Customized Cake product is missing. Please restore it before confirming this request.');
            }

            $advanceAmount = min($advanceAmount, $finalPrice);
            $balance = round($finalPrice - $advanceAmount, 2);

            $instructions = "CUSTOMIZED CAKE REQUEST #{$customRequest->request_id}\n"
                . "Flavour: {$customRequest->flavour}\nSize: {$customRequest->size}\n"
                . "Design: {$customRequest->design_description}\n"
                . 'Cake message: ' . ($customRequest->cake_message ?: 'None') . "\n"
                . 'Special instructions: ' . ($customRequest->special_instructions ?: 'None') . "\n"
                . 'Reference image: ' . ($customRequest->reference_image ? Storage::disk('public')->url($customRequest->reference_image) : 'Not provided') . "\n"
                . 'Advance received: Rs. ' . number_format($advanceAmount, 2) . "\n"
                . 'Remaining balance: Rs. ' . number_format($balance, 2);

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $customRequest->user_id,
                'customer_name' => $customRequest->customer_name,
                'phone' => $customRequest->phone,
                'email' => $customRequest->email,
                'address' => $customRequest->delivery_address,
                'city' => $customRequest->city,
                'instructions' => $instructions,
                'total' => $finalPrice,
                'payment_method' => $paymentMethod,
                'payment_status' => $balance <= 0 ? 'Paid' : 'Advance Paid',
                'status' => 'Confirmed',
                'order_date' => now(),
                'whatsapp_opt_in' => (bool) $customRequest->whatsapp_opt_in,
                'advance_amount' => $advanceAmount,
                'advance_paid_at' => now(),
                'balance_amount' => $balance,
                'balance_paid_at' => $balance <= 0 ? now() : null,
                'safepay_reference' => $paymentReference,
            ], 'order_id');

            OrderStatusUpdate::record($orderId, 'Confirmed');

            DB::table('order_details')->insert([
                'order_id' => $orderId,
                'product_id' => $customProduct->product_id,
                'quantity' => 1,
                'unit_price' => $finalPrice,
                'subtotal' => $finalPrice,
            ]);

            $customRequest->update([
                'status' => 'Confirmed',
                'final_price' => $finalPrice,
                'advance_amount' => $advanceAmount,
                'advance_received' => true,
                'balance_received' => $balance <= 0,
                'order_id' => $orderId,
            ]);

            return $orderId;
        });
    }
}
