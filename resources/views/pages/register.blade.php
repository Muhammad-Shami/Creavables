
@extends('layouts.app')

@section('content')
<main class="auth-section">
    <div class="auth-card">

        <span class="eyebrow">JOIN THE SWEET SIDE</span>

        <h1>Create an account</h1>

        <p>Save your details and keep your orders together.</p>

        @if (session('success'))
            <div class="alert alert-success py-2 mb-3 small" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger py-2 mb-3 small" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger py-2 mb-3 small text-start" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('register.store') }}"
            class="needs-validation text-start"
            novalidate
        >
            @csrf

            <div class="mb-3">
                <label class="form-label" for="regName">Full Name</label>

                <input
                    id="regName"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="form-control"
                    required
                    maxlength="120"
                    placeholder="Your full name"
                    autocomplete="name"
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="regEmail">Email Address</label>

                <input
                    id="regEmail"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control"
                    required
                    maxlength="150"
                    placeholder="you@example.com"
                    autocomplete="email"
                >
                <div class="invalid-feedback text-start">Please enter a valid email address, like name@example.com.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="regPhone">Mobile Number</label>

                <input
                    id="regPhone"
                    type="tel"
                    name="phone"
                    value="{{ old('phone') }}"
                    class="form-control @error('phone') is-invalid @enderror"
                    maxlength="30"
                    placeholder="03XX XXXXXXX"
                    autocomplete="tel"
                    inputmode="tel"
                    required
                    pattern="\s*(\+92|0092|92|0)[\s\-]?3[0-9]{2}[\s\-]?[0-9]{7}\s*"
                >
                <div class="invalid-feedback text-start">@error('phone'){{ $message }}@else Enter a Pakistani mobile number, like 03001234567 or +923001234567. @enderror</div>
                @if(\App\Services\PhoneVerificationService::enabled())<small class="text-muted d-block text-start">We will send a code by SMS to verify this number.</small>@endif
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>

                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control"
                    required
                    minlength="8"
                    placeholder="Create a password (min 8 characters)"
                    autocomplete="new-password"
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="confirmPassword">
                    Confirm Password
                </label>

                <input
                    id="confirmPassword"
                    type="password"
                    name="password_confirmation"
                    class="form-control"
                    required
                    minlength="8"
                    placeholder="Repeat your password"
                    autocomplete="new-password"
                >
            </div>

            <button class="btn btn-primary-custom w-100 mt-2" type="submit">
                Create Account
            </button>
        </form>

        <p class="auth-bottom mt-3">
            Already registered?
            <a href="{{ route('login') }}">Login</a>
        </p>

        <div class="pt-2 border-top mt-3">
            <small class="text-muted">
                Staff or Store Manager?
                <a href="{{ route('admin.login') }}" class="text-link">
                    Admin Portal
                </a>
            </small>
        </div>

    </div>
</main>
@endsection
