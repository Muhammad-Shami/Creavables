
@extends('layouts.app')

@section('content')
<main class="auth-section">
    <div class="auth-card">

        <span class="eyebrow">WELCOME BACK</span>

        <h1>Good to see you</h1>

        <p>Sign in to continue to your Craveable account.</p>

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

        @if (session('info'))
            <div class="alert alert-info py-2 mb-3 small" role="alert">
                {{ session('info') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger py-2 mb-3 small" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ route('login.authenticate') }}"
            method="POST"
            class="needs-validation"
            novalidate
        >
            @csrf

            <div class="mb-3 text-start">
                <label class="form-label" for="loginEmail">
                    Email Address
                </label>

                <input
                    id="loginEmail"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control"
                    required
                    autocomplete="email"
                    autofocus
                    placeholder="Enter your email"
                >
                <div class="invalid-feedback text-start">Please enter a valid email address, like name@example.com.</div>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label" for="loginPassword">
                    Password
                </label>

                <input
                    id="loginPassword"
                    type="password"
                    name="password"
                    class="form-control"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                >
                <div class="invalid-feedback text-start">Please enter your password.</div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check text-start">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remember"
                        id="rememberMe"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}
                    >

                    <label class="form-check-label small text-muted" for="rememberMe">
                        Remember me
                    </label>
                </div>

                <a href="{{ route('password.request') }}" class="text-link small">
                    Forgot password?
                </a>
            </div>

            <button class="btn btn-primary-custom w-100" type="submit">
                Login
            </button>
        </form>

        <p class="auth-bottom mt-3">
            Don't have an account?
            <a href="{{ route('register') }}">Create one</a>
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
