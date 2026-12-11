<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#5a3825">
    <meta name="description" content="Discover handcrafted cakes, cupcakes and desserts at Craveable. Order something sweet for every celebration.">
    <title>{{ !empty($pageTitle) ? $pageTitle.' | Craveable' : 'Craveable — A little joy in every bite' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/responsive.css') }}" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand brand-mark" href="{{ route('home') }}" aria-label="Craveable home"><span class="brand-icon" aria-hidden="true">♡</span> Craveable</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('shop') ? 'active' : '' }}" href="{{ route('shop') }}">Shop</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('custom-cake.*') ? 'active' : '' }}" href="{{ route('custom-cake.create') }}">Customize Cake</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('cake-designer.*') ? 'active' : '' }}" href="{{ route('cake-designer.create') }}">Cake Designer</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.login') }}">Admin Portal</a></li>
            </ul>
            <div class="nav-actions d-flex align-items-center gap-3">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a class="btn btn-outline-custom btn-sm py-1 px-2" href="{{ route('admin.dashboard') }}" title="Admin Dashboard">
                            <i class="bi bi-shield-lock me-1"></i> Admin
                        </a>
                        <form method="POST" action="{{ route('admin.logout') }}" class="d-inline m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Logout" style="font-size: 0.8rem;">
                                <i class="bi bi-box-arrow-right"></i>
                            </button>
                        </form>
                    @else
                        <a class="nav-icon text-decoration-none d-flex align-items-center gap-1" href="{{ route('my-account') }}" aria-label="My Account" title="{{ Auth::user()->name }}">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-md-inline small fw-semibold text-dark">{{ \Illuminate\Support\Str::words(Auth::user()->name, 1, '') }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="d-inline m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Logout" style="font-size: 0.8rem;">
                                <i class="bi bi-box-arrow-right"></i>
                            </button>
                        </form>
                    @endif
                @else
                    <a class="nav-icon" href="{{ route('login') }}" aria-label="Account" title="Sign In"><i class="bi bi-person"></i></a>
                @endauth

                @php
                    $cartCount = array_sum((array) session('cart', []));
                @endphp

                <a class="nav-icon cart-nav" href="{{ route('cart') }}" aria-label="Shopping cart">
                    <i class="bi bi-bag"></i>
                    <span class="cart-count" data-cart-count>{{ $cartCount }}</span>
                </a>
                <a class="btn btn-primary-custom btn-sm" href="{{ route('shop') }}">Order Now</a>
            </div>
        </div>
    </div>
</nav>

@if(session('success') || session('error') || $errors->any())
    <div class="container site-notices" aria-live="polite">
        @if(session('success')) <div class="alert alert-success alert-dismissible fade show" role="status">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div> @endif
        @if(session('error')) <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div> @endif
        @if($errors->any()) <div class="alert alert-danger" role="alert"><strong>Please review the following:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    </div>
@endif

@yield('content')

<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4"><a class="brand-mark footer-brand" href="{{ route('home') }}">♡ Craveable</a><p class="footer-copy mt-3">A little joy in every bite. Handcrafted desserts for your everyday cravings and special celebrations.</p></div>
            <div class="col-6 col-lg-2"><h6>Explore</h6><a href="{{ route('about') }}">About Us</a><a href="{{ route('shop') }}">Our Shop</a><a href="{{ route('contact') }}">Contact</a></div>
            <div class="col-6 col-lg-3"><h6>Customer Care</h6><a href="{{ route('my-account') }}">My Account</a><a href="{{ route('my-orders') }}">My Orders</a><a href="{{ route('cart') }}">Shopping Cart</a><a href="{{ route('admin.login') }}">Admin Portal</a></div>
            <div class="col-lg-3"><h6>Get in touch</h6><p class="footer-copy">Have a question or a special request?</p><a class="footer-contact-link" href="{{ route('contact') }}"><i class="bi bi-chat-heart me-2"></i>Send us a message</a></div>
        </div>
        <div class="footer-bottom">© {{ date('Y') }} Craveable. All rights reserved.</div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/script.js') }}"></script>
<script src="{{ asset('assets/js/validation.js') }}"></script>
@stack('scripts')
</body>
</html>
