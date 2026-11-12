
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'A LITTLE LOOK BACK',
    'heading' => 'My Orders',
    'subheading' => 'Keep track of your personal sweet orders.'
])

<main class="section-pad">
    <div class="container">

        @if (session('success'))
            <div class="alert alert-success mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger mb-4">
                {{ session('error') }}
            </div>
        @endif

        <div class="starter-table table-responsive">
            <table class="table align-middle">

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Order Date</th>
                        <th>Products</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($orders as $order)

                        <tr>
                            <td>
                                <strong>#{{ $order->order_id }}</strong>
                            </td>

                            <td>
                                {{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Facades\DB::table('order details')->where('order_id', $order->order_id)->sum('quantity') }}
                                item(s)
                            </td>

                            <td>
                                <strong>
                                    Rs. {{ number_format((float) $order->total, 2) }}
                                </strong>
                            </td>

                            <td>
                                {{ $order->payment_method }}
                            </td>

                            <td>
                                <span class="status-pill">
                                    {{ $order->status }}
                                </span>
                            </td>

                            <td>
                                <a
                                    href="{{ route('my-orders.details', $order->order_id) }}"
                                    class="btn btn-primary-custom btn-sm"
                                >
                                    View Details
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-5">

                                <i class="bi bi-receipt empty-table-icon"></i>

                                <h3 class="mt-3">No orders to show yet</h3>

                                <p class="text-muted">
                                    Your order history will appear here once you place an order.
                                </p>

                                <a href="{{ route('shop') }}" class="btn btn-primary-custom">
                                    Explore Desserts
                                </a>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

    </div>
</main>
@endsection
