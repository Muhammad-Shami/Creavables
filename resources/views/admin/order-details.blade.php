@extends('layouts.admin')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CUSTOMER ACTIVITY</span>
        <h1>Order #{{ $order->order_id }}</h1>
        <p>Complete order and customer information.</p>
    </div>

    <a href="{{ route('admin.orders') }}" class="btn btn-outline-secondary">
        Back to Orders
    </a>
</div>

<div class="admin-panel mb-4">
    <h5 class="mb-3">Customer Information</h5>

    <div class="row g-3">
        <div class="col-md-6">
            <strong>Customer Name:</strong>
            <p>{{ $order->customer_name }}</p>
        </div>

        <div class="col-md-6">
            <strong>Phone:</strong>
            <p>{{ $order->phone }}</p>
        </div>

        <div class="col-md-6">
            <strong>City:</strong>
            <p>{{ $order->city ?? 'Not provided' }}</p>
        </div>

        <div class="col-md-6">
            <strong>Payment Method:</strong>
            <p>{{ $order->payment_method }}</p>
        </div>

        <div class="col-md-6">
            <strong>Email:</strong>
            <p>{{ $order->email ?: 'Not provided' }}</p>
        </div>

        <div class="col-12">
            <strong>Address:</strong>
            <p>{{ $order->address }}</p>
        </div>

        <div class="col-12">
            <strong>Special Instructions:</strong>
            <p>{{ $order->instructions ?: 'None' }}</p>
        </div>
    </div>
</div>

{{-- Advance + balance for custom cake orders --}}
@php
    $advanceStatus = \App\Models\Order::advanceStatus($order);
@endphp
@if ($advanceStatus !== null)
    @php
        $advance = (float) $order->advance_amount;
        $balance = \App\Models\Order::balanceDue($order);
        $balanceTotal = max(0, (float) ($order->balance_amount ?? ((float) $order->total - $advance)));
    @endphp
    <div class="admin-panel mb-4">
        <h5 class="mb-3">Payment ({{ \App\Models\Order::ADVANCE_PERCENT }}% advance + balance)</h5>

        <div class="row g-3">
            <div class="col-md-3">
                <strong>Order Total:</strong>
                <p class="mb-0">Rs. {{ number_format($order->total, 2) }}</p>
            </div>

            <div class="col-md-3">
                <strong>Advance ({{ \App\Models\Order::ADVANCE_PERCENT }}%):</strong>
                <p class="mb-0">Rs. {{ number_format($advance, 2) }}
                    <span class="badge {{ $advanceStatus === 'Paid' ? 'bg-success' : ($advanceStatus === 'Failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $advanceStatus }}</span>
                </p>
                @if ($order->advance_paid_at)
                    <small class="text-muted">{{ \Carbon\Carbon::parse($order->advance_paid_at)->format('d M Y, h:i A') }}</small>
                @endif
            </div>

            <div class="col-md-3">
                <strong>Remaining Balance:</strong>
                <p class="mb-0">Rs. {{ number_format($balanceTotal, 2) }}
                    <span class="badge {{ $order->balance_paid_at ? 'bg-success' : 'bg-warning text-dark' }}">{{ $order->balance_paid_at ? 'Paid' : 'Due' }}</span>
                </p>
            </div>

            <div class="col-md-3">
                <strong>Still to Collect:</strong>
                <p class="mb-0">Rs. {{ number_format($balance, 2) }}</p>
            </div>

            @if ($advanceStatus === 'Awaiting Payment')
                <div class="col-12">
                    <div class="alert alert-warning mb-0 small">
                        The customer has not paid the advance yet. This order cannot be confirmed until the advance is paid.
                    </div>
                </div>
            @elseif ($advanceStatus === 'Paid' && $balance > 0 && $order->status !== 'Cancelled')
                <div class="col-12">
                    <form
                        action="{{ route('admin.mark-balance-paid', $order->order_id) }}"
                        method="POST"
                        onsubmit="return confirm('Have you actually received the remaining Rs. {{ number_format($balance, 2) }}? Mark payment as completed?');"
                    >
                        @csrf

                        <button type="submit" class="btn btn-primary-custom">
                            Mark Balance as Paid
                        </button>
                    </form>

                    <small class="text-muted d-block mt-2">
                        Only click after receiving the remaining payment.
                    </small>
                </div>
            @endif
        </div>
    </div>
@endif

{{-- Payment status for regular orders --}}
@if ($advanceStatus === null)
    @php
        $paymentStatus = $order->payment_status ?? 'Unpaid';
    @endphp
    <div class="admin-panel mb-4">
        <h5 class="mb-3">Payment</h5>

        <p class="mb-3">
            <strong>Payment Status:</strong>
            <span class="badge {{ $paymentStatus === 'Paid' ? 'bg-success' : ($paymentStatus === 'Failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $paymentStatus }}</span>
            <span class="text-muted small ms-2">Rs. {{ number_format($order->total, 2) }} · {{ $order->payment_method }}</span>
        </p>

        @if ($order->status !== 'Cancelled' && $paymentStatus !== 'Paid')
            <form action="{{ route('admin.update-payment-status', $order->order_id) }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-6">
                    <label class="form-label small" for="payment_note">Note for the customer <span class="text-muted">(optional)</span></label>
                    <input id="payment_note" type="text" name="payment_note" class="form-control" maxlength="500" placeholder="e.g. Cash collected by rider">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" name="payment_status" value="Paid" class="btn btn-primary-custom"
                            onclick="return confirm('Mark Rs. {{ number_format($order->total, 2) }} as received? The customer and admin will be emailed.');">
                        <i class="bi bi-check-circle me-1"></i> Mark as Paid
                    </button>
                    @if ($paymentStatus !== 'Failed')
                        <button type="submit" name="payment_status" value="Failed" class="btn btn-outline-danger"
                                onclick="return confirm('Mark this payment as failed? The customer will be emailed.');">
                            Mark as Failed
                        </button>
                    @endif
                </div>
            </form>
            <small class="text-muted d-block mt-2">Marking a payment emails the customer (Payment Successful / Payment Failed).</small>
        @endif
    </div>
@endif

{{-- Update Order Status --}}
<div class="admin-panel mb-4">
    <h5 class="mb-3">Update Order Status</h5>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if ($order->status === 'Delivered')
        <div class="alert alert-success mb-0" role="status">
            <i class="bi bi-check-circle-fill me-1"></i>
            <strong>Delivered.</strong> This order has been delivered, so its status is final and can no longer be changed.
        </div>
    @else
    <form action="{{ route('admin.update-order-status', $order->order_id) }}"
          method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Order Status</label>

                @php
                    $awaitingAdvance = $advanceStatus === 'Awaiting Payment';
                @endphp
                <select name="status" class="form-select" required>
                    @foreach(\App\Models\Order::STATUSES as $status)
                        <option value="{{ $status }}" @selected($order->status === $status)
                            @disabled($awaitingAdvance && !in_array($status, [$order->status, 'Cancelled'], true))>{{ $status }}</option>
                    @endforeach
                </select>
                @if ($awaitingAdvance)
                    <small class="text-muted">Other statuses unlock after the {{ \App\Models\Order::ADVANCE_PERCENT }}% advance is paid.</small>
                @endif
            </div>

            <div class="col-md-6">
                <button type="submit" class="btn btn-primary-custom">
                    Update Status
                </button>
            </div>
        </div>
    </form>

    @endif

    <p class="small text-muted mt-3 mb-1">
        <i class="bi bi-envelope"></i>
        @if ($order->email || $order->user_id)
            Confirmed, Out for Delivery, Delivered and Cancelled send the customer an email.
        @else
            No email address on this order, so status emails can't be sent.
        @endif
    </p>

    <p class="small text-muted mb-2">
        <i class="bi bi-whatsapp"></i>
        @if(!$order->whatsapp_opt_in)
            The customer did not opt in to WhatsApp updates.
        @elseif($whatsAppConfigured)
            The customer will receive a WhatsApp message when the status changes.
        @else
            The customer opted in to WhatsApp updates, but WhatsApp is not configured yet (see BREVO_* settings in .env).
        @endif
    </p>

    <h6 class="mt-3">Status History</h6>
    @include('components.order-tracking')
    @if($statusUpdates->isNotEmpty())
        <ul class="small text-muted mt-3 mb-0">
            @foreach($statusUpdates as $update)
                <li>{{ $update->status }} — {{ $update->created_at->format('d M Y, h:i A') }}</li>
            @endforeach
        </ul>
    @endif
</div>

{{-- Ordered Products --}}
<div class="admin-panel">
    <h5 class="mb-3">Ordered Products</h5>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($orderItems as $item)
                    <tr>
                        <td>{{ $item->product_name ?? 'Product unavailable' }} @if($item->option_name)<small class="text-muted">{{ $item->option_name }}</small>@endif @if($item->custom_details)<small class="d-block text-muted">{{ $item->custom_details }}</small>@endif</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rs. {{ number_format($item->unit_price, 2) }}</td>
                        <td>Rs. {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            No products found for this order.
                        </td>
                    </tr>
                @endforelse
            </tbody>

            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Order Total:</th>
                    <th>Rs. {{ number_format($order->total, 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
