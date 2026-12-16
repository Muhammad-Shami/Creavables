<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $adminTitle ?? 'Dashboard' }} | Craveable Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">
</head>
<body class="admin-body">
<aside class="admin-sidebar d-flex flex-column">
    <div>
        <a class="brand-mark" href="{{ route('admin.dashboard') }}">♡ Craveable</a>
        <small>ADMIN PANEL</small>
        <nav>
            <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-grid"></i> Dashboard</a>
            <a class="{{ request()->routeIs('admin.products') ? 'active' : '' }}" href="{{ route('admin.products') }}"><i class="bi bi-cake2"></i> Products</a>
            <a class="{{ request()->routeIs('admin.add-product', 'admin.edit-product') ? 'active' : '' }}" href="{{ route('admin.add-product') }}"><i class="bi bi-plus-circle"></i> Add Product</a>
            <a class="{{ request()->routeIs('admin.orders') ? 'active' : '' }}" href="{{ route('admin.orders') }}"><i class="bi bi-receipt"></i> Orders</a>
            <a class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}" href="{{ route('admin.reviews.index') }}"><i class="bi bi-star"></i> Reviews</a>
            <a class="{{ request()->routeIs('admin.custom-cake-requests*') ? 'active' : '' }}" href="{{ route('admin.custom-cake-requests') }}"><i class="bi bi-cake2"></i> Custom Cake Requests</a>
            <a class="{{ request()->routeIs('admin.customers') ? 'active' : '' }}" href="{{ route('admin.customers') }}"><i class="bi bi-people"></i> Customers</a>
            <a class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags"></i> Categories</a>
            <a class="{{ request()->routeIs('admin.dietary-tags.*') ? 'active' : '' }}" href="{{ route('admin.dietary-tags.index') }}"><i class="bi bi-shield-check"></i> Dietary Tags</a>
            <a class="{{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-messages.index') }}"><i class="bi bi-envelope"></i> Contact Messages</a>
            <a class="{{ request()->routeIs('admin.whatsapp-offers') ? 'active' : '' }}" href="{{ route('admin.whatsapp-offers') }}"><i class="bi bi-whatsapp"></i> WhatsApp Offers</a>
            <a href="{{ route('contact') }}"><i class="bi bi-chat-dots"></i> Contact Page</a>
        </nav>
    </div>

    <div class="mt-auto pt-3 px-3 border-top">
        @auth
            <div class="small text-muted mb-2">
                <i class="bi bi-person-circle me-1"></i> {{ Auth::user()->name }}
            </div>
            <form method="POST" action="{{ route('admin.logout') }}" class="mb-2">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm w-100 text-start">
                    <i class="bi bi-box-arrow-right me-1"></i> Log Out
                </button>
            </form>
        @endauth
        <a class="admin-back d-block text-start py-2" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> View Website</a>
    </div>
</aside>

<div class="admin-main">
    <header class="admin-topbar">
        <button class="btn btn-light d-lg-none" id="adminMenuToggle"><i class="bi bi-list"></i></button>
        <div class="d-flex align-items-center gap-2">
            <span class="fw-medium">Craveable Admin Portal</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            @auth
                <span class="small text-muted d-none d-md-inline">
                    <i class="bi bi-shield-check text-success me-1"></i> {{ Auth::user()->name }} (Admin)
                </span>
                <form method="POST" action="{{ route('admin.logout') }}" class="d-inline m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Logout">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </button>
                </form>
            @endauth
            <a href="{{ route('home') }}" class="text-link small">View Website</a>
        </div>
    </header>

    <main class="admin-content">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/script.js') }}"></script>
</body>
</html>
