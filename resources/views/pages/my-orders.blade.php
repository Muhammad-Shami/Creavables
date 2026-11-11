@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'A LITTLE LOOK BACK',
    'heading' => 'My Orders',
    'subheading' => 'Keep track of your personal sweet orders.'
])
<main class="section-pad">
    <div class="container">
        <div class="starter-table table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Order Date</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($orders) && $orders->count() > 0)
                        @foreach($orders as $order)
                            <tr>
                                <td><strong>#{{ $order->order_id }}</strong></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}</td>
                                <td>{{ $order->customer_name }}</td>
                                <td><strong>Rs. {{ number_format((float)$order->total, 2) }}</strong></td>
                                <td><span class="status-pill">{{ $order->status }}</span></td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-receipt empty-table-icon"></i>
                                <h3 class="mt-3">No orders to show yet</h3>
                                <p class="text-muted">You have not placed any orders yet. Once you place an order, it will appear here.</p>
                                <a href="{{ route('shop') }}" class="btn btn-primary-custom">Explore Desserts</a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</main>
@endsection
