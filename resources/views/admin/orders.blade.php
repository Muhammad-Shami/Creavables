
@extends('layouts.admin')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CUSTOMER ACTIVITY</span>
        <h1>Orders</h1>
        <p>Review incoming orders and their status.</p>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td>#{{ $order->order_id }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->phone }}</td>

                        <td>
                            {{ \Carbon\Carbon::parse($order->order_date)->format('d M Y') }}
                        </td>

                        <td>
                            Rs. {{ number_format($order->total, 2) }}
                        </td>

                        <td>{{ $order->payment_method }}</td>

                        <td>
                            <span class="status-pill">
                                {{ $order->status }}
                            </span>
                        </td>

                        <td>
                            <a href="{{ route('admin.order-details', $order->order_id) }}"
                               class="btn btn-sm btn-primary-custom">
                                View Details
                            </a>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            No order records yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
