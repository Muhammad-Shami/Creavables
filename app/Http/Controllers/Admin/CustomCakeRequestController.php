<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomCakeRequest;
use App\Models\OrderStatusUpdate;
use App\Services\EmailNotifications;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
    public function sendQuote(Request $request, int $id, WhatsAppService $whatsApp): RedirectResponse
    {
        $validated = $request->validate(['final_price' => 'required|numeric|min:1|max:9999999']);

        $customRequest = CustomCakeRequest::findOrFail($id);
        if ($customRequest->order_id || $customRequest->status === 'Declined') {
            return back()->with('error', 'A price cannot be sent for this request.');
        }

        $customRequest->update(['final_price' => $validated['final_price'], 'status' => 'Awaiting Customer']);

        $advance = $validated['final_price'] * CustomCakeRequest::ADVANCE_PERCENT / 100;
        $details = config('services.whatsapp.advance_payment_details') ?: 'Our team will share the payment details with you.';
        $sent = $whatsApp->sendCakeUpdate($customRequest, 'your cake request is approved. Final price: Rs. ' . number_format((float) $validated['final_price'])
            . '. Please pay the ' . CustomCakeRequest::ADVANCE_PERCENT . '% advance of Rs. ' . number_format($advance) . ' to confirm your order. ' . $details);

        return back()->with($sent ? 'success' : 'error', $sent
            ? 'Price saved and sent on WhatsApp.'
            : 'Price saved, but no WhatsApp message was sent. Check the customer opted in and Brevo is set up.');
    }

    public function confirmOrder(Request $request, int $id, EmailNotifications $emails, WhatsAppService $whatsApp): RedirectResponse
    {
        $minimumAdvance = round((float) $request->input('final_price') * CustomCakeRequest::ADVANCE_PERCENT / 100, 2);

        $validated = $request->validate([
            'final_price' => 'required|numeric|min:1|max:9999999',
            'advance_amount' => 'required|numeric|lte:final_price|min:' . $minimumAdvance,
            'advance_received' => 'accepted',
        ], [
            'advance_amount.min' => 'The advance must be at least ' . CustomCakeRequest::ADVANCE_PERCENT . '% of the final price (Rs. ' . number_format($minimumAdvance, 2) . ').',
            'advance_received.accepted' => 'Confirm that the advance payment has actually been received before creating the order.',
        ]);

        try {
            $orderId = DB::transaction(function () use ($id, $validated) {
            $customRequest = CustomCakeRequest::where('request_id', $id)->lockForUpdate()->firstOrFail();
            if ($customRequest->order_id) {
                abort(409, 'This request already has an order.');
            }
            if ($customRequest->status === 'Declined') {
                abort(422, 'A declined request cannot be converted into an order.');
            }

            $customProduct = DB::table('products')->whereRaw('LOWER(name) = ?', ['customized cake'])->first();
            if (!$customProduct) {
                throw new \RuntimeException('The Customized Cake product is missing. Please restore it before confirming this request.');
            }

            $instructions = "CUSTOMIZED CAKE REQUEST #{$customRequest->request_id}\n"
                . "Flavour: {$customRequest->flavour}\nSize: {$customRequest->size}\n"
                . "Design: {$customRequest->design_description}\n"
                . 'Cake message: '.($customRequest->cake_message ?: 'None')."\n"
                . 'Special instructions: '.($customRequest->special_instructions ?: 'None')."\n"
                . 'Reference image: '.($customRequest->reference_image ? Storage::disk('public')->url($customRequest->reference_image) : 'Not provided')."\n"
                . 'Agreed advance received: Rs. '.number_format((float) $validated['advance_amount'], 2)."\n"
                . 'Remaining balance: Rs. '.number_format((float) $validated['final_price'] - (float) $validated['advance_amount'], 2);

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $customRequest->user_id,
                'customer_name' => $customRequest->customer_name,
                'phone' => $customRequest->phone,
                'email' => $customRequest->email,
                'address' => $customRequest->delivery_address,
                'city' => $customRequest->city,
                'instructions' => $instructions,
                'total' => $validated['final_price'],
                'payment_method' => 'Manual Advance + Balance Due',
                'payment_status' => (float) $validated['advance_amount'] >= (float) $validated['final_price'] ? 'Paid' : 'Unpaid',
                'status' => 'Confirmed',
                'order_date' => now(),
                'whatsapp_opt_in' => (bool) $customRequest->whatsapp_opt_in,
            ], 'order_id');

            OrderStatusUpdate::record($orderId, 'Confirmed');

            DB::table('order_details')->insert([
                'order_id' => $orderId,
                'product_id' => $customProduct->product_id,
                'quantity' => 1,
                'unit_price' => $validated['final_price'],
                'subtotal' => $validated['final_price'],
            ]);

            $customRequest->update([
                'status' => 'Confirmed',
                'final_price' => $validated['final_price'],
                'advance_amount' => $validated['advance_amount'],
                'advance_received' => true,
                'order_id' => $orderId,
            ]);

            return $orderId;
            });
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
