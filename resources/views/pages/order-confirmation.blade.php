@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => $order ? 'SWEET SUCCESS' : 'YOUR ORDER',
    'heading' => $order ? 'Order Confirmed!' : 'Order Details',
    'subheading' => $order ? 'Thank you for choosing Craveable.' : 'Review the details of your latest order.'
])

<main class="section-pad">
    <div class="container">
        @if($order)
            <div class="order-confirmation-card mx-auto" style="max-width: 900px;">
                <div class="text-center mb-4">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;" aria-hidden="true"></i>
                    <h2 class="mt-3">Your order has been placed!</h2>
                    <p class="text-muted">We have received your order and will process it soon.</p>
                </div>

                <div class="row g-3 order-meta-grid mb-4">
                    <div class="col-6 col-lg-3"><span>Order number</span><strong>#{{ $order->order_id }}</strong></div>
                    <div class="col-6 col-lg-3"><span>Order status</span><strong>{{ $order->status }}</strong></div>
                    <div class="col-6 col-lg-3"><span>Payment</span><strong>{{ $order->payment_method }}</strong></div>
                    <div class="col-6 col-lg-3"><span>Order date</span><strong>{{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}</strong></div>
                </div>

                @include('components.advance-payment-summary')

                <section class="summary-card mb-4">
                    <h3>Order tracking</h3>
                    @include('components.order-tracking')
                    @if($order->whatsapp_opt_in ?? false)
                        <p class="small text-muted mt-2 mb-0"><i class="bi bi-whatsapp text-success me-1"></i>We will send updates about this order on WhatsApp.</p>
                    @endif
                    @if(!empty($order->email))
                        <p class="small text-muted mt-2 mb-0"><i class="bi bi-envelope text-primary me-1"></i>A confirmation has been emailed to {{ $order->email }}. We will email you when the status changes.</p>
                    @endif
                </section>

                <section class="summary-card mb-4">
                    <h3>Items in your order</h3>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                                @forelse($orderItems as $item)
                                    <tr>
                                        <td>{{ $item->product_name ?? 'Dessert' }} @if($item->option_name)<small class="text-muted">{{ $item->option_name }}</small>@endif @if($item->custom_details)<small class="d-block text-muted">{{ $item->custom_details }}</small>@endif</td>
                                        <td>Rs. {{ number_format((float) $item->unit_price, 2) }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td class="text-end">Rs. {{ number_format((float) $item->subtotal, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">Order items are unavailable.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr><th colspan="3">Order total</th><th class="text-end">Rs. {{ number_format((float) $order->total, 2) }}</th></tr></tfoot>
                        </table>
                    </div>
                </section>

                <section class="summary-card">
                    <h3>Delivery details</h3>
                    <p class="mb-1"><strong>{{ $order->customer_name }}</strong> · {{ $order->phone }}</p>
                    <p class="mb-1">{{ $order->address }}@if($order->city), {{ $order->city }}@endif</p>
                    @if($order->instructions)<p class="mb-0 text-muted">Note: {{ $order->instructions }}</p>@endif
                </section>

                <div class="d-flex justify-content-center gap-2 flex-wrap mt-4">
                    <a href="{{ route('shop') }}" class="btn btn-primary-custom">Continue Shopping</a>
                    @if(auth()->check() && (int) auth()->user()->user_id === (int) $order->user_id)
                        <a href="{{ route('my-orders.details', $order->order_id) }}" class="btn btn-outline-custom">View in My Orders</a>
                    @endif
                </div>
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-receipt text-muted" style="font-size: 3rem;" aria-hidden="true"></i>
                <h2 class="mt-3">No recent order to display</h2>
                <p class="text-muted">Once you place an order, its products and totals will appear here.</p>
                <a href="{{ route('shop') }}" class="btn btn-primary-custom mt-2">Explore Desserts</a>
            </div>
        @endif
    </div>
</main>

@endsection
