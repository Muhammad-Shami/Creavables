
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'THE DESSERT COLLECTION',
    'heading' => 'Find your next favourite',
    'subheading' => 'Browse the treats made for your sweetest cravings.'
])

<main class="section-pad">
    <div class="container">

        <div class="shop-tools row g-3 align-items-center mb-4">

            <div class="col-lg-5">
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <input
                        id="productSearch"
                        type="search"
                        class="form-control"
                        placeholder="Search your favourite dessert..."
                    >
                </div>
            </div>

            <div class="col-7 col-lg-4">
                <select id="categoryFilter" class="form-select">
                    <option value="">All Categories</option>

                    @foreach($categories as $category)
                        <option
                            value="{{ $category->category_name }}"
                            {{ request('category') === $category->category_name ? 'selected' : '' }}
                        >
                            {{ $category->category_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-5 col-lg-3">
                <select id="sortProducts" class="form-select">
                    <option value="default">Sort: Featured</option>
                    <option value="low">Price: Low to High</option>
                    <option value="high">Price: High to Low</option>
                </select>
            </div>

        </div>

        <div class="row g-4" id="productGrid">

            @forelse($products as $product)

                <div class="col-12 col-sm-6 col-lg-4 product-item"
                     data-name="{{ strtolower($product->name) }}"
                     data-category="{{ $product->category_name }}"
                     data-price="{{ $product->price }}">

                    <article class="product-card h-100">

                        <a class="product-image-wrap"
                           href="{{ route('product-details') }}">

                            @if($product->image)
                                <img
                                    src="{{ asset('storage/' . $product->image) }}"
                                    alt="{{ $product->name }}"
                                    loading="lazy"
                                >
                            @else
                                <img
                                    src="https://placehold.co/600x450?text=Creavables"
                                    alt="{{ $product->name }}"
                                    loading="lazy"
                                >
                            @endif

                            <span class="product-tag">
                                {{ $product->category_name }}
                            </span>

                        </a>

                        <div class="product-card-body">

                            <div>
                                <h3>{{ $product->name }}</h3>

                                <p class="product-note">
                                    {{ $product->description ?: 'Freshly made with love' }}
                                </p>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3">

                                <strong class="product-price">
                                    Rs. {{ number_format((float) $product->price, 2) }}
                                </strong>

                                <a
                                    class="round-link"
                                    href="{{ route('product-details') }}"
                                    aria-label="View {{ $product->name }}"
                                >
                                    <i class="bi bi-arrow-up-right"></i>
                                </a>

                            </div>

                        </div>

                        {{-- Add to Cart Button --}}
                        <div class="p-3 pt-0">
                            <form
                                action="{{ route('cart.add', $product->product_id) }}"
                                method="POST"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="btn btn-primary-custom w-100"
                                >
                                    <i class="bi bi-bag-plus me-2"></i>
                                    Add to Cart
                                </button>
                            </form>
                        </div>

                    </article>

                </div>

            @empty

                <div class="col-12 text-center py-5">
                    <h3>No products available yet.</h3>
                    <p class="text-muted">
                        Please check back soon for delicious desserts.
                    </p>
                </div>

            @endforelse

        </div>

        <p id="noProducts" class="text-center py-5 d-none">
            No desserts match your search.
        </p>

    </div>
</main>

@endsection
