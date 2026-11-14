<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5a3825">
    <title>{{ $adminTitle ?? 'Admin Login' }} | Creavables Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/responsive.css') }}" rel="stylesheet">
</head>
<body>
    @if(session('success') || session('error') || $errors->any())
        <div class="container site-notices" aria-live="polite">
            @if(session('success')) <div class="alert alert-success" role="status">{{ session('success') }}</div> @endif
            @if(session('error')) <div class="alert alert-danger" role="alert">{{ session('error') }}</div> @endif
            @if($errors->any()) <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
        </div>
    @endif
    @yield('content')
    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4"><a class="brand-mark footer-brand" href="{{ route('home') }}">♡ Creavables</a><p class="footer-copy mt-3">A little joy in every bite. Handcrafted desserts for your everyday cravings and special celebrations.</p></div>
                <div class="col-6 col-lg-2"><h6>Explore</h6><a href="{{ route('about') }}">About Us</a><a href="{{ route('shop') }}">Our Shop</a><a href="{{ route('contact') }}">Contact</a></div>
                <div class="col-6 col-lg-3"><h6>Customer Care</h6><a href="{{ route('login') }}">My Account</a><a href="{{ route('login') }}">My Orders</a><a href="{{ route('cart') }}">Shopping Cart</a></div>
                <div class="col-lg-3"><h6>Get in touch</h6><p class="footer-copy">Questions or a custom request?</p><a class="footer-contact-link" href="{{ route('contact') }}">Send us a message</a></div>
            </div>
            <div class="footer-bottom">© {{ date('Y') }} Creavables. All rights reserved.</div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/script.js') }}"></script>
    <script src="{{ asset('assets/js/validation.js') }}"></script>
</body>
</html>
