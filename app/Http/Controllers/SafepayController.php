<?php

namespace App\Http\Controllers;

use App\Models\CustomCakeRequest;
use App\Services\SafepayPaymentService;
use App\Services\EmailNotifications;
use App\Services\SafepayService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class SafepayController extends Controller
{
    /**
     * Safepay redirects the customer here.
     * Payment status is confirmed by the webhook, not this redirect.
     */
    public function complete(Request $request, SafepayPaymentService $payments): RedirectResponse
    {
        $tracker = (string) $request->input('tracker');

        // Advance for a quoted custom cake request: the customer goes back to their request page.
        $customRequest = $tracker !== '' ? CustomCakeRequest::where('safepay_tracker', $tracker)->first() : null;
        if ($customRequest) {
            $request->session()->forget('safepay_custom_request');

            // The webhook may not have arrived (it cannot reach a local site), so ask Safepay directly.
            $payments->syncCustomCake($customRequest);
            $customRequest->refresh();

            return redirect()->route('custom-cake.track', $customRequest->token)->with(
                $customRequest->order_id ? 'success' : 'info',
                $customRequest->order_id
                    ? 'Advance payment received. Your custom cake order is confirmed!'
                    : 'Your payment is being confirmed. Refresh this page in a moment to see your confirmed order.'
            );
        }

        $order = $tracker !== ''
            ? DB::table('orders')->where('safepay_tracker', $tracker)->first()
            : null;

        if (!$order) {
            return $this->toResult('failed');
        }

        if ($payments->syncOrder($order)) {
            $order = DB::table('orders')->where('order_id', $order->order_id)->first();
        }

        if (in_array($order->payment_status, ['Paid', 'Advance Paid'], true)) {
            return $this->toResult('paid', $order->order_id);
        }

        return $this->toResult('pending', $order->order_id);
    }

    /**
     * Safepay webhook endpoint.
     */
    public function webhook(
        Request $request,
        SafepayService $safepay,
        WhatsAppService $whatsApp,
        EmailNotifications $emails,
        SafepayPaymentService $payments
    ): JsonResponse {
        $secret = (string) config('services.safepay.webhook_secret');
        $signature = (string) $request->header('X-SFPY-SIGNATURE');
        $rawBody = $request->getContent();

        if ($secret === '' || $signature === '') {
            Log::warning('Safepay webhook missing secret or signature.');
            return response()->json(['message' => 'Invalid webhook configuration.'], 400);
        }

        // Verify the signature against the exact raw request body.
        $signature = preg_replace('/^sha512=/i', '', $signature);
        $expected = hash_hmac('sha512', $rawBody, $secret);

        if (!hash_equals($expected, $signature)) {
            Log::warning('Safepay webhook signature verification failed.');
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($rawBody, true);

        if (!is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $event = $payload['type'] ?? $payload['event'] ?? '';
        $data = $payload['data'] ?? [];

        $tracker = data_get($payload, 'data.tracker.token')
            ?? data_get($payload, 'data.tracker')
            ?? data_get($payload, 'data.payment.tracker')
            ?? data_get($payload, 'data.tracker_token')
            ?? data_get($payload, 'tracker');

        if (!is_string($tracker) || $tracker === '') {
            Log::warning('Safepay webhook did not contain a tracker.', [
                'event' => $event,
            ]);

            return response()->json(['message' => 'Missing tracker.'], 400);
        }

        $order = DB::table('orders')
            ->where('safepay_tracker', $tracker)
            ->first();

        if (!$order) {
            $customRequest = CustomCakeRequest::where('safepay_tracker', $tracker)->first();
            if ($customRequest) {
                return $this->customCakeAdvancePaid($customRequest, $event, $payload, $data, $payments);
            }

            Log::warning('Safepay webhook order not found.', [
                'event' => $event,
            ]);

            return response()->json(['message' => 'Order not found.'], 404);
        }

        // Ignore duplicate events after an order has already been paid.
        if (in_array($order->payment_status, ['Paid', 'Advance Paid'], true)) {
            return response()->json(['message' => 'Already processed.']);
        }

        if ($event === 'payment.failed') {
            return response()->json(['message' => 'Failed payment attempt recorded.']);
        }

        if ($event !== 'payment.succeeded') {
            return response()->json(['message' => 'Event ignored.']);
        }

        // Custom cake orders are charged only the advance; everything else is charged in full.
        $isAdvance = $order->advance_amount !== null;
        $expected = $isAdvance ? (float) $order->advance_amount : (float) $order->total;

        if (!SafepayService::amountMatches(SafepayService::paidAmount($payload), $expected)) {
            Log::error('Safepay webhook amount does not match the order.', [
                'order_id' => $order->order_id,
                'expected' => $expected,
                'reported' => SafepayService::paidAmount($payload),
            ]);

            return response()->json(['message' => 'Payment amount does not match the order.'], 422);
        }

        $reference = substr((string) (data_get($data, 'reference') ?? data_get($data, 'payment.reference')), 0, 50) ?: null;

        if (!$payments->markOrderPaid($order, $reference)) {
            return response()->json(['message' => 'Order was not updated.']);
        }

        return response()->json(['message' => 'Payment processed successfully.']);
    }

    public function cancel(
        Request $request,
        SafepayService $safepay
    ): RedirectResponse {
        $customToken = $request->session()->pull('safepay_custom_request');
        if ($customToken) {
            return redirect()->route('custom-cake.track', $customToken)
                ->with('error', 'Payment was cancelled. Your cake request is still saved, so you can pay the advance again.');
        }

        $orderId = (int) $request->session()->pull('safepay_order_id');

        if ($orderId > 0) {
            $safepay->releaseUnpaidOrder($orderId);
        }

        return redirect()->route('checkout')
            ->with('error', 'Payment was cancelled. Your cart is still saved, so you can try again.');
    }

    public function finish(Request $request): RedirectResponse
    {
        $status = $request->query('status');

        if ($status === 'paid') {
            $orderId = (int) $request->query('order');

            $request->session()->forget([
                'cart',
                'cake_designs',
                'safepay_order_id',
            ]);

            $request->session()->put('last_order_id', $orderId);

            return redirect()->route('order-confirmation')
                ->with('success', 'Payment received. Your order has been placed successfully!')
                ->with('order_id', $orderId);
        }

        if ($status === 'pending') {
            return redirect()->route('checkout')
                ->with('error', 'Your payment is being confirmed. Please check your order again shortly.');
        }

        return redirect()->route('checkout')
            ->with('error', 'We could not confirm your payment. If money was deducted, please contact us.');
    }

    private function customCakeAdvancePaid(
        CustomCakeRequest $customRequest,
        string $event,
        array $payload,
        array $data,
        SafepayPaymentService $payments
    ): JsonResponse {
        if ($customRequest->order_id) {
            return response()->json(['message' => 'Already processed.']);
        }

        if ($event !== 'payment.succeeded') {
            return response()->json(['message' => $event === 'payment.failed' ? 'Failed payment attempt recorded.' : 'Event ignored.']);
        }

        $advance = $customRequest->advanceDue();
        if ($advance === null || !SafepayService::amountMatches(SafepayService::paidAmount($payload), $advance)) {
            Log::error('Safepay advance does not match the custom cake quote.', [
                'request_id' => $customRequest->request_id,
                'expected' => $advance,
                'reported' => SafepayService::paidAmount($payload),
            ]);

            return response()->json(['message' => 'Payment amount does not match the quote.'], 422);
        }

        $reference = substr((string) (data_get($data, 'reference') ?? data_get($data, 'payment.reference')), 0, 50) ?: null;

        if ($payments->confirmCustomCakeAdvance($customRequest, $reference) === null) {
            return response()->json(['message' => 'Payment recorded, order needs manual review.'], 409);
        }

        return response()->json(['message' => 'Advance payment processed successfully.']);
    }

    private function toResult(
        string $status,
        int|string|null $orderId = null
    ): RedirectResponse {
        return redirect()->to(URL::signedRoute('safepay.result', array_filter([
            'status' => $status,
            'order' => $orderId,
        ])));
    }
}
