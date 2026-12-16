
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

                @if($product->dietaryTags->isNotEmpty())
                    <div class="dietary-badges mb-2">
                        @foreach($product->dietaryTags as $tag)<span class="dietary-badge"><i class="bi bi-check2-circle me-1"></i>{{ $tag->tag_name }}</span>@endforeach
                    </div>
                @endif

                <div class="allergy-note">
                    <strong><i class="bi bi-exclamation-triangle me-1"></i>Allergy information</strong>
                    @if($product->allergen_info)<p class="mb-1">{{ $product->allergen_info }}</p>@endif
                    <p class="mb-0">Our kitchen also handles eggs, dairy, wheat and nuts, so cross contact is possible. Please contact us before ordering if you have a severe allergy.</p>
                </div>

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
                        <a href="{{ route('cake-designer.create') }}" class="btn btn-outline-custom">
                            Design Your Cake Live
                        </a>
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

        {{-- Customer reviews --}}
        <section class="product-reviews mt-5" id="reviews">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h3 mb-0">Customer Reviews</h2>
                @if($reviews->isNotEmpty())
                    <div class="review-average">
                        <span class="review-stars" aria-label="{{ $averageRating }} out of 5">
                            @for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= round($averageRating) ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                        </span>
                        <strong>{{ number_format($averageRating, 1) }}</strong>
                        <span class="text-muted">({{ $reviews->count() }} {{ \Illuminate\Support\Str::plural('review', $reviews->count()) }})</span>
                    </div>
                @endif
            </div>

            @if($canReview)
                <div class="form-panel mb-4">
                    <h3 class="h5">Write a review</h3>
                    <form action="{{ route('product-reviews.store', $product->product_id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="rating">Rating</label>
                                <select id="rating" name="rating" class="form-select" required>
                                    @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected((int) old('rating', 5) === $i)>{{ $i }} {{ $i === 1 ? 'star' : 'stars' }}</option>@endfor
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="review_photos">Photos <small>(optional, up to 3)</small></label>
                                <input id="review_photos" type="file" name="photos[]" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                                <small class="text-muted">JPG, PNG or WEBP · Maximum 2 MB each.</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="review">Your review</label>
                                <textarea id="review" name="review" class="form-control" rows="3" minlength="10" maxlength="1000" required placeholder="How did it taste?">{{ old('review') }}</textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary-custom mt-3">Submit Review</button>
                    </form>
                </div>
            @elseif($reviewPending ?? false)
                <p class="text-muted small"><i class="bi bi-hourglass-split"></i> Thanks! Your review is waiting for approval and will appear here soon.</p>
            @elseif(!$hasReviewed)
                <p class="text-muted small">Only customers who have received this product can leave a review.</p>
            @endif

            @forelse($reviews as $review)
                <article class="review-item">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong>{{ $review->user?->name ?? 'Customer' }}</strong>
                        <small class="text-muted">{{ $review->created_at?->format('d M Y') }}</small>
                    </div>
                    <span class="review-stars small">
                        @for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                    </span>
                    <span class="badge bg-light text-success border ms-1"><i class="bi bi-patch-check"></i> Verified purchase</span>
                    <p class="mt-2 mb-2">{{ $review->review }}</p>
                    @if($review->photos)
                        <div class="review-photos">
                            @foreach($review->photos as $photo)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" target="_blank" rel="noopener">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="Review photo" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <p class="text-muted">No reviews yet.</p>
            @endforelse
        </section>

    </div>
</main>

@endsection
