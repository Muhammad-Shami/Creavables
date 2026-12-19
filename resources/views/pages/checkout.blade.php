@extends('layouts.app')

@section('content')

@include('components.page-hero', [
'eyebrow' => 'ALMOST THERE',
'heading' => 'Checkout',
'subheading' => 'A few details and your sweet order is on its way.'
])

<main class="section-pad">
    <div class="container">

        @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @php
            use App\Services\PhoneVerificationService as Phones;
            $percent = \App\Models\Order::ADVANCE_PERCENT;
        @endphp

        {{-- Every order needs a verified mobile number. Guests verify it here with an SMS code. --}}
        @if($phoneVerificationOn && !$customer)
        <div class="form-panel mb-4" id="phone-verification">
            <h2>1. Verify Your Mobile Number</h2>
            @if($verifiedPhone)
                <p class="mb-2"><i class="bi bi-patch-check-fill text-success"></i> <strong>{{ Phones::display($verifiedPhone) }}</strong> is verified for this order.</p>
                <details>
                    <summary class="small">Use a different number</summary>
                    @include('components.phone-code-form', ['phone' => null, 'pending' => null])
                </details>
            @else
                <p class="text-muted mb-3">We send a {{ Phones::CODE_LENGTH }}-digit code by SMS to confirm your number before you can place the order.</p>
                @include('components.phone-code-form', ['phone' => null, 'pending' => $pendingPhone])
            @endif
        </div>
        @endif

        <form
            action="{{ route('checkout.place') }}"
            method="POST"
            class="row g-4">
            @csrf

            <div class="col-lg-7">

                <div class="form-panel">
                    <h2>Customer Information</h2>

                    <div class="row g-3">

                        <div class="col-12">
                            <label class="form-label">Full Name</label>
                            <input
                                type="text"
                                name="customer_name"
                                class="form-control"
                                value="{{ old('customer_name') }}"
                                required
                                maxlength="120"
                                placeholder="Your full name">
                        </div>

                        <div class="col-md-6">
                            @if($phoneVerificationOn)
                            <label class="form-label" for="checkoutPhone">Phone Number
                                @if($verifiedPhone)<span class="badge bg-success ms-1">Verified</span>@endif
                            </label>
                            <input
                                id="checkoutPhone"
                                type="tel"
                                name="phone"
                                class="form-control @error('phone') is-invalid @enderror"
                                value="{{ $verifiedPhone ? Phones::display($verifiedPhone) : '' }}"
                                readonly
                                required
                                placeholder="Verify your number above first">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if($customer)
                                <small class="text-muted">Your verified account number. <a href="{{ route('my-account') }}">Change it in My Account</a>.</small>
                            @endif
                            @else
                            <label class="form-label" for="checkoutPhone">Phone Number</label>
                            <input
                                id="checkoutPhone"
                                type="tel"
                                name="phone"
                                class="form-control @error('phone') is-invalid @enderror"
                                value="{{ old('phone', $customer ? Phones::display($customer->phone) : '') }}"
                                required
                                maxlength="30"
                                placeholder="03XX XXXXXXX"
                                pattern="(\+92|0)[ \-]?3[0-9]{2}[ \-]?[0-9]{7}" title="Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567).">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email Address <small class="text-muted">(for order updates)</small></label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                value="{{ old('email', auth()->user()?->email) }}"
                                maxlength="150"
                                placeholder="you@example.com">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">City</label>
                            <input
                                type="text"
                                name="city"
                                class="form-control"
                                value="{{ old('city') }}"
                                maxlength="100"
                                placeholder="Your city">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Complete Address</label>
                            <textarea
                                name="address"
                                class="form-control"
                                rows="3"
                                required
                                placeholder="House, street, area...">{{ old('address') }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Additional Instructions</label>
                            <textarea
                                name="instructions"
                                class="form-control"
                                rows="2"
                                placeholder="Optional delivery instructions">{{ old('instructions') }}</textarea>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="whatsapp_opt_in" id="whatsapp_opt_in" value="1" @checked(old('whatsapp_opt_in'))>
                                <label class="form-check-label" for="whatsapp_opt_in">
                                    <i class="bi bi-whatsapp text-success"></i> Send my order confirmation and delivery updates on WhatsApp to the phone number above
                                </label>
                            </div>
                            @include('components.whatsapp-offers')
                        </div>

                    </div>
                </div>

            </div>

            <div class="col-lg-5">

                <div class="summary-card">

                    <h2>Order Summary</h2>

                    @foreach($products as $product)

                    <div class="summary-line checkout-order-line" data-checkout-row data-unit-price="{{ $product->price }}" @if($product->design_key) data-custom-cake @endif>
                        <span>{{ $product->name }} @if($product->option_name)<small class="text-muted">{{ $product->option_name }}</small>@endif @if($product->custom_details)<small class="d-block text-muted">{{ $product->custom_details }}</small>@endif</span>
                        <div class="checkout-quantity-control">
                            <label class="visually-hidden" for="checkout-quantity-{{ $loop->index }}">Quantity for {{ $product->name }}</label>
                            <input
                                id="checkout-quantity-{{ $loop->index }}"
                                class="form-control form-control-sm"
                                type="number"
                                name="quantities[{{ $product->line_key }}]"
                                value="{{ $product->quantity }}"
                                min="1"
                                max="99"
                                data-checkout-quantity
                                required>
                            <strong data-checkout-subtotal>Rs. {{ number_format((float) $product->subtotal, 2) }}</strong>
                        </div>
                    </div>

                    @endforeach

                    <hr>

                    <div class="summary-line">
                        <strong>Total</strong>

                        <strong data-checkout-total>
                            Rs. {{ number_format((float) $total, 2) }}
                        </strong>
                    </div>

                    <hr>

                    @if($customCakeTotal > 0)
                        <div class="advance-summary rounded p-3 mt-3" style="background:#fff6ef" data-advance-percent="{{ $percent }}">
                            <h3 class="h6 mb-2"><i class="bi bi-cake2"></i> Custom cake payment</h3>
                            <div class="summary-line small"><span>Custom cake total</span><strong data-cake-total>Rs. {{ number_format($customCakeTotal, 2) }}</strong></div>
                            <div class="summary-line small"><span>{{ $percent }}% advance (pay now online)</span><strong data-cake-advance>Rs. {{ number_format($advance, 2) }}</strong></div>
                            <div class="summary-line small"><span>Remaining {{ 100 - $percent }}% of the cake (pay later)</span><strong data-cake-remaining>Rs. {{ number_format($customCakeTotal - $advance, 2) }}</strong></div>
                            @if($total - $customCakeTotal > 0)
                                <div class="summary-line small"><span>Other items (pay later)</span><strong data-other-total>Rs. {{ number_format($total - $customCakeTotal, 2) }}</strong></div>
                            @endif
                            <hr class="my-2">
                            <div class="summary-line"><strong>Pay now</strong><strong data-pay-now>Rs. {{ number_format($advance, 2) }}</strong></div>
                            <div class="summary-line small text-muted"><span>Pay on delivery</span><span data-pay-later>Rs. {{ number_format($total - $advance, 2) }}</span></div>
                            <small class="text-muted d-block mt-2">Custom cakes are made to order, so your order is confirmed only after the {{ $percent }}% advance is paid successfully.</small>
                        </div>
                    @endif

                    <h3 class="mt-4">Payment Method</h3>
                    @error('payment_method')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror

                    @if($customCakeTotal <= 0)
                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="Cash on Delivery"
                            @checked(old('payment_method', 'Cash on Delivery') === 'Cash on Delivery')>

                        <span>
                            <strong>Cash on Delivery</strong>
                            <small>Pay when your order arrives.</small>
                        </span>
                    </label>
                    @endif
                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="Safepay"
                            @checked($customCakeTotal > 0 || old('payment_method') === 'Safepay')>

                        <span>
                            <strong>Pay Online (Safepay)</strong>
                            <small>
                                @if($customCakeTotal > 0)
                                    Pay the {{ $percent }}% advance by card or wallet now. The rest is paid on delivery.
                                @else
                                    Pay by card or wallet.
                                @endif
                            </small>
                        </span>
                    </label>
                    @unless($verifiedPhone || !$phoneVerificationOn)
                        <div class="alert alert-warning py-2 small mt-3 mb-0">Verify your mobile number above before placing the order.</div>
                    @endunless
                    <button
                        class="btn btn-primary-custom w-100 mt-4"
                        type="submit"
                        @disabled($phoneVerificationOn && !$verifiedPhone)>
                        {{ $customCakeTotal > 0 ? 'Pay Advance & Place Order' : 'Place Order' }}
                    </button>

                </div>

            </div>

        </form>

    </div>
</main>

@endsection