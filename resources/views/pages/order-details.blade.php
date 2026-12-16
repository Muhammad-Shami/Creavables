
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'YOUR ORDER',
    'heading' => 'Order Details',
    'subheading' => 'Here is everything about your sweet order.'
])

<main class="section-pad">
    <div class="container">

        <div class="form-panel mb-4">
            <div class="d-flex justify-content-between flex-wrap gap-3">
                <div>
                    <h2>Order #{{ $order->order_id }}</h2>
                    <p class="text-muted mb-0">
                        {{ \Carbon\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}
                    </p>
                </div>

                <div>
                    <span class="badge bg-info">
                        {{ $order->status }}
                    </span>
                </div>
            </div>
        </div>

        <div class="form-panel mb-4">
            <h2>Order Tracking</h2>
            @include('components.order-tracking')
        </div>

        <div class="form-panel mb-4">
            <h2>Ordered Products</h2>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($orderItems as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if($item->product_image)
                                            <img
                                                src="{{ str_starts_with($item->product_image, 'http') ? $item->product_image : \Illuminate\Support\Facades\Storage::disk('public')->url($item->product_image) }}"
                                                alt="{{ $item->product_name }}"
                                                style="width:65px;height:65px;object-fit:cover;border-radius:10px;"
                                            >
                                        @endif

                                        <strong>
                                            {{ $item->product_name ?? 'Product unavailable' }}
                                        </strong>
                                        @if($item->option_name)<small class="text-muted">{{ $item->option_name }}</small>@endif
                                    </div>
                                    @if($item->custom_details)<small class="d-block text-muted mt-1">{{ $item->custom_details }}</small>@endif
                                    @if($order->status === 'Delivered' && $item->product_name)
                                        <a href="{{ route('product-details', $item->product_id) }}#reviews" class="text-link small d-inline-block mt-1"><i class="bi bi-star me-1"></i>Write a review</a>
                                    @endif
                                </td>

                                <td>
                                    Rs {{ number_format($item->unit_price, 2) }}
                                </td>

                                <td>{{ $item->quantity }}</td>

                                <td>
                                    Rs {{ number_format($item->subtotal, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="text-end mt-3">
                <h3>
                    Total: Rs {{ number_format($order->total, 2) }}
                </h3>
            </div>
        </div>

        <div class="form-panel mb-4">
            <h2>Delivery Information</h2>

            <p>
                <strong>Name:</strong>
                {{ $order->customer_name }}
            </p>

            <p>
                <strong>Phone:</strong>
                {{ $order->phone }}
            </p>

            <p>
                <strong>Address:</strong>
                {{ $order->address }}
            </p>

            <p>
                <strong>City:</strong>
                {{ $order->city ?: 'Not provided' }}
            </p>

            <p>
                <strong>Instructions:</strong>
                {{ $order->instructions ?: 'None' }}
            </p>

            <p>
                <strong>Payment Method:</strong>
                {{ $order->payment_method }}
            </p>

            <p class="mb-0">
                <strong>Payment Status:</strong>
                {{ $order->payment_status ?? 'Unpaid' }}
            </p>
        </div>

        <a href="{{ route('my-orders') }}"
           class="btn btn-primary-custom">
            <i class="bi bi-arrow-left me-2"></i>
            Back to My Orders
        </a>

    </div>
</main>

@endsection
