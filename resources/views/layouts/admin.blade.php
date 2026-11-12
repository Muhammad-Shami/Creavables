<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $adminTitle ?? 'Dashboard' }} | Craveables Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">
    <style>
        .badge-count {
            background-color: #d69a98;
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 12px;
            margin-left: auto;
        }
        .admin-sidebar nav a.active .badge-count {
            background-color: #fff;
            color: #4b3024;
        }
        .status-pill.status-pending { background-color: #fff3cd; color: #856404; }
        .status-pill.status-confirmed { background-color: #cff4fc; color: #055160; }
        .status-pill.status-preparing { background-color: #e2d9f3; color: #59359a; }
        .status-pill.status-processing { background-color: #cfe2ff; color: #084298; }
        .status-pill.status-shipped { background-color: #d1e7dd; color: #0f5132; }
        .status-pill.status-delivered { background-color: #d1e7dd; color: #0f5132; font-weight: 600; }
        .status-pill.status-cancelled { background-color: #f8d7da; color: #842029; }
        .sidebar-logout-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 13px;
            border-radius: 10px;
            color: #f8d7da;
            font-size: 12px;
            margin: 3px 0;
            background: transparent;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            transition: 0.2s;
        }
        .sidebar-logout-btn:hover {
            background: rgba(220, 53, 69, 0.2);
            color: #fff;
        }
        .stat-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
    </style>
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a class="brand-mark" href="{{ route('admin.dashboard') }}">♡ Craveables</a>
        <small>ADMIN MANAGEMENT PANEL</small>
        <nav>
            <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-grid"></i> <span>Dashboard</span>
            </a>
            <a class="{{ request()->routeIs('admin.products', 'admin.add-product', 'admin.edit-product', 'admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products') }}">
                <i class="bi bi-cake2"></i> <span>Products</span>
            </a>
            <a class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                <i class="bi bi-tags"></i> <span>Categories</span>
            </a>
            <a class="{{ request()->routeIs('admin.orders', 'admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders') }}">
                <i class="bi bi-receipt"></i> <span>Orders</span>
            </a>
            <a class="{{ request()->routeIs('admin.customers', 'admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers') }}">
                <i class="bi bi-people"></i> <span>Customers</span>
            </a>
            <a class="{{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-messages.index') }}">
                <i class="bi bi-chat-dots"></i> <span>Contact Messages</span>
                @if(isset($unreadContactCount) && $unreadContactCount > 0)
                    <span class="badge-count">{{ $unreadContactCount }}</span>
                @endif
            </a>

            <form action="{{ route('admin.logout') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="sidebar-logout-btn">
                    <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
                </button>
            </form>
        </nav>

        <a class="admin-back mt-auto" href="{{ route('home') }}">
            <i class="bi bi-arrow-left"></i> <span>View Website</span>
        </a>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" id="adminMenuToggle">
                    <i class="bi bi-list"></i>
                </button>
                <span class="fw-semibold text-dark">
                    <i class="bi bi-shield-check text-success me-1"></i> Craveables Store Management
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted d-none d-sm-inline">
                    <i class="bi bi-person-circle me-1"></i> {{ auth()->user()->name ?? 'Administrator' }}
                </span>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-shop me-1"></i> Storefront
                </a>
                <form action="{{ route('admin.logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-light border btn-sm text-danger" title="Logout">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </header>

        <main class="admin-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Please fix the errors below:
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/script.js') }}"></script>
    <script>
        // Toggle mobile sidebar
        const toggleBtn = document.getElementById('adminMenuToggle');
        const sidebar = document.querySelector('.admin-sidebar');
        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }
    </script>
</body>
</html>
