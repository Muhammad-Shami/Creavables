@extends('layouts.app')
@section('content')
<main class="section-pad">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <img class="detail-image img-fluid rounded-4 shadow-sm" src="{{ $product->image ?? 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=1100&q=90' }}" alt="{{ $product->name ?? 'Chocolate Fudge Cake' }}" style="width: 100%; max-height: 480px; object-fit: cover;">
            </div>
            <div class="col-lg-6">
                <span class="eyebrow">{{ strtoupper($product->category->category_name ?? 'A CRAVEABLE FAVOURITE') }}</span>
                <h1 class="display-heading">{{ $product->name ?? 'Chocolate Fudge Cake' }}</h1>
                <div class="detail-price">Rs. {{ number_format($product->price ?? 1800, 2) }}</div>
                <p class="mt-3">{{ $product->description ?? 'A rich dessert prepared with smooth fudge-style layers and authentic ingredients. A lovely choice for celebrations or satisfying your sweet cravings.' }}</p>

                <div class="stock-status mb-3">
                    @if(isset($product->stock) && $product->stock > 0)
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                            <i class="bi bi-check2-circle me-1"></i> In Stock ({{ $product->stock }} available)
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Freshly Baked to Order
                        </span>
                    @endif
                </div>

                <label class="form-label mt-2" for="cakeSize">Choose Size / Option</label>
                <select class="form-select detail-select" id="cakeSize">
                    <option>Standard / Medium (Serves 4-6)</option>
                    <option>Large / Celebration (Serves 8-10)</option>
                    <option>Individual / Mini Treat</option>
                </select>

                <label class="form-label mt-3" for="quantity">Quantity</label>
                <div class="quantity-control d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-qty="-1" aria-label="Decrease quantity">−</button>
                    <input id="quantity" value="1" min="1" type="number" class="form-control text-center" style="width: 70px;">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-qty="1" aria-label="Increase quantity">+</button>
                </div>

                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ route('checkout') }}" class="btn btn-primary-custom">
                        <i class="bi bi-bag-check me-2"></i> Order Now
                    </a>
                    <a href="{{ route('shop') }}" class="btn btn-outline-custom">
                        <i class="bi bi-arrow-left me-1"></i> Back to Shop
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
