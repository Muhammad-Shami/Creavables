@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'YOUR CRAVEABLES SPACE',
    'heading' => 'My Account',
    'subheading' => 'Welcome back, ' . ($user->name ?? 'Customer') . '! Your profile and account shortcuts.'
])
<main class="section-pad">
    <div class="container">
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

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="account-card text-center p-4">
                    <div class="avatar-circle mx-auto mb-3">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <h3 class="mb-1">{{ $user->name ?? 'Customer' }}</h3>
                    <p class="text-muted mb-2">{{ $user->email ?? '' }}</p>
                    <span class="status-pill text-uppercase">{{ $user->role ?? 'customer' }}</span>

                    <hr class="my-3">

                    <div class="text-start small text-muted mb-3">
                        <div class="d-flex justify-content-between py-1">
                            <span>User ID:</span>
                            <strong class="text-dark">#{{ $user->user_id ?? '' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span>Member Since:</span>
                            <strong class="text-dark">{{ $user->created_at ? $user->created_at->format('M d, Y') : 'N/A' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span>Total Orders:</span>
                            <strong class="text-dark">{{ $orderCount ?? 0 }}</strong>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-box-arrow-right me-1"></i> Log Out
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="row g-3">
                    <div class="col-md-6">
                        <a class="account-link-card" href="{{ route('my-orders') }}">
                            <i class="bi bi-box-seam"></i>
                            <h3>My Orders</h3>
                            <p>View your order history and status ({{ $orderCount ?? 0 }} total).</p>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a class="account-link-card" href="{{ route('cart') }}">
                            <i class="bi bi-bag-heart"></i>
                            <h3>Shopping Cart</h3>
                            <p>Review the desserts waiting in your bag.</p>
                        </a>
                    </div>
                </div>

                <div class="form-panel mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">Profile Information</h2>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active Account</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-1">Full Name</label>
                            <div class="form-control bg-light">{{ $user->name ?? 'N/A' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-1">Email Address</label>
                            <div class="form-control bg-light">{{ $user->email ?? 'N/A' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-1">Phone Number</label>
                            <div class="form-control bg-light">{{ $user->phone ?: 'Not provided' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-1">Account Role</label>
                            <div class="form-control bg-light text-capitalize">{{ $user->role ?? 'customer' }}</div>
                        </div>
                    </div>

                    <p class="text-muted small mt-4 mb-0">
                        <i class="bi bi-shield-check text-success me-1"></i> Your personal details are securely encrypted and protected under role-based access control.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
