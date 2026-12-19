<?php

namespace App\Http\Controllers;

use App\Models\CustomCakeRequest;
use App\Models\Order;
use App\Models\WhatsAppSubscriber;
use App\Services\EmailNotifications;
use App\Services\SafepayService;
use Illuminate\Support\Facades\Log;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomCakeController extends Controller
{
    public function create(): View
    {
        return view('pages.custom-cake', [
            'pageTitle' => 'Customize Your Cake',
            'options' => require app_path('Support/cake-designer.php'),
        ]);
    }

    public function store(Request $request, EmailNotifications $emails, WhatsAppService $whatsApp): RedirectResponse
    {
        $input = $request->all();
        $choices = '';

        // The page sends the designer choices; turn them into the request's flavour, size and notes.
        if ($request->filled('sponge')) {
            $options = require app_path('Support/cake-designer.php');
            $request->validate([
                'shape' => ['required', Rule::in(array_keys($options['shapes']))],
                'size' => ['required', Rule::in(array_keys($options['sizes']))],
                'tiers' => ['required', Rule::in(array_map('strval', array_keys($options['tiers'])))],
                'sponge' => ['required', Rule::in(array_keys($options['sponges']))],
                'frosting' => ['required', Rule::in(array_keys($options['frostings']))],
                'toppings' => ['nullable', 'array'],
                'toppings.*' => [Rule::in(array_keys($options['toppings']))],
                'message' => ['nullable', 'string', 'max:40'],
            ]);

            $input['flavour'] = $options['sponges'][$request->input('sponge')]['label'];
            $input['size'] = $options['sizes'][$request->input('size')]['label'];
            $input['cake_message'] = $request->input('message');

            $toppings = array_map(fn ($key) => $options['toppings'][$key]['label'], $request->input('toppings', []));
            $choices = 'Shape: ' . $options['shapes'][$request->input('shape')]['label']
                . ' · ' . $options['tiers'][$request->input('tiers')]['label']
                . ' · ' . $options['frostings'][$request->input('frosting')]['label'] . ' frosting'
                . ' · Toppings: ' . ($toppings ? implode(', ', $toppings) : 'None') . "\n";
        }

        $validated = Validator::make($input, [
            'customer_name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:30', 'regex:/^(\+92|0)[ -]?3\d{2}[ -]?\d{7}$/'],
            'email' => 'required|email|max:150',
            'delivery_address' => 'required|string|max:2000',
            'city' => 'nullable|string|max:100',
            'flavour' => 'required|string|max:100',
            'size' => 'required|string|max:50',
            'design_description' => 'required|string|max:3000',
            'cake_message' => 'nullable|string|max:150',
            'reference_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'special_instructions' => 'nullable|string|max:2000',
            'preferred_date' => 'nullable|date|after_or_equal:today',
            'advance_agreed' => 'accepted',
            'whatsapp_opt_in' => 'nullable|boolean',
            ...WhatsAppSubscriber::rules(),
        ], [
            'email.required' => 'Please enter your email address. We send your cake price and advance payment link there.',
            'email.email' => 'Please enter a valid email address, like name@example.com.',
            'reference_image.max' => 'The reference image must be 2 MB or smaller.',
            'reference_image.uploaded' => 'The reference image could not be uploaded. Please choose a file of 2 MB or smaller.',
            'phone.regex' => 'Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567).',
            'advance_agreed.accepted' => 'Please tick the box to agree to the ' . CustomCakeRequest::ADVANCE_PERCENT . '% advance payment before sending your request.',
        ])->validate();

        unset($validated['advance_agreed'], $validated['whatsapp_opt_in'], $validated['marketing_opt_in'], $validated['birthday'], $validated['anniversary']);

        $validated['design_description'] = $choices . $validated['design_description'];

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

        if ($request->boolean('whatsapp_opt_in')) {
            rescue(fn () => $customRequest->forceFill(['whatsapp_opt_in' => true])->save());
            $whatsApp->sendCakeUpdate($customRequest, 'we have received your custom cake request. Our team will review it and contact you.');
        }
        WhatsAppSubscriber::subscribeFrom($request);

        return redirect()->route('custom-cake.track', $customRequest->token)
            ->with('success', 'Your customization request has been received. Our team will contact you to discuss the design, price and advance payment.');
    }

    // Pay the 30% advance online; the order is created only when Safepay confirms the payment.
    public function payAdvance(Request $request, string $token, SafepayService $safepay): RedirectResponse
    {
        $customRequest = CustomCakeRequest::where('token', $token)->firstOrFail();

        if (!$customRequest->awaitingAdvance()) {
            return redirect()->route('custom-cake.track', $token)
                ->with('error', 'This request is not waiting for an advance payment.');
        }

        $advance = $customRequest->advanceDue();

        try {
            // Safepay accepts only an order_id metadata key; the payment is matched by its tracker.
            $tracker = $safepay->createTracker($advance, 0, [
                'order_id' => 'CAKE-REQUEST-' . $customRequest->request_id,
            ]);
            $authToken = $safepay->createAuthToken();
        } catch (\Throwable $exception) {
            Log::error('Safepay advance checkout could not start.', [
                'request_id' => $customRequest->request_id,
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('custom-cake.track', $token)
                ->with('error', 'Online payment is not available right now. Please try again in a moment.');
        }

        $customRequest->forceFill(['safepay_tracker' => $tracker])->save();
        $request->session()->put('safepay_custom_request', $token);

        return redirect()->away($safepay->checkoutUrl($tracker, $authToken, route('safepay.complete'), route('safepay.cancel')));
    }

    public function track(string $token, \App\Services\SafepayPaymentService $payments): View
    {
        $customRequest = CustomCakeRequest::where('token', $token)->firstOrFail();

        // An advance paid online is picked up here too, in case Safepay's webhook could not reach the site.
        if ($payments->syncCustomCake($customRequest)) {
            $customRequest->refresh();
            session()->now('success', 'Advance payment received. Your custom cake order is confirmed!');
        }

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
