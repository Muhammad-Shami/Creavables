@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">ORDER MANAGEMENT</span>
        <h1>Order #{{ $order->order_id }}</h1>
        <p>Placed on {{ \Illuminate\Support\Carbon::parse($order->order_date)->format('F d, Y \a\t h:i A') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.orders') }}" class="btn btn-outline-custom">
            <i class="bi bi-arrow-left me-1"></i> Back to Orders
        </a>
    </div>
</div>

<div class="row g-4">
    {{-- Left Column: Order Items & Delivery Info --}}
    <div class="col-lg-8">
        {{-- Ordered Items Table --}}
        <div class="admin-panel mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0">Ordered Delights</h2>
                <span class="badge bg-light text-dark border">{{ $order->details->count() }} Items</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Unit Price</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($order->details as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if($item->product && $item->product->image)
                                            <img src="{{ $item->product->image }}" alt="{{ $item->product->name }}" class="rounded-3 object-fit-cover" style="width: 50px; height: 50px;">
                                        @else
                                            <div class="rounded-3 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 50px; height: 50px;">
                                                <i class="bi bi-cake2"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <strong>{{ $item->product->name ?? 'Dessert Item' }}</strong>
                                            <small class="text-muted d-block">{{ $item->product->category->category_name ?? 'Dessert' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">Rs. {{ number_format((float)$item->unit_price, 2) }}</td>
                                <td class="text-center">
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1">× {{ $item->quantity }}</span>
                                </td>
                                <td class="text-end fw-semibold">Rs. {{ number_format((float)$item->subtotal, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No items found for this order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Customer & Delivery Details --}}
        <div class="admin-panel">
            <h2 class="mb-3">Customer & Delivery Information</h2>
            <div class="row g-3">
                <div class="col-sm-6">
                    <small class="text-muted d-block">Customer Name</small>
                    <strong class="text-dark">{{ $order->customer_name }}</strong>
                    @if($order->user)
                        <span class="badge bg-info-subtle text-info border ms-1">Registered Member</span>
                    @else
                        <span class="badge bg-light text-muted border ms-1">Guest Customer</span>
                    @endif
                </div>
                <div class="col-sm-6">
                    <small class="text-muted d-block">Phone Number</small>
                    <strong class="text-dark">{{ $order->phone }}</strong>
                </div>
                <div class="col-sm-6">
                    <small class="text-muted d-block">City</small>
                    <span>{{ $order->city ?? 'Not specified' }}</span>
                </div>
                <div class="col-sm-6">
                    <small class="text-muted d-block">Registered Account</small>
                    @if($order->user)
                        <a href="{{ route('admin.customers.show', $order->user->user_id) }}" class="text-link">
                            {{ $order->user->email }}
                        </a>
                    @else
                        <span class="text-muted">None (Guest Checkout)</span>
                    @endif
                </div>
                <div class="col-12">
                    <small class="text-muted d-block">Complete Address</small>
                    <p class="mb-0 bg-light p-3 rounded-3">{{ $order->address }}</p>
                </div>
                @if(!empty($order->instructions))
                    <div class="col-12">
                        <small class="text-muted d-block">Special Delivery Instructions</small>
                        <p class="mb-0 bg-warning-subtle text-dark p-3 rounded-3 border border-warning-subtle">
                            <i class="bi bi-info-circle me-1"></i> {{ $order->instructions }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right Column: Status Update & Summary --}}
    <div class="col-lg-4">
        {{-- Status Update Form --}}
        <div class="admin-panel mb-4">
            <h2 class="mb-3">Order Status</h2>
            <div class="mb-3">
                <span class="text-muted small d-block mb-1">Current Status:</span>
                <span class="status-pill status-{{ strtolower($order->status) }} fs-6 px-3 py-1">
                    {{ $order->status }}
                </span>
            </div>

            <form action="{{ route('admin.orders.update-status', $order->order_id) }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="order_status">Update Status</label>
                    <select id="order_status" name="status" class="form-select">
                        @foreach($statuses as $st)
                            <option value="{{ $st }}" {{ $order->status == $st ? 'selected' : '' }}>
                                {{ $st }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary-custom w-100">
                    <i class="bi bi-arrow-repeat me-1"></i> Update Status
                </button>
            </form>
        </div>

        {{-- Order Financial Summary --}}
        <div class="summary-card">
            <h3 class="mb-3">Financial Summary</h3>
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
                <strong class="text-primary-custom">Rs. {{ number_format($order->total, 2) }}</strong>
            </div>

            <hr class="my-3">

            <div class="summary-line">
                <span>Payment Method</span>
                <strong>{{ $order->payment_method ?? 'Cash on Delivery' }}</strong>
            </div>
            <div class="summary-line">
                <span>Payment Status</span>
                <span class="badge {{ $order->status === 'Delivered' ? 'bg-success' : 'bg-warning text-dark' }}">
                    {{ $order->status === 'Delivered' ? 'Paid' : 'Unpaid' }}
                </span>
            </div>

            <div class="d-grid gap-2 mt-4">
                <button onclick="window.print()" class="btn btn-light border btn-sm">
                    <i class="bi bi-printer me-1"></i> Print Invoice
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
