<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ !empty($pageTitle) ? $pageTitle.' | Craveables' : 'Craveables – Made to Satisfy Your Sweet Cravings!' }}</title>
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
        <a class="navbar-brand brand-mark" href="{{ route('home') }}"><span class="brand-icon">♡</span> Craveables</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('shop') ? 'active' : '' }}" href="{{ route('shop') }}">Shop</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('custom-cake.*') ? 'active' : '' }}" href="{{ route('custom-cake.create') }}">Customize Cake</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Admin Dashboard</a></li>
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
                    <span class="cart-count">{{ $cartCount }}</span>
                </a>
                <a class="btn btn-primary-custom btn-sm" href="{{ route('shop') }}">Order Now</a>
            </div>
        </div>
    </div>
</nav>

@yield('content')

<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4"><a class="brand-mark footer-brand" href="{{ route('home') }}">♡ Craveables</a><p class="footer-copy mt-3">Made to Satisfy Your Sweet Cravings! Freshly loved desserts for every little celebration.</p></div>
            <div class="col-6 col-lg-2"><h6>Explore</h6><a href="{{ route('about') }}">About Us</a><a href="{{ route('shop') }}">Our Shop</a><a href="{{ route('contact') }}">Contact</a></div>
            <div class="col-6 col-lg-3"><h6>Customer Care</h6><a href="{{ route('my-account') }}">My Account</a><a href="{{ route('my-orders') }}">My Orders</a><a href="{{ route('cart') }}">Shopping Cart</a><a href="{{ route('admin.login') }}">Admin Portal</a></div>
            <div class="col-lg-3"><h6>Get in touch</h6><p class="footer-copy mb-2"><i class="bi bi-envelope me-2"></i>hello@craveables.example</p><p class="footer-copy"><i class="bi bi-telephone me-2"></i>+92 300 0000000</p><div class="social-links"><a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a><a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a><a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a></div></div>
        </div>
        <div class="footer-bottom">© {{ date('Y') }} Craveables. All rights reserved.</div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/script.js') }}"></script>
<script src="{{ asset('assets/js/validation.js') }}"></script>
</body>
</html>
