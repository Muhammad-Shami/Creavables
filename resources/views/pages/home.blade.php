@extends('layouts.app')
@section('content')
<main>


    <section class="home-hero luxury-hero">
        <div id="craveableHeroSlider" class="carousel slide carousel-fade"
            data-bs-ride="carousel" data-bs-interval="3000"
            data-bs-pause="false">

            <div class="carousel-inner">

                <!-- Slide 1 -->
                <div class="carousel-item active hero-slide">
                    {{-- Change this src to replace the homepage hero cake photo. --}}
                    <img src="{{ asset('assets/images/banners/hero.jpeg') }}"
                        alt="Beautiful celebration cake">
                </div>

            </div>

            <!-- Dark overlay and centered content -->
            <div class="hero-overlay">
                <div class="hero-content">
                    <span class="hero-eyebrow">FRESHLY BAKED WITH LOVE</span>

                    <h1>Craveable</h1>

                    <h3>Love At First Bite</h3>

                    <p>
                        Freshly baked, beautifully crafted, and made with love.
                        Discover delicious cakes, cupcakes and treats for
                        every special occasion.
                    </p>

                    <div class="hero-buttons">
                        <a href="{{ route('shop') }}" class="hero-btn">
                            View Menu
                        </a>

                        <a href="{{ route('contact') }}" class="hero-btn">
                            Contact Us
                        </a>
                    </div>
                </div>
            </div>

            <!-- Slider indicators -->
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#craveableHeroSlider"
                    data-bs-slide-to="0" class="active"
                    aria-current="true" aria-label="Slide 1"></button>

            </div>

        </div>
    </section>


    <section class="section-pad">
        <div class="container">
            <div class="section-heading">
                <div><span class="eyebrow">A FEW CUSTOMER FAVOURITES</span>
                    <h2>Made for your <em>sweet tooth</em></h2>
                </div><a class="text-link" href="{{ route('shop') }}">View all desserts <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="row g-4">
                @forelse($featuredProducts as $product)
                    @include('components.shop-product-card', ['product' => $product])
                @empty
                    <div class="col-12"><div class="empty-state text-center py-5"><i class="bi bi-cake2"></i><h3>Fresh treats are on their way</h3><p>Our dessert collection will be here soon. Please check back shortly.</p><a class="btn btn-primary-custom" href="{{ route('contact') }}">Get in touch</a></div></div>
                @endforelse
            </div>
        </div>
    </section>
    <section class="section-pad blush-section">
        <div class="container">
            <div class="section-heading centered">
                <div><span class="eyebrow">FIND YOUR FAVOURITE</span>
                    <h2>Explore our <em>categories</em></h2>
                    <p>There is a little something for every kind of craving.</p>
                </div>
            </div>
            <div class="row g-3 category-grid">
                @foreach($catalog as $index=>$category)<div class="col-6 col-md-4 col-lg-3"><a class="category-tile" href="{{ route('shop',['category'=>$category[0]]) }}"><span class="category-number">0{{ $index+1 }}</span>
                        <h3>{{ $category[0] }}</h3><span>Explore <i class="bi bi-arrow-up-right"></i></span>
                    </a></div>@endforeach
            </div>
        </div>
    </section>
    <section class="section-pad">
        <div class="container">
            <div class="offer-banner">
                <div><span class="eyebrow">A REASON TO CELEBRATE</span>
                    <h2>Make every moment<br><em>a little sweeter.</em></h2>
                    <p>Find a treat for your next celebration or an ordinary Tuesday.</p><a href="{{ route('shop') }}" class="btn btn-light-custom">Explore Desserts</a>
                </div>
                <div class="offer-art"><img src="https://images.unsplash.com/photo-1550617931-e17a7b70dce2?w=800&q=85" alt="Pink frosted cupcakes"></div>
            </div>
        </div>
    </section>
    <section class="section-pad blush-section">
        <div class="container">
            <div class="section-heading centered">
                <div><span class="eyebrow">THE CRAVEABLE PROMISE</span>
                    <h2>Why choose <em>us?</em></h2>
                </div>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="promise-card"><i class="bi bi-heart"></i>
                        <h3>Made with love</h3>
                        <p>Every treat is prepared with care and attention.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="promise-card"><i class="bi bi-stars"></i>
                        <h3>Sweet quality</h3>
                        <p>Delicious flavours and a little joy in every bite.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="promise-card"><i class="bi bi-box2-heart"></i>
                        <h3>Made for moments</h3>
                        <p>Find something special for sharing or keeping all to yourself.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="section-pad">
        <div class="container">
            <div class="section-heading centered" id="reviews">
                <div><span class="eyebrow">CUSTOMER REVIEWS</span>
                    <h2>Love at first <em>bite</em></h2>
                    <p>Had a treat from us? Share your experience.</p>
                </div>
            </div>
            @if(session('review_success'))<div class="alert alert-success review-notice" role="status">{{ session('review_success') }}</div>@endif
            @if($errors->has('customer_name') || $errors->has('rating') || $errors->has('review'))
                <div class="alert alert-danger review-notice" role="alert">{{ $errors->first('customer_name') ?: ($errors->first('rating') ?: $errors->first('review')) }}</div>
            @endif
            <div class="row g-4 mb-5">
                @forelse($reviews as $review)
                    <div class="col-md-6 col-lg-4"><blockquote class="quote-card"><span class="review-stars" aria-label="{{ $review->rating }} out of 5 stars">@for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor</span><span class="review-quote">“{{ $review->review }}”</span><strong>{{ $review->customer_name }}</strong></blockquote></div>
                @empty
                    <div class="col-12"><p class="text-center text-muted">Be the first to leave a review.</p></div>
                @endforelse
            </div>
            <form class="review-form" method="POST" action="{{ route('reviews.store') }}">
                @csrf
                <h3>Write a review</h3>
                <div class="row g-3">
                    <div class="col-md-5"><label class="form-label" for="review-name">Your name</label><input class="form-control" id="review-name" name="customer_name" maxlength="120" value="{{ old('customer_name') }}" required></div>
                    <div class="col-md-3"><label class="form-label" for="review-rating">Rating</label><select class="form-select" id="review-rating" name="rating" required><option value="">Choose stars</option>@for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>@endfor</select></div>
                    <div class="col-md-4"><label class="form-label" for="review-text">Your review</label><textarea class="form-control" id="review-text" name="review" rows="2" minlength="10" maxlength="1000" required>{{ old('review') }}</textarea></div>
                    <div class="col-12"><button class="btn btn-primary-custom" type="submit">Share Review</button></div>
                </div>
            </form>
        </div>
    </section>
</main>
@endsection
