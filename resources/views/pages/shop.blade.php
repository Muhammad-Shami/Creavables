@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'THE DESSERT COLLECTION',
    'heading' => 'Find your next favourite',
    'subheading' => 'Browse the treats made to make your day sweeter.'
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

        @if($dietaryTags->isNotEmpty())
            <div class="dietary-filter mb-4" id="dietaryFilter">
                <span class="dietary-filter-label"><i class="bi bi-shield-check me-1"></i>Dietary:</span>
                @foreach($dietaryTags as $tag)
                    <input type="checkbox" class="btn-check" id="diet-{{ $tag->slug }}" value="{{ $tag->slug }}" autocomplete="off">
                    <label class="dietary-chip" for="diet-{{ $tag->slug }}">{{ $tag->tag_name }}</label>
                @endforeach
                <small class="text-muted d-block mt-1">Tags are added only after our team verifies the recipe. Please read the allergy notes on each product.</small>
            </div>
        @endif

        <div class="row g-4" id="productGrid">
            @forelse($products as $product)
                @include('components.shop-product-card', ['product' => $product])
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
            No desserts are available yet or match your search.
        </p>

        {{-- Separate dietary section, grouped by what each dessert leaves out. --}}
        @if($dietaryTags->isNotEmpty())
            <section class="dietary-section" id="dietary-choices" aria-labelledby="dietaryHeading">
                <div class="text-center mb-4">
                    <span class="eyebrow">DIETARY CHOICES</span>
                    <h2 id="dietaryHeading">Shop by what's left out</h2>
                    <p class="text-muted mb-0">Only desserts verified by our team appear here. Please read the allergy notes before ordering.</p>
                </div>

                @foreach($dietaryTags as $tag)
                    @php
                        $tagged = $products->filter(fn ($product) => $product->dietaryTags->contains('tag_id', $tag->tag_id));
                        $removed = ['Sugar Free' => 'Made without sugar', 'Eggless' => 'Made without eggs', 'Nut Free' => 'Made without nuts'][$tag->tag_name] ?? null;
                    @endphp
                    <div class="dietary-group" id="dietary-{{ $tag->slug }}">
                        <h3>{{ $tag->tag_name }}</h3>
                        @if($removed)<p class="text-muted">{{ $removed }}</p>@endif
                        <div class="row g-4">
                            @forelse($tagged as $product)
                                @include('components.shop-product-card', ['product' => $product])
                            @empty
                                <p class="text-muted mb-0">No verified desserts in this group yet. <a href="{{ route('contact') }}">Ask our team</a> about your dietary needs.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

    </div>
</main>

@endsection
