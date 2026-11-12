
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'YOUR CRAVEABLES SPACE',
    'heading' => 'My Account',
    'subheading' => 'Your profile and account shortcuts.'
])

<main class="section-pad">
    <div class="container">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">

            <div class="col-lg-4">
                <div class="account-card text-center">

                    <div class="avatar-circle">
                        <i class="bi bi-person"></i>
                    </div>

                    <h3>{{ Auth::user()->name }}</h3>

                    <p class="text-muted">
                        {{ Auth::user()->email }}
                    </p>

                    <span class="status-pill">
                        Customer Account
                    </span>

                </div>
            </div>

            <div class="col-lg-8">

                <div class="row g-3">

                    <div class="col-md-6">
                        <a class="account-link-card"
                           href="{{ route('my-orders') }}">

                            <i class="bi bi-box-seam"></i>
                            <h3>My Orders</h3>
                            <p>View your order history and status.</p>

                        </a>
                    </div>

                    <div class="col-md-6">
                        <a class="account-link-card"
                           href="{{ route('cart') }}">

                            <i class="bi bi-bag-heart"></i>
                            <h3>Shopping Cart</h3>
                            <p>Review the desserts in your bag.</p>

                        </a>
                    </div>

                </div>

                <!-- Edit Profile -->

                <div class="form-panel mt-4">

                    <h2>Edit Profile</h2>

                    <form action="{{ route('my-account.update') }}"
                          method="POST">

                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>

                            <input
                                type="text"
                                name="name"
                                class="form-control"
                                value="{{ old('name', Auth::user()->name) }}"
                                required
                                maxlength="120"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>

                            <input
                                type="email"
                                class="form-control"
                                value="{{ Auth::user()->email }}"
                                readonly
                            >

                            <small class="text-muted">
                                Email address cannot be changed here.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>

                            <input
                                type="text"
                                name="phone"
                                class="form-control"
                                value="{{ old('phone', Auth::user()->phone) }}"
                                maxlength="30"
                            >
                        </div>

                        <button type="submit"
                                class="btn btn-primary-custom">
                            <i class="bi bi-save me-2"></i>
                            Save Changes
                        </button>

                    </form>

                </div>

                <!-- Change Password -->

                <div class="form-panel mt-4">

                    <h2>Change Password</h2>

                    <p class="text-muted">
                        Update your password to keep your account secure.
                    </p>

                    <form action="{{ route('my-account.change-password') }}"
                          method="POST">

                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">
                                Current Password
                            </label>

                            <input
                                type="password"
                                name="current_password"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                New Password
                            </label>

                            <input
                                type="password"
                                name="new_password"
                                class="form-control"
                                minlength="8"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Confirm New Password
                            </label>

                            <input
                                type="password"
                                name="new_password_confirmation"
                                class="form-control"
                                minlength="8"
                                required
                            >
                        </div>

                        <button type="submit"
                                class="btn btn-primary-custom">
                            <i class="bi bi-shield-lock me-2"></i>
                            Update Password
                        </button>

                    </form>

                </div>

                <!-- Account Information -->

                <div class="form-panel mt-4">

                    <h2>Account Information</h2>

                    <p>
                        <strong>Full Name:</strong>
                        {{ Auth::user()->name }}
                    </p>

                    <p>
                        <strong>Email:</strong>
                        {{ Auth::user()->email }}
                    </p>

                    <p class="mb-0">
                        <strong>Phone:</strong>
                        {{ Auth::user()->phone ?: 'Not provided' }}
                    </p>

                    <div class="mt-4">

                        <form action="/logout" method="POST">
                            @csrf

                            <button type="submit"
                                    class="btn btn-primary-custom">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                Logout
                            </button>
                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>
</main>

@endsection
