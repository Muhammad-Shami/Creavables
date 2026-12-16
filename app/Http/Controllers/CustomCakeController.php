<?php

namespace App\Http\Controllers;

use App\Models\CustomCakeRequest;
use App\Models\Order;
use App\Services\EmailNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomCakeController extends Controller
{
    public function create(): View
    {
        return view('pages.custom-cake', ['pageTitle' => 'Customize Your Cake']);
    }

    public function store(Request $request, EmailNotifications $emails): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:150',
            'delivery_address' => 'required|string|max:2000',
            'city' => 'nullable|string|max:100',
            'flavour' => 'required|string|max:100',
            'size' => 'required|string|max:50',
            'design_description' => 'required|string|max:3000',
            'cake_message' => 'nullable|string|max:150',
            'reference_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'special_instructions' => 'nullable|string|max:2000',
            'preferred_date' => 'nullable|date|after_or_equal:today',
        ]);

        if ($request->hasFile('reference_image')) {
            $validated['reference_image'] = $request->file('reference_image')
                ->store('custom-cake-references', 'public');
        }

        $validated['token'] = (string) Str::uuid();
        $validated['user_id'] = Auth::check() && Auth::user()->isCustomer() ? Auth::id() : null;
        $validated['status'] = 'New';

        $customRequest = CustomCakeRequest::create($validated);

        $emails->customCakeRequestReceived($customRequest);
        $emails->adminNewCustomCakeRequest($customRequest);

        return redirect()->route('custom-cake.track', $customRequest->token)
            ->with('success', 'Your customization request has been received. Our team will contact you to discuss the design, price and advance payment.');
    }

    public function track(string $token): View
    {
        $customRequest = CustomCakeRequest::where('token', $token)->firstOrFail();

        // Once confirmed, the request becomes a normal order and uses the same order tracking.
        $order = $customRequest->order_id ? Order::find($customRequest->order_id) : null;

        return view('pages.custom-cake-track', [
            'pageTitle' => 'Customization Request',
            'customRequest' => $customRequest,
            'order' => $order,
            'statusUpdates' => $order ? $order->statusUpdates()->orderBy('update_id')->get() : collect(),
        ]);
    }
}
