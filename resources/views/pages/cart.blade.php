
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'YOUR SWEET SELECTION',
    'heading' => 'Shopping Cart',
    'subheading' => 'Review your delicious treats before checkout.'
])

<main class="section-pad">
    <div class="container">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($products->isEmpty())

            <div class="text-center py-5">
                <i class="bi bi-bag-x" style="font-size: 3rem;"></i>
                <h2 class="mt-3">Your cart is empty!</h2>
                <p class="text-muted">You haven't added any desserts yet.</p>

                <a href="{{ route('shop') }}" class="btn btn-primary-custom mt-3">
                    Continue Shopping
                </a>
            </div>

        @else

            <div class="row g-4">

                <div class="col-lg-8">

                    <div class="table-responsive">
                        <table class="table align-middle">

                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($products as $product)

                                    <tr data-cart-row data-unit-price="{{ $product->price }}">

                                        <td>
                                            <div class="d-flex align-items-center gap-3">

                                                @if($product->image)
                                                    <img
                                                        src="{{ \App\Models\Product::imageUrl($product->image) }}"
                                                        alt="{{ $product->name }}"
                                                        style="width: 75px; height: 65px; object-fit: cover; border-radius: 8px;"
                                                    >
                                                @else
                                                    <img
                                                        src="https://placehold.co/100x80?text=Craveable"
                                                        alt="{{ $product->name }}"
                                                        style="width: 75px; height: 65px; object-fit: cover; border-radius: 8px;"
                                                    >
                                                @endif

                                                <strong>{{ $product->name }}</strong>
                                                @if($product->option_name)<small class="text-muted">{{ $product->option_name }}</small>@endif
                                                @if($product->custom_details)<small class="text-muted d-block" style="max-width: 260px;">{{ $product->custom_details }}</small>@endif
                                                @if($product->option_error)<small class="text-danger">This size is no longer available.</small>@endif
                                                @if(($product->availability_status ?? 'available') === 'coming_soon')<small class="text-danger">Coming Soon — remove this item to continue.</small>@elseif((int) $product->stock < (int) $product->quantity)<small class="text-danger">Only {{ $product->stock }} available — lower the quantity to continue.</small>@endif

                                            </div>
                                        </td>

                                        <td>
                                            Rs. {{ number_format((float) $product->price, 2) }}
                                        </td>

                                        <td>

                                            <form
                                                action="{{ route('cart.update', $product->line_key) }}"
                                                method="POST"
                                                class="d-flex align-items-center gap-2"
                                                data-cart-quantity-form
                                            >

                                                @csrf
                                                @method('PUT')

                                                <input
                                                    type="number"
                                                    name="quantity"
                                                    value="{{ $product->quantity }}"
                                                    min="1"
                                                    max="{{ min(99, (int) $product->stock) }}"
                                                    class="form-control"
                                                    style="width: 75px;"
                                                    data-saved-quantity="{{ $product->quantity }}"
                                                    aria-label="Quantity for {{ $product->name }}"
                                                    required
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-outline-primary btn-sm cart-update-button"
                                                    title="Update Quantity"
                                                >
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>

                                            </form>
                                            <small class="d-block text-muted" data-cart-row-status role="status" aria-live="polite"></small>

                                        </td>

                                        <td>
                                            <strong data-line-subtotal>
                                                Rs. {{ number_format((float) $product->subtotal, 2) }}
                                            </strong>
                                        </td>

                                        <td>

                                            <form
                                                action="{{ route('cart.remove', $product->line_key) }}"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to remove this product?');"
                                            >

                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    title="Remove Product"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                    Remove
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>
                    </div>

                    <a href="{{ route('shop') }}" class="btn btn-outline-secondary mt-3">
                        Continue Shopping
                    </a>

                    @if($suggestions->isNotEmpty())
                        <section class="pairs-well mt-5">
                            <span class="eyebrow">MAKE IT EXTRA SPECIAL</span>
                            <h2 class="h4">Pairs Well With</h2>
                            <p class="text-muted small mb-0">Add the finishing touches to your order.</p>
                            @foreach($suggestions->groupBy('group') as $group => $items)
                            <h3 class="h6 mt-4 mb-0">{{ $group }}</h3>
                            <div class="row g-3 mt-0">
                                @foreach($items as $suggestion)
                                    <div class="col-6 col-md-3">
                                        <div class="pairs-well-card h-100">
                                            <a href="{{ route('product-details', $suggestion->product_id) }}">
                                                <img src="{{ $suggestion->image ? (\App\Models\Product::imageUrl($suggestion->image)) : 'https://placehold.co/300x220?text=Craveable' }}" alt="{{ $suggestion->name }}" loading="lazy">
                                            </a>
                                            <div class="p-2">
                                                <strong class="d-block small">{{ $suggestion->name }}</strong>
                                                <small class="text-muted">Rs. {{ number_format((float) $suggestion->price) }}{{ $suggestion->add_quantity > 1 ? ' each · set of '.$suggestion->add_quantity : '' }}</small>
                                                <form action="{{ route('cart.add', $suggestion->product_id) }}" method="POST" class="mt-2">
                                                    @csrf
                                                    <input type="hidden" name="quantity" value="{{ $suggestion->add_quantity }}">
                                                    <button type="submit" class="btn btn-outline-custom btn-sm w-100"><i class="bi bi-plus-lg"></i> Add</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @endforeach
                        </section>
                    @endif

                </div>

                <div class="col-lg-4">

                    <div class="summary-card">

                        <h2>Cart Summary</h2>

                        <div class="summary-line">
                            <span>Total</span>

                            <strong data-cart-total>
                                Rs. {{ number_format((float) $total, 2) }}
                            </strong>
                        </div>

                        <hr>

                        <a href="{{ route('checkout') }}"
                           class="btn btn-primary-custom w-100 mt-3 cart-checkout-link">
                            Proceed to Checkout
                        </a>

                    </div>

                </div>

            </div>

        @endif

    </div>
</main>

@endsection
