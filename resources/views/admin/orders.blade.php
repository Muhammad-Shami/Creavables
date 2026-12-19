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
                    <th>Advance ({{ \App\Models\Order::ADVANCE_PERCENT }}%)</th>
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
                        $advanceStatus = \App\Models\Order::advanceStatus($order);
                        $hasCustomPayment = $advanceStatus !== null;
                        $advance = (float) ($order->advance_amount ?? 0);
                        $balance = \App\Models\Order::balanceDue($order);
                        $isPaid = $hasCustomPayment && !empty($order->balance_paid_at);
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
                            @if ($hasCustomPayment)
                                Rs. {{ number_format($advance, 2) }}
                                <small class="d-block text-muted">{{ $advanceStatus }}</small>
                            @else
                                —
                            @endif
                        </td>

                        <td>
                            @if ($hasCustomPayment)
                                Rs. {{ number_format($balance, 2) }}
                            @else
                                —
                            @endif
                        </td>

                        <td>{{ $order->payment_method }}</td>

                        <td>
                            @if ($hasCustomPayment)
                                @if ($isPaid)
                                    <span class="status-pill">Completed</span>
                                @elseif ($advanceStatus === 'Paid')
                                    <span class="status-pill">Advance Paid</span>
                                @else
                                    <span class="status-pill">Advance {{ $advanceStatus === 'Failed' ? 'Failed' : 'Unpaid' }}</span>
                                @endif
                            @else
                                <span class="status-pill">{{ $order->payment_status ?? 'Unpaid' }}</span>
                            @endif
                        </td>

                        <td>
                            <span class="status-pill">
                                {{ $order->status }}
                            </span>
                            @if ($order->status === 'Delivered')
                                <small class="d-block text-muted"><i class="bi bi-lock-fill"></i> Final</small>
                            @endif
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
