@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'THE DESSERT COLLECTION',
    'heading' => 'Find your next favourite',
    'subheading' => 'Browse handcrafted treats made to satisfy your sweetest cravings.'
])

<main class="section-pad">
    <div class="container">
        <div class="shop-tools row g-3 align-items-center mb-4">
            <div class="col-lg-5">
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <input id="productSearch" type="search" class="form-control" placeholder="Search your favourite dessert...">
                </div>
            </div>
            <div class="col-7 col-lg-4">
                <select id="categoryFilter" class="form-select">
                    <option value="">All Categories</option>
                    @if(isset($dbCategories) && $dbCategories->count() > 0)
                        @foreach($dbCategories as $cat)
                            <option value="{{ $cat->category_name }}" {{ (request('category') == $cat->category_name || (isset($selectedCategory) && $selectedCategory == $cat->category_name)) ? 'selected' : '' }}>
                                {{ $cat->category_name }}
                            </option>
                        @endforeach
                    @else
                        @foreach($catalog as $c)
                            <option value="{{ $c[0] }}" {{ request('category') === $c[0] ? 'selected' : '' }}>{{ $c[0] }}</option>
                        @endforeach
                    @endif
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
            @if(isset($dbProducts) && $dbProducts->count() > 0)
                @foreach($dbProducts as $product)
                    @include('components.product-card', [
                        'productName' => $product->name,
                        'productPrice' => $product->price,
                        'productCategory' => $product->category->category_name ?? 'Dessert',
                        'productImage' => $product->image ?: 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85'
                    ])
                @endforeach
            @else
                @php($images = ['https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85', 'https://images.unsplash.com/photo-1486427944299-d1955d23e34d?w=700&q=85', 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=700&q=85'])
                @foreach($catalog as $catIndex => $cat)
                    @foreach($cat[1] as $pIndex => $p)
                        @include('components.product-card', [
                            'productName' => $p[0],
                            'productPrice' => $p[1],
                            'productCategory' => $cat[0],
                            'productImage' => $images[($catIndex + $pIndex) % 3]
                        ])
                    @endforeach
                @endforeach
            @endif
        </div>

        <p id="noProducts" class="text-center py-5 d-none">No desserts match your search.</p>
    </div>
</main>
@endsection
