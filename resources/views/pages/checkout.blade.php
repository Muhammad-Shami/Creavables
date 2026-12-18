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
                            <label class="form-label">Phone Number</label>
                            <input
                                type="tel"
                                name="phone"
                                class="form-control"
                                value="{{ old('phone') }}"
                                required
                                maxlength="30"
                                placeholder="+92 3XX XXXXXXX"
                                pattern="(\+92|0)[ \-]?3[0-9]{2}[ \-]?[0-9]{7}" title="Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567).">
                            <div class="invalid-feedback">Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567).</div>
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

                    <div class="summary-line checkout-order-line" data-checkout-row data-unit-price="{{ $product->price }}">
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

                    <h3 class="mt-4">Payment Method</h3>

                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="Cash on Delivery"
                            checked>

                        <span>
                            <strong>Cash on Delivery</strong>
                            <small>Pay when your order arrives.</small>
                        </span>
                    </label>
                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="Safepay">

                        <span>
                            <strong>Pay Online (Safepay)</strong>
                            <small>Pay by card or wallet. Test mode only.</small>
                        </span>
                    </label>
                    <button
                        class="btn btn-primary-custom w-100 mt-4"
                        type="submit">
                        Place Order
                    </button>

                </div>

            </div>

        </form>

    </div>
</main>

@endsection