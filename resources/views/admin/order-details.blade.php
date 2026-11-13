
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
                    <option value="Pending" {{ $order->status == 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Confirmed" {{ $order->status == 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="Preparing" {{ $order->status == 'Preparing' ? 'selected' : '' }}>Preparing</option>
                    <option value="Delivered" {{ $order->status == 'Delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="Cancelled" {{ $order->status == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div class="col-md-6">
                <button type="submit" class="btn btn-primary-custom">
                    Update Status
                </button>
            </div>
        </div>
    </form>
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
                        <td>{{ $item->product_name ?? 'Product unavailable' }}</td>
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
