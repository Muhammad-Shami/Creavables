@extends('layouts.app')
@section('content')
<main>
<section class="home-hero"><div class="container"><div class="row align-items-center g-5">
<div class="col-lg-6 hero-copy"><span class="eyebrow">A LITTLE BOX OF HAPPINESS</span><h1>Life is short.<br><em>Eat the dessert.</em></h1><p>Sweet moments begin with something delicious. Discover handcrafted treats made to make your day a little brighter.</p><div class="d-flex flex-wrap gap-3"><a href="{{ route('shop') }}" class="btn btn-primary-custom">Shop Now <i class="bi bi-arrow-up-right ms-2"></i></a><a href="{{ route('about') }}" class="btn btn-outline-custom">Our Story</a></div><div class="hero-proof"><span><i class="bi bi-heart-fill"></i> Made with love</span><span><i class="bi bi-stars"></i> Sweetly unforgettable</span></div></div>
<div class="col-lg-6"><div class="hero-image-frame"><img src="https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=1100&q=90" alt="Beautiful chocolate celebration cake"><div class="floating-note"><span>♡</span><div><strong>Sweeten your day</strong><small>One bite at a time</small></div></div></div></div>
</div></div></section>
<section class="section-pad"><div class="container"><div class="section-heading"><div><span class="eyebrow">A FEW CUSTOMER FAVOURITES</span><h2>Made for your <em>sweet tooth</em></h2></div><a class="text-link" href="{{ route('shop') }}">View all desserts <i class="bi bi-arrow-up-right"></i></a></div><div class="row g-4">
@if(isset($dbProducts) && $dbProducts->count() >= 3)
    @foreach($dbProducts->take(3) as $product)
        @include('components.product-card', [
            'productName' => $product->name,
            'productPrice' => $product->price,
            'productCategory' => $product->category->category_name ?? 'Dessert',
            'productImage' => $product->image ?: 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85'
        ])
    @endforeach
@else
    @php($featured=[['Chocolate Fudge Cake',1800,'Cakes','https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85'],['Lotus Biscoff Cheesecake',850,'Cheesecakes','https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=700&q=85'],['Chocolate Swirl Cupcake',250,'Cupcakes','https://images.unsplash.com/photo-1486427944299-d1955d23e34d?w=700&q=85']])
    @foreach($featured as $item) @include('components.product-card',['productName'=>$item[0],'productPrice'=>$item[1],'productCategory'=>$item[2],'productImage'=>$item[3]]) @endforeach
@endif
</div></div></section>
<section class="section-pad blush-section"><div class="container"><div class="section-heading centered"><div><span class="eyebrow">FIND YOUR FAVOURITE</span><h2>Explore our <em>categories</em></h2><p>There is a little something for every kind of craving.</p></div></div><div class="row g-3 category-grid">
@foreach($catalog as $index=>$category)<div class="col-6 col-md-4 col-lg-3"><a class="category-tile" href="{{ route('shop',['category'=>$category[0]]) }}"><span class="category-number">0{{ $index+1 }}</span><h3>{{ $category[0] }}</h3><span>Explore <i class="bi bi-arrow-up-right"></i></span></a></div>@endforeach
</div></div></section>
<section class="section-pad"><div class="container"><div class="offer-banner"><div><span class="eyebrow">A REASON TO CELEBRATE</span><h2>Make every moment<br><em>a little sweeter.</em></h2><p>Find a treat for your next celebration or an ordinary Tuesday.</p><a href="{{ route('shop') }}" class="btn btn-light-custom">Explore Desserts</a></div><div class="offer-art"><img src="https://images.unsplash.com/photo-1550617931-e17a7b70dce2?w=800&q=85" alt="Pink frosted cupcakes"></div></div></div></section>
<section class="section-pad blush-section"><div class="container"><div class="section-heading centered"><div><span class="eyebrow">THE CRAVEABLES PROMISE</span><h2>Why choose <em>us?</em></h2></div></div><div class="row g-4 text-center"><div class="col-md-4"><div class="promise-card"><i class="bi bi-heart"></i><h3>Made with love</h3><p>Every treat is prepared with care and attention.</p></div></div><div class="col-md-4"><div class="promise-card"><i class="bi bi-stars"></i><h3>Sweet quality</h3><p>Delicious flavours and a little joy in every bite.</p></div></div><div class="col-md-4"><div class="promise-card"><i class="bi bi-box2-heart"></i><h3>Made for moments</h3><p>Find something special for sharing or keeping all to yourself.</p></div></div></div></div></section>
<section class="section-pad"><div class="container"><div class="section-heading centered"><div><span class="eyebrow">KIND WORDS</span><h2>Love at first <em>bite</em></h2></div></div><div class="row g-4"><div class="col-md-4"><blockquote class="quote-card">“The perfect little treat for our family evening.”<strong>— A happy customer</strong></blockquote></div><div class="col-md-4"><blockquote class="quote-card">“Beautiful desserts and such a lovely experience.”<strong>— A dessert lover</strong></blockquote></div><div class="col-md-4"><blockquote class="quote-card">“The chocolate cake was everyone's favourite!”<strong>— A sweet-toothed friend</strong></blockquote></div></div></div></section>
</main>
@endsection
