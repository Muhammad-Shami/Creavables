
@extends('layouts.app')

@section('content')

@php
    $availableOptions = $product->options->where('is_available', true);
    $selectedOption = $availableOptions->first();

    $displayPrice = $selectedOption
        ? $selectedOption->price
        : $product->price;

    $isMixedFlavourCategory = (int) ($minimumQuantity ?? 0) > 1;

    $quantityMinimum = $isMixedFlavourCategory
        ? 1
        : ($minimumQuantity ?: 1);
@endphp

<main class="section-pad">
    <div class="container">

        <div class="row g-5 align-items-center">

            <div class="col-lg-6">
                <img
                    class="detail-image"
                    src="{{ $product->image ? (str_starts_with($product->image, 'http') ? $product->image : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image)) : 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=1100&q=90' }}"
                    alt="{{ $product->name }}"
                >
            </div>

            <div class="col-lg-6">

                <span class="eyebrow">
                    {{ $product->category->category_name ?? 'CRAVEABLE FAVOURITE' }}
                </span>

                <h1 class="display-heading">
                    {{ $product->name }}
                </h1>

                <div
                    class="detail-price"
                    id="productPrice"
                    data-default-price="{{ $product->price }}"
                >
                    Rs. {{ number_format((float) $displayPrice) }}
                </div>

                @if(($product->availability_status ?? 'available') === 'coming_soon')
                    <div class="alert alert-info mt-3 mb-0">Coming Soon — this product will be available soon.</div>
                @elseif((int) ($product->stock ?? 0) < 1)
                    <div class="alert alert-warning mt-3 mb-0">This product is currently out of stock.</div>
                @endif

                <form action="{{ route('cart.add', $product->product_id) }}" method="POST">
                    @csrf

                @if($availableOptions->isNotEmpty())

                    <div class="mt-3">
                        <label class="form-label" for="cakeSize">
                            Choose Cake Size
                        </label>

                        <select id="cakeSize" name="option_id" class="form-select" required>

                            @foreach($availableOptions as $option)

                                <option
                                    value="{{ $option->option_id }}"
                                    data-price="{{ $option->price }}"
                                    {{ $selectedOption && $selectedOption->option_id == $option->option_id ? 'selected' : '' }}
                                >
                                    {{ $option->option_name }} - Rs. {{ number_format((float) $option->price) }}
                                </option>

                            @endforeach

                        </select>
                    </div>

                @endif

                <p class="mt-3">
                    {{ $product->description ? preg_replace('/creavables?/i', 'Craveable', $product->description) : 'Freshly made with love. A delicious treat for your sweet cravings.' }}
                </p>

                @if(!empty($minimumQuantity))
                    <p class="mt-2">
                        <strong>
                            {{ $isMixedFlavourCategory
                                ? 'Minimum order across all flavours:'
                                : 'Minimum order:' }}
                        </strong>

                        {{ $minimumQuantity }} pieces
                    </p>
                @endif

                    <label class="form-label mt-3" for="quantity">
                        Quantity
                    </label>

                    <div class="quantity-control">

                        <button
                            type="button"
                            data-qty="-1"
                            aria-label="Decrease quantity"
                        >−</button>

                        <input
                            id="quantity"
                            name="quantity"
                            value="{{ $quantityMinimum }}"
                            min="{{ $quantityMinimum }}"
                            max="{{ min(99, (int) $product->stock) }}"
                            type="number"
                            required
                        >

                        <button
                            type="button"
                            data-qty="1"
                            aria-label="Increase quantity"
                        >+</button>

                    </div>

                    <button
                        class="btn btn-primary-custom mt-4"
                        type="submit"
                        @disabled(($product->availability_status ?? 'available') === 'coming_soon' || (int) ($product->stock ?? 0) < 1)
                    >
                        {{ ($product->availability_status ?? 'available') === 'coming_soon' ? 'Coming Soon' : ((int) ($product->stock ?? 0) < 1 ? 'Out of Stock' : 'Add to Cart') }}
                    </button>

                </form>

                <div class="d-flex flex-wrap gap-3 mt-4">

                    @if(str_contains(strtolower($product->name), 'customized cake'))
                        <a href="{{ route('custom-cake.create') }}" class="btn btn-outline-custom">
                            Request a Custom Cake
                        </a>
                    @endif

                    <a href="{{ route('cart') }}" class="btn btn-outline-custom">
                        View Cart
                    </a>

                </div>

            </div>

        </div>

    </div>
</main>

@endsection
