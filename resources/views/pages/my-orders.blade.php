@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'A LITTLE LOOK BACK',
    'heading' => 'My Orders',
    'subheading' => 'Keep track of your sweet orders and check their status.'
])

<main class="section-pad">
    <div class="container">
        @if(isset($orders) && $orders->count() > 0)
            <div class="starter-table table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Order Date</th>
                            <th>Customer / Recipient</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $o)
                            <tr>
                                <td><strong>#{{ $o->order_id }}</strong></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($o->order_date)->format('d M Y, h:i A') }}</td>
                                <td>{{ $o->customer_name }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $o->details->count() }} {{ \Illuminate\Support\Str::plural('item', $o->details->count()) }}
                                    </span>
                                </td>
                                <td><strong>Rs. {{ number_format($o->total, 2) }}</strong></td>
                                <td>
                                    <span class="status-pill status-{{ strtolower($o->status) }}">{{ $o->status }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('order-confirmation', ['order_id' => $o->order_id]) }}" class="btn btn-outline-custom btn-sm">
                                        <i class="bi bi-eye me-1"></i> View Receipt
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="starter-table table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Order Date</th>
                            <th>Products</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-receipt empty-table-icon"></i>
                                <h3 class="mt-3">No orders to show yet</h3>
                                <p class="text-muted">Once you place a sweet order, you can track it here.</p>
                                <a href="{{ route('shop') }}" class="btn btn-primary-custom">Explore Desserts</a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</main>
@endsection
