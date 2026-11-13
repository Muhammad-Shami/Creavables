
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'SWEET SUCCESS',
    'heading' => 'Order Confirmed!',
    'subheading' => 'Thank you for choosing Creavables.'
])

<main class="section-pad">
    <div class="container">

        <div class="text-center py-5">

            <div class="mb-4">
                <i
                    class="bi bi-check-circle-fill text-success"
                    style="font-size: 5rem;"
                ></i>
            </div>

            <h2>Your order has been placed successfully!</h2>

            <p class="text-muted mt-3">
                Thank you for shopping with Creavables.
                We have received your order and will process it soon.
            </p>

            @if(session('order_id'))
                <div class="summary-card mx-auto mt-4" style="max-width: 450px;">
                    <h3>Order Details</h3>

                    <p class="mb-2">
                        Order Number:
                        <strong>#{{ session('order_id') }}</strong>
                    </p>

                    <p class="mb-0">
                        Payment Method:
                        <strong>Cash on Delivery</strong>
                    </p>
                </div>
            @endif

            <a href="{{ route('shop') }}" class="btn btn-primary-custom mt-4">
                Continue Shopping
            </a>

        </div>

    </div>
</main>

@endsection
