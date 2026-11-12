@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'SWEET SUCCESS',
    'heading' => 'Order Confirmation',
    'subheading' => 'Thank you for choosing Craveables! Your treats are being handcrafted.'
])

<main class="section-pad">
    <div class="container">
        @if(!empty($errorMessage))
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="auth-card text-center p-5">
                        <div class="text-danger mb-3" style="font-size: 3rem;">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h2>Order Access Notice</h2>
                        <p class="text-muted mt-2">{{ $errorMessage }}</p>
                        <div class="d-flex justify-content-center gap-3 mt-4">
                            <a href="{{ route('shop') }}" class="btn btn-primary-custom">Browse Desserts</a>
                            <a href="{{ route('home') }}" class="btn btn-outline-custom">Back to Home</a>
                        </div>
                    </div>
                </div>
            </div>
        @elseif($order)
            <div class="row g-4">
                {{-- Order Success Header --}}
                <div class="col-12">
                    <div class="alert alert-success d-flex align-items-center gap-3 p-4 rounded-4 shadow-sm" role="alert">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; font-size: 24px;">
                            <i class="bi bi-check-lg"></i>
                        </div>
                        <div>
                            <h4 class="alert-heading mb-1 fw-bold">Order Received & Confirmed!</h4>
                            <p class="mb-0 text-muted">A confirmation for Order <strong>#{{ $order->order_id }}</strong> has been recorded. Our pastry chefs are preparing your delights with love.</p>
                        </div>
                    </div>
                </div>

                {{-- Left Column: Order Items & Delivery Info --}}
                <div class="col-lg-8">
                    {{-- Order Items Table --}}
                    <div class="admin-panel mb-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h3 class="mb-0">Ordered Items</h3>
                            <span class="badge bg-light text-dark border">{{ $order->details->count() }} {{ \Illuminate\Support\Str::plural('item', $order->details->count()) }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-center">Price</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($order->details as $item)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    @if($item->product && $item->product->image)
                                                        <img src="{{ $item->product->image }}" alt="{{ $item->product->name }}" class="rounded-3 object-fit-cover" style="width: 52px; height: 52px;">
                                                    @else
                                                        <div class="rounded-3 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 52px; height: 52px;">
                                                            <i class="bi bi-cake2"></i>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <strong class="d-block text-dark">{{ $item->product->name ?? 'Dessert Delight' }}</strong>
                                                        <small class="text-muted">{{ $item->product->category->category_name ?? 'Dessert' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                            <td class="text-center"><span class="badge bg-secondary-subtle text-secondary px-2 py-1">× {{ $item->quantity }}</span></td>
                                            <td class="text-end fw-semibold">Rs. {{ number_format($item->subtotal, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">No items recorded for this order.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Customer & Delivery Details --}}
                    <div class="admin-panel">
                        <h3 class="mb-3">Delivery Information</h3>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Recipient Name</small>
                                <strong>{{ $order->customer_name }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Contact Phone</small>
                                <strong>{{ $order->phone }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Delivery Address</small>
                                <span>{{ $order->address }}</span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block">City</small>
                                <span>{{ $order->city ?? 'Not specified' }}</span>
                            </div>
                            @if(!empty($order->instructions))
                                <div class="col-12 mt-2">
                                    <small class="text-muted d-block">Special Instructions</small>
                                    <p class="mb-0 fst-italic text-secondary bg-light p-2 rounded">{{ $order->instructions }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Right Column: Order Meta & Summary --}}
                <div class="col-lg-4">
                    <div class="summary-card mb-4">
                        <h3 class="mb-3">Order Overview</h3>
                        <div class="summary-line">
                            <span>Order Number</span>
                            <strong>#{{ $order->order_id }}</strong>
                        </div>
                        <div class="summary-line">
                            <span>Placed On</span>
                            <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}</small>
                        </div>
                        <div class="summary-line">
                            <span>Order Status</span>
                            <span class="status-pill status-{{ strtolower($order->status) }}">{{ $order->status }}</span>
                        </div>
                        <div class="summary-line">
                            <span>Payment Method</span>
                            <strong>{{ $order->payment_method ?? 'Cash on Delivery' }}</strong>
                        </div>
                        <div class="summary-line">
                            <span>Payment Status</span>
                            <span class="badge {{ $order->status === 'Delivered' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $order->status === 'Delivered' ? 'Paid on Delivery' : 'Pay on Delivery' }}
                            </span>
                        </div>

                        <hr class="my-3">

                        <div class="summary-line">
                            <span>Items Subtotal</span>
                            <span>Rs. {{ number_format($order->details->sum('subtotal') ?: $order->total, 2) }}</span>
                        </div>
                        <div class="summary-line">
                            <span>Delivery Charges</span>
                            <span class="text-success fw-semibold">Free Delivery</span>
                        </div>
                        <hr class="my-3">
                        <div class="summary-line total">
                            <span>Total Amount</span>
                            <strong class="text-primary-custom" style="font-size: 1.3rem;">Rs. {{ number_format($order->total, 2) }}</strong>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <a href="{{ route('shop') }}" class="btn btn-primary-custom">
                                <i class="bi bi-cart-plus me-2"></i> Continue Shopping
                            </a>
                            <a href="{{ route('my-orders') }}" class="btn btn-outline-custom">
                                <i class="bi bi-receipt me-2"></i> View My Orders
                            </a>
                            <button onclick="window.print()" class="btn btn-light border btn-sm">
                                <i class="bi bi-printer me-2"></i> Print Order Receipt
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="auth-card text-center p-5">
                        <div class="empty-icon text-muted mb-3" style="font-size: 3rem;">
                            <i class="bi bi-bag-check"></i>
                        </div>
                        <h2>No Order Selected</h2>
                        <p class="text-muted mt-2">You haven't placed an order recently or no order was specified.</p>
                        <div class="d-flex justify-content-center gap-3 mt-4">
                            <a href="{{ route('shop') }}" class="btn btn-primary-custom">Explore Our Desserts</a>
                            <a href="{{ route('home') }}" class="btn btn-outline-custom">Back to Home</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</main>
@endsection
