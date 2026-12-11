<div class="col-12 col-sm-6 col-lg-4" data-dietary="{{ $product->dietaryTags->map(fn ($tag) => $tag->slug)->implode(' ') }}">
    <article class="product-card h-100">

        <a class="product-image-wrap"
           href="{{ route('product-details', $product->product_id) }}">

            <img
                src="{{ $product->image ? (str_starts_with($product->image, 'http') ? $product->image : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image)) : 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85' }}"
                alt="{{ $product->name }}"
                loading="lazy"
            >

            <span class="product-tag">
                {{ $product->category->category_name ?? 'Desserts' }}
            </span>
            @if(($product->availability_status ?? 'available') === 'coming_soon')
                <span class="product-tag" style="left:auto;right:12px">Coming Soon</span>
            @elseif((int) ($product->stock ?? 0) < 1)
                <span class="product-tag" style="left:auto;right:12px">Out of Stock</span>
            @endif
        </a>

        <div class="product-card-body">

            <div>
                <h3>{{ $product->name }}</h3>
                <p class="product-note">Freshly made with love</p>
                @if($product->dietaryTags->isNotEmpty())
                    <div class="dietary-badges">
                        @foreach($product->dietaryTags as $tag)<span class="dietary-badge">{{ $tag->tag_name }}</span>@endforeach
                    </div>
                @endif
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">

                <strong class="product-price" data-price="{{ $product->price }}">
                    Rs. {{ number_format((float) $product->price) }}
                </strong>

                <a
                    class="round-link"
                    href="{{ route('product-details', $product->product_id) }}"
                    aria-label="View {{ $product->name }}"
                >
                    <i class="bi bi-arrow-up-right"></i>
                </a>

            </div>
        </div>

    </article>
</div>
