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

{{-- Payment Details for Customized Cake Orders --}}
@if ($order->custom_cake_request_id)
    <div class="admin-panel mb-4">
        <h5 class="mb-3">Payment Details</h5>

        @php
            $advance = (float) ($order->advance_amount ?? 0);
            $balance = max(0, (float) $order->total - $advance);
            $isPaid = (bool) $order->balance_received;
        @endphp

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="row g-3">
            <div class="col-md-4">
                <strong>Total Amount:</strong>
                <p>Rs. {{ number_format($order->total, 2) }}</p>
            </div>

            <div class="col-md-4">
                <strong>Advance Received:</strong>
                <p>Rs. {{ number_format($advance, 2) }}</p>
            </div>

            <div class="col-md-4">
                <strong>Balance Due:</strong>
                <p>
                    Rs. {{ number_format($isPaid ? 0 : $balance, 2) }}
                </p>
            </div>

            <div class="col-12">
                <strong>Payment Status:</strong>

                @if ($isPaid)
                    <span class="status-pill">Completed</span>
                @else
                    <span class="status-pill">Pending</span>
                @endif
            </div>

            @if (!$isPaid && $balance > 0)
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

    <form action="{{ route('admin.update-order-status', $order->order_id) }}"
          method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Order Status</label>

                <select name="status" class="form-select" required>
                    @foreach(\App\Models\Order::STATUSES as $status)
                        <option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <button type="submit" class="btn btn-primary-custom">
                    Update Status
                </button>
            </div>
        </div>
    </form>

    <p class="small text-muted mt-3 mb-2">
        <i class="bi bi-whatsapp"></i>
        @if(!$order->whatsapp_opt_in)
            The customer did not opt in to WhatsApp updates.
        @elseif($whatsAppConfigured)
            The customer will receive a WhatsApp message when the status changes.
        @else
            The customer opted in to WhatsApp updates, but WhatsApp is not configured yet (see WHATSAPP_* settings in .env).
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
