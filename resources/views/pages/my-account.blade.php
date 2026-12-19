
@extends('layouts.app')

@section('content')

@include('components.page-hero', [
    'eyebrow' => 'YOUR CRAVEABLE SPACE',
    'heading' => 'My Account',
    'subheading' => 'Welcome back, ' . ($user->name ?? 'Customer') . '! Your profile and account shortcuts.'
])

<main class="section-pad">
    <div class="container">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">

            {{-- Customer Profile Card --}}
            <div class="col-lg-4">
                <div class="account-card text-center p-4">

                    <div class="avatar-circle mx-auto mb-3">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <h3>{{ $user->name ?? 'Customer' }}</h3>

                    <p class="text-muted">
                        {{ $user->email ?? '' }}
                    </p>

                    <span class="status-pill">
                        Customer Account
                    </span>

                    <hr class="my-3">

                    <div class="text-start small text-muted mb-3">

                        <div class="d-flex justify-content-between py-1">
                            <span>User ID:</span>
                            <strong class="text-dark">
                                #{{ $user->user_id ?? '' }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between py-1">
                            <span>Member Since:</span>
                            <strong class="text-dark">
                                {{ $user->created_at ? $user->created_at->format('M d, Y') : 'N/A' }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between py-1">
                            <span>Total Orders:</span>
                            <strong class="text-dark">
                                {{ $orderCount ?? 0 }}
                            </strong>
                        </div>

                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-box-arrow-right me-1"></i>
                            Log Out
                        </button>
                    </form>

                </div>
            </div>

            {{-- Account Details and Forms --}}
            <div class="col-lg-8">

                {{-- Account Shortcuts --}}
                <div class="row g-3">

                    <div class="col-md-6">
                        <a class="account-link-card" href="{{ route('my-orders') }}">
                            <i class="bi bi-box-seam"></i>
                            <h3>My Orders</h3>
                            <p>
                                View your order history and status
                                ({{ $orderCount ?? 0 }} total).
                            </p>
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

                {{-- Edit Profile --}}
                <div class="form-panel mt-4">

                    <h2>Edit Profile</h2>

                    <form action="{{ route('my-account.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label" for="profileName">
                                Full Name
                            </label>

                            <input
                                type="text"
                                id="profileName"
                                name="name"
                                class="form-control"
                                value="{{ old('name', $user->name) }}"
                                required
                                maxlength="120"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profileEmail">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="profileEmail"
                                class="form-control"
                                value="{{ $user->email }}"
                                readonly
                            >

                            <small class="text-muted">
                                Email address cannot be changed here.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profilePhone">
                                Phone Number
                                @if (!\App\Services\PhoneVerificationService::enabled())
                                @elseif ($user->phone_verified_at)
                                    <span class="badge bg-success ms-1"><i class="bi bi-patch-check-fill"></i> Verified</span>
                                @else
                                    <span class="badge bg-warning text-dark ms-1">Unverified</span>
                                @endif
                            </label>

                            <input
                                type="tel"
                                id="profilePhone"
                                name="phone"
                                class="form-control @error('phone') is-invalid @enderror"
                                value="{{ old('phone', \App\Services\PhoneVerificationService::display($user->phone)) }}"
                                maxlength="30"
                                inputmode="tel"
                                required
                            >
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror

                            @if (!\App\Services\PhoneVerificationService::enabled())
                            @elseif ($user->pending_phone)
                                <small class="d-block mt-1 text-warning-emphasis">
                                    New number {{ \App\Services\PhoneVerificationService::display($user->pending_phone) }} is waiting for verification.
                                    <a href="{{ route('phone.verify.notice') }}">Enter the SMS code</a>
                                </small>
                            @elseif (!$user->phone_verified_at)
                                <small class="d-block mt-1"><a href="{{ route('phone.verify.notice') }}">Verify your phone number</a> to place orders.</small>
                            @else
                                <small class="text-muted d-block mt-1">Changing your number needs a new SMS code.</small>
                            @endif
                        </div>

                        <button type="submit" class="btn btn-primary-custom">
                            <i class="bi bi-save me-2"></i>
                            Save Changes
                        </button>

                    </form>
                </div>

                {{-- Change Password --}}
                <div class="form-panel mt-4">

                    <h2>Change Password</h2>

                    <p class="text-muted">
                        Update your password to keep your account secure.
                    </p>

                    <form action="{{ route('my-account.change-password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label" for="currentPassword">
                                Current Password
                            </label>

                            <input
                                type="password"
                                id="currentPassword"
                                name="current_password"
                                class="form-control"
                                required
                                autocomplete="current-password"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="newPassword">
                                New Password
                            </label>

                            <input
                                type="password"
                                id="newPassword"
                                name="new_password"
                                class="form-control"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="confirmNewPassword">
                                Confirm New Password
                            </label>

                            <input
                                type="password"
                                id="confirmNewPassword"
                                name="new_password_confirmation"
                                class="form-control"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <button type="submit" class="btn btn-primary-custom">
                            <i class="bi bi-shield-lock me-2"></i>
                            Update Password
                        </button>

                    </form>
                </div>

            </div>
        </div>
    </div>
</main>
@endsection
