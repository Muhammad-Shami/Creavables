@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CUSTOMER ACTIVITY</span>
        <h1>Orders</h1>
        <p>Review customer orders, monitor payment and delivery status, and inspect fulfillment details.</p>
    </div>
</div>

{{-- Filters Toolbar --}}
<div class="admin-panel mb-4 p-3">
    <form action="{{ route('admin.orders') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Search by Order ID, customer, phone, or city..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>
                        {{ $st }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request('search') || request('status'))
                <a href="{{ route('admin.orders') }}" class="btn btn-outline-secondary" title="Clear Filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Orders Table --}}
<div class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead class="table-light">
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><strong>#{{ $order->order_id }}</strong></td>
                        <td>
                            <strong class="text-dark">{{ $order->customer_name }}</strong>
                            <small class="text-muted d-block">{{ $order->phone }} &bull; {{ $order->city ?? 'N/A' }}</small>
                        </td>
                        <td>{{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $order->details->count() }} {{ \Illuminate\Support\Str::plural('item', $order->details->count()) }}
                            </span>
                        </td>
                        <td>
                            <strong>Rs. {{ number_format((float)$order->total, 2) }}</strong>
                        </td>
                        <td>
                            <small class="badge bg-light text-secondary border">{{ $order->payment_method ?? 'Cash on Delivery' }}</small>
                        </td>
                        <td>
                            <span class="status-pill status-{{ strtolower($order->status) }}">{{ $order->status }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $order->order_id) }}" class="btn btn-sm btn-outline-custom">
                                <i class="bi bi-eye me-1"></i> View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                            No orders match your filter criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
