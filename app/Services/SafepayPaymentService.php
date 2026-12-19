<?php

namespace App\Services;

use App\Models\CustomCakeRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Records a successful Safepay payment, whether Safepay tells us through the webhook
 * or we ask Safepay ourselves when the customer comes back (the webhook cannot reach localhost).
 */
class SafepayPaymentService
{
    public function __construct(
        private SafepayService $safepay,
        private CustomCakeOrderService $customCakeOrders,
        private EmailNotifications $emails,
        private WhatsAppService $whatsApp,
    ) {
    }

    // Marks an unpaid Safepay order as paid (or its custom cake advance as paid). True when it changed.
    public function markOrderPaid(object $order, ?string $reference = null): bool
    {
        $isAdvance = $order->advance_amount !== null;

        $updated = DB::table('orders')
            ->where('order_id', $order->order_id)
            ->where('payment_status', 'Unpaid')
            ->where('status', 'Pending')
            ->update($isAdvance ? [
                'payment_status' => 'Advance Paid',
                'safepay_reference' => $reference,
                'advance_paid_at' => now(),
                'paid_at' => now(),
            ] : [
                'payment_status' => 'Paid',
                'safepay_reference' => $reference,
                'paid_at' => now(),
            ]);

        if (!$updated) {
            return false;
        }

        try {
            $this->whatsApp->sendOrderConfirmation(DB::table('orders')->where('order_id', $order->order_id)->first());
            $this->emails->orderPlaced((int) $order->order_id);
            $this->emails->adminNewOrder((int) $order->order_id);
        } catch (\Throwable $exception) {
            Log::error('Safepay order notification failed.', [
                'order_id' => $order->order_id,
                'error' => $exception->getMessage(),
            ]);
        }

        return true;
    }

    // Turns a quoted custom cake request whose advance was paid online into a confirmed order.
    public function confirmCustomCakeAdvance(CustomCakeRequest $customRequest, ?string $reference = null): ?int
    {
        if ($customRequest->order_id) {
            return (int) $customRequest->order_id;
        }

        $advance = $customRequest->advanceDue();
        if ($advance === null) {
            return null;
        }

        try {
            $orderId = $this->customCakeOrders->convert(
                (int) $customRequest->request_id,
                (float) $customRequest->final_price,
                $advance,
                'Safepay Advance + Balance Due',
                $reference
            );
        } catch (\RuntimeException $exception) {
            Log::error('Paid custom cake advance could not be turned into an order. Please review it manually.', [
                'request_id' => $customRequest->request_id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        DB::table('orders')->where('order_id', $orderId)->update(['safepay_tracker' => $customRequest->safepay_tracker, 'paid_at' => now()]);

        try {
            $customRequest = $customRequest->fresh();
            $this->emails->customCakeRequestApproved($customRequest, $orderId);
            $this->emails->adminPaymentReceived($orderId, $advance, 'Online advance payment for customized cake order.');
            $this->whatsApp->sendCakeUpdate($customRequest, 'we have received your advance payment of Rs. '
                . number_format($advance) . ". Your order #{$orderId} is confirmed.");
        } catch (\Throwable $exception) {
            Log::error('Custom cake advance notification failed.', ['order_id' => $orderId, 'error' => $exception->getMessage()]);
        }

        return $orderId;
    }

    // Asks Safepay whether this request's advance was paid, and confirms the order if it was.
    public function syncCustomCake(CustomCakeRequest $customRequest): bool
    {
        if (!$customRequest->safepay_tracker || !$customRequest->awaitingAdvance()) {
            return false;
        }

        if (!$this->paidAtSafepay($customRequest->safepay_tracker)) {
            return false;
        }

        return $this->confirmCustomCakeAdvance($customRequest) !== null;
    }

    // Asks Safepay whether this order was paid, and records it if it was.
    public function syncOrder(object $order): bool
    {
        if (!$order->safepay_tracker || $order->payment_status !== 'Unpaid' || $order->status !== 'Pending') {
            return false;
        }

        return $this->paidAtSafepay($order->safepay_tracker) && $this->markOrderPaid($order);
    }

    private function paidAtSafepay(string $tracker): bool
    {
        try {
            return $this->safepay->verifyPayment($tracker);
        } catch (\Throwable $exception) {
            Log::warning('Safepay payment status could not be checked.', ['error' => $exception->getMessage()]);
            return false;
        }
    }
}
