
@extends('layouts.admin-auth')

@section('content')
<main class="auth-section admin-login-bg">
    <div class="auth-card">
        <span class="eyebrow">CREAVABLES ADMIN</span>
        <h1>Admin Login</h1>
        <p>Sign in to manage the dessert shop.</p>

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
            <div class="alert alert-danger py-2 mb-3 small text-start" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.authenticate') }}"
              method="POST"
              class="needs-validation text-start"
              novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label" for="email">Administrator Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control"
                    required
                    placeholder="Admin email"
                    autocomplete="email"
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                    placeholder="Password"
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn btn-primary-custom w-100">
                Sign In to Dashboard
            </button>
        </form>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
            <a class="text-link small" href="{{ route('home') }}">
                Back to website
            </a>

            <a class="text-link small" href="{{ route('login') }}">
                Customer login
            </a>
        </div>
    </div>
</main>
@endsection
