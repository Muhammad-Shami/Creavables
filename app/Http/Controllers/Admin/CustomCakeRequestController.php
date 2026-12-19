<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomCakeRequest;
use App\Models\Order;
use App\Services\CustomCakeOrderService;
use App\Models\OrderStatusUpdate;
use App\Services\EmailNotifications;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomCakeRequestController extends Controller
{
    public function index(): View
    {
        $requests = DB::table('custom_cake_requests')
            ->leftJoin('orders', 'custom_cake_requests.order_id', '=', 'orders.order_id')
            ->select(
                'custom_cake_requests.*',
                'orders.status as order_status'
            )
            ->orderByDesc('custom_cake_requests.created_at')
            ->paginate(15);

        return view('admin.custom-cake-requests', [
            'adminTitle' => 'Customized Cake Requests',
            'requests' => $requests,
        ]);
    }

    public function show(int $id): View
    {
        $customRequest = CustomCakeRequest::findOrFail($id);

        $orderStatus = null;

        if ($customRequest->order_id) {
            $orderStatus = DB::table('orders')
                ->where('order_id', $customRequest->order_id)
                ->value('status');
        }

        return view('admin.custom-cake-request-details', [
            'adminTitle' => 'Customized Cake Request',
            'customRequest' => $customRequest,
            'orderStatus' => $orderStatus,
        ]);
    }

    public function updateStatus(Request $request, int $id, WhatsAppService $whatsApp): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:New,Contacted,Awaiting Customer,Declined',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $customRequest = CustomCakeRequest::findOrFail($id);
        if ($customRequest->order_id) {
            return back()->with('error', 'This request has already been converted into an order.');
        }

        $justDeclined = $validated['status'] === 'Declined' && $customRequest->status !== 'Declined';
        $customRequest->update($validated);

        if ($justDeclined) {
            $whatsApp->sendCakeUpdate($customRequest, 'we are sorry, we are unable to accept this cake request. Please contact us to discuss other options.');
        }

        return back()->with('success', 'Request updated successfully.');
    }

    // Approves the request and sends the customer the final price and advance details.
    public function sendQuote(Request $request, int $id, WhatsAppService $whatsApp, EmailNotifications $emails): RedirectResponse
    {
        $validated = $request->validate(['final_price' => 'required|numeric|min:1|max:9999999']);

        $customRequest = CustomCakeRequest::findOrFail($id);
        if ($customRequest->order_id || $customRequest->status === 'Declined') {
            return back()->with('error', 'A price cannot be sent for this request.');
        }

        // A new price makes any earlier online payment link invalid.
        $customRequest->update(['final_price' => $validated['final_price'], 'status' => 'Awaiting Customer', 'safepay_tracker' => null]);

        $advance = Order::advanceFor((float) $validated['final_price']);
        $details = config('services.whatsapp.advance_payment_details') ?: 'Our team will share the payment details with you.';
        $sent = $whatsApp->sendCakeUpdate($customRequest, 'your cake request is approved. Final price: Rs. ' . number_format((float) $validated['final_price'])
            . '. Please pay the ' . CustomCakeRequest::ADVANCE_PERCENT . '% advance of Rs. ' . number_format($advance) . ' to confirm your order. Pay online here: ' . route('custom-cake.track', $customRequest->token) . ' ' . $details);

        $emailed = $emails->customCakeQuote($customRequest->fresh());

        $channels = array_keys(array_filter(['email' => $emailed, 'WhatsApp' => $sent]));

        return back()->with($channels ? 'success' : 'error', $channels
            ? 'Price saved and sent to the customer by ' . implode(' and ', $channels) . '.'
            : 'Price saved, but the customer could not be notified (no email address, and no WhatsApp opt-in). They can still see the price and pay on their request page.');
    }

    public function confirmOrder(Request $request, int $id, EmailNotifications $emails, WhatsAppService $whatsApp, CustomCakeOrderService $orders): RedirectResponse
    {
        $minimumAdvance = Order::advanceFor((float) $request->input('final_price'));

        $validated = $request->validate([
            'final_price' => 'required|numeric|min:1|max:9999999',
            'advance_amount' => 'required|numeric|lte:final_price|min:' . $minimumAdvance,
            'advance_received' => 'accepted',
        ], [
            'advance_amount.min' => 'The advance must be at least ' . CustomCakeRequest::ADVANCE_PERCENT . '% of the final price (Rs. ' . number_format($minimumAdvance, 2) . ').',
            'advance_received.accepted' => 'Confirm that the advance payment has actually been received before creating the order.',
        ]);

        try {
            $orderId = $orders->convert($id, (float) $validated['final_price'], (float) $validated['advance_amount'], 'Manual Advance + Balance Due');
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $emails->customCakeRequestApproved(CustomCakeRequest::findOrFail($id), $orderId);

        if ((float) $validated['advance_amount'] > 0) {
            $emails->adminPaymentReceived($orderId, (float) $validated['advance_amount'], 'Advance payment for customized cake order.');
        }

        $whatsApp->sendCakeUpdate(CustomCakeRequest::findOrFail($id), 'we have received your advance payment of Rs. '
            . number_format((float) $validated['advance_amount']) . ". Your order #{$orderId} is confirmed.");

        return redirect()->route('admin.order-details', $orderId)
            ->with('success', 'Customized cake order confirmed and added to the existing Orders system.');
    }
}
