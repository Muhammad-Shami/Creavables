@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'ALMOST THERE',
    'heading' => 'Checkout',
    'subheading' => 'A few details and your sweet order is on its way.'
])

<main class="section-pad">
    <div class="container">
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Please correct the errors in the form below.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form action="{{ route('checkout.process') }}" method="POST" class="row g-4 needs-validation" novalidate>
            @csrf
            <div class="col-lg-7">
                <div class="form-panel">
                    <h2>Customer Information</h2>
                    <p class="text-muted mb-4">Please provide your delivery and contact details.</p>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="customer_name">Full Name <span class="text-danger">*</span></label>
                            <input id="customer_name" name="customer_name" class="form-control @error('customer_name') is-invalid @enderror" value="{{ old('customer_name', auth()->user()->name ?? '') }}" placeholder="Your full name" required>
                            @error('customer_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="customer_email">Email <span class="text-danger">*</span></label>
                            <input id="customer_email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="you@example.com" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="customer_phone">Phone Number <span class="text-danger">*</span></label>
                            <input id="customer_phone" name="phone" type="text" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', auth()->user()->phone ?? '') }}" placeholder="+92 3XX XXXXXXX" required>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="customer_address">Complete Delivery Address <span class="text-danger">*</span></label>
                            <textarea id="customer_address" name="address" class="form-control @error('address') is-invalid @enderror" rows="3" placeholder="House/Flat number, Street, Sector, Area..." required>{{ old('address') }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="customer_city">City <span class="text-danger">*</span></label>
                            <input id="customer_city" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', 'Islamabad') }}" placeholder="City name" required>
                            @error('city')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="customer_instructions">Additional Delivery Notes <small class="text-muted">(Optional)</small></label>
                            <input id="customer_instructions" name="instructions" class="form-control @error('instructions') is-invalid @enderror" value="{{ old('instructions') }}" placeholder="e.g. Ring bell, birthday candle...">
                            @error('instructions')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="summary-card">
                    <h2>Order Summary</h2>
                    <div class="order-items-preview mb-3">
                        @if(!empty($checkoutItems) && count($checkoutItems) > 0)
                            <div class="list-group list-group-flush mb-3">
                                @foreach($checkoutItems as $item)
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 bg-transparent border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            @if(!empty($item['image']))
                                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                                            @else
                                                <div class="rounded-2 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 40px; height: 40px;">
                                                    <i class="bi bi-cake2"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <h6 class="mb-0 text-dark small fw-semibold">{{ $item['name'] }}</h6>
                                                <small class="text-muted">{{ $item['quantity'] }} × Rs. {{ number_format($item['price'], 2) }}</small>
                                            </div>
                                        </div>
                                        <span class="fw-semibold small">Rs. {{ number_format($item['subtotal'], 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small">Your delicious dessert selection will be prepared freshly upon checkout.</p>
                        @endif
                    </div>

                    <div class="summary-line">
                        <span>Items Subtotal</span>
                        <strong>Rs. {{ number_format($subtotal ?? 1800, 2) }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Delivery</span>
                        <strong class="text-success">Free</strong>
                    </div>
                    <hr>
                    <div class="summary-line total">
                        <span>Total</span>
                        <strong>Rs. {{ number_format($subtotal ?? 1800, 2) }}</strong>
                    </div>

                    <h3 class="mt-4">Payment Method</h3>
                    <label class="payment-option border p-3 rounded-3 d-flex align-items-start gap-2 mb-2 bg-light">
                        <input type="radio" name="payment_method" value="Cash on Delivery" checked class="mt-1">
                        <span>
                            <strong>Cash on Delivery</strong>
                            <small class="d-block text-muted">Pay with cash or online transfer when your treats arrive at your doorstep.</small>
                        </span>
                    </label>

                    <button class="btn btn-primary-custom w-100 mt-4" type="submit">
                        <i class="bi bi-bag-check me-2"></i> Place Order Now
                    </button>
                    <p class="small text-muted mt-3 mb-0 text-center">
                        <i class="bi bi-lock me-1"></i> Secure checkout powered by Craveables.
                    </p>
                </div>
            </div>
        </form>
    </div>
</main>
@endsection
