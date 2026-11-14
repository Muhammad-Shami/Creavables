@extends('layouts.app')
@section('content')
<main>


    <section class="home-hero luxury-hero">
        <div id="creavablesHeroSlider" class="carousel slide carousel-fade"
            data-bs-ride="carousel" data-bs-interval="3000"
            data-bs-pause="false">

            <div class="carousel-inner">

                <!-- Slide 1 -->
                <div class="carousel-item active hero-slide">
                    <img src="https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=1920&q=90"
                        alt="Beautiful celebration cake">
                </div>

                <!-- Slide 2 -->
                <div class="carousel-item hero-slide">
                    <img src="https://images.unsplash.com/photo-1486427944299-d1955d23e34d?w=1920&q=90"
                        alt="Freshly baked cupcakes">
                </div>

                <!-- Slide 3 -->
                <div class="carousel-item hero-slide">
                    <img src="https://images.unsplash.com/photo-1550617931-e17a7b70dce2?w=1920&q=90"
                        alt="Delicious bakery desserts">
                </div>

            </div>

            <!-- Dark overlay and centered content -->
            <div class="hero-overlay">
                <div class="hero-content">
                    <span class="hero-eyebrow">FRESHLY BAKED WITH LOVE</span>

                    <h1>Craveables</h1>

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
                <button type="button" data-bs-target="#creavablesHeroSlider"
                    data-bs-slide-to="0" class="active"
                    aria-current="true" aria-label="Slide 1"></button>

                <button type="button" data-bs-target="#creavablesHeroSlider"
                    data-bs-slide-to="1" aria-label="Slide 2"></button>

                <button type="button" data-bs-target="#creavablesHeroSlider"
                    data-bs-slide-to="2" aria-label="Slide 3"></button>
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
                @php($featured=[['Chocolate Fudge Cake',1800,'Cakes','https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85'],['Lotus Biscoff Cheesecake',850,'Cheesecakes','https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=700&q=85'],['Chocolate Swirl Cupcake',250,'Cupcakes','https://images.unsplash.com/photo-1486427944299-d1955d23e34d?w=700&q=85']])
                @foreach($featured as $item) @include('components.product-card',['productName'=>$item[0],'productPrice'=>$item[1],'productCategory'=>$item[2],'productImage'=>$item[3]]) @endforeach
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
                <div><span class="eyebrow">THE CRAVEABLES PROMISE</span>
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
            <div class="section-heading centered">
                <div><span class="eyebrow">KIND WORDS</span>
                    <h2>Love at first <em>bite</em></h2>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <blockquote class="quote-card">“The perfect little treat for our family evening.”<strong>— A happy customer</strong></blockquote>
                </div>
                <div class="col-md-4">
                    <blockquote class="quote-card">“Beautiful desserts and such a lovely experience.”<strong>— A dessert lover</strong></blockquote>
                </div>
                <div class="col-md-4">
                    <blockquote class="quote-card">“The chocolate cake was everyone's favourite!”<strong>— A sweet-toothed friend</strong></blockquote>
                </div>
            </div>
        </div>
    </section>
</main>
@endsection