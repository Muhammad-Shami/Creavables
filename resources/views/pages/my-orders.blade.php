
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'A LITTLE LOOK BACK',
    'heading' => 'My Orders',
    'subheading' => 'Keep track of your sweet orders.'
])

<main class="section-pad">
    <div class="container">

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
                            <td>#{{ $order->order_id }}</td>

                            <td>
                                {{ \Carbon\Carbon::parse($order->order_date)->format('d M Y') }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Facades\DB::table('order details')->where('order_id', $order->order_id)->sum('quantity') }}
                                item(s)
                            </td>

                            <td>
                                Rs {{ number_format($order->total, 2) }}
                            </td>

                            <td>{{ $order->payment_method }}</td>

                            <td>
                                <span class="badge bg-info">
                                    {{ $order->status }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('my-orders.details', $order->order_id) }}"
                                   class="btn btn-primary-custom btn-sm">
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
