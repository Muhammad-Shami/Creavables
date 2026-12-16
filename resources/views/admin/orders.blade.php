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
                    <th>Advance Received</th>
                    <th>Balance Due</th>
                    <th>Payment</th>
                    <th>Payment Status</th>
                    <th>Order Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($orders as $order)
                    @php
                        $hasCustomPayment = !is_null($order->custom_cake_request_id);
                        $advance = (float) ($order->advance_amount ?? 0);
                        $balance = max(0, (float) $order->total - $advance);
                        $isPaid = (bool) ($order->balance_received ?? false);
                    @endphp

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

                        <td>
                            @if ($hasCustomPayment && $order->advance_received)
                                Rs. {{ number_format($advance, 2) }}
                            @else
                                —
                            @endif
                        </td>

                        <td>
                            @if ($hasCustomPayment && $order->advance_received)
                                Rs. {{ number_format($isPaid ? 0 : $balance, 2) }}
                            @else
                                —
                            @endif
                        </td>

                        <td>{{ $order->payment_method }}</td>

                        <td>
                            @if ($hasCustomPayment)
                                @if ($isPaid)
                                    <span class="status-pill">Completed</span>
                                @else
                                    <span class="status-pill">Pending</span>
                                @endif
                            @else
                                <span class="status-pill">{{ $order->payment_status ?? 'Unpaid' }}</span>
                            @endif
                        </td>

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
                        <td colspan="11" class="text-center text-muted py-5">
                            No order records yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
