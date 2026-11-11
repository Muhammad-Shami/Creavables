@extends('layouts.admin-auth')
@section('content')
<main class="auth-section admin-login-bg">
    <div class="auth-card">
        <span class="eyebrow">CRAVEABLES ADMIN</span>
        <h1>Admin Login</h1>
        <p>Sign in to manage the dessert shop.</p>

        @if(session('success'))
            <div class="alert alert-success py-2 mb-3 small" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger py-2 mb-3 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info py-2 mb-3 small" role="alert">
                <i class="bi bi-info-circle-fill me-1"></i> {{ session('info') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger py-2 mb-3 small text-start" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login') }}" class="needs-validation text-start" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label" for="adminEmail">Administrator Email</label>
                <input id="adminEmail" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required placeholder="admin@craveables.com" autofocus autocomplete="email">
            </div>

            <div class="mb-3">
                <label class="form-label" for="adminPassword">Password</label>
                <input id="adminPassword" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="Password" autocomplete="current-password">
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="adminRemember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label small text-muted" for="adminRemember">Keep me signed in</label>
                </div>
            </div>

            <button class="btn btn-primary-custom w-100" type="submit">Sign In to Dashboard</button>
        </form>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
            <a class="text-link small" href="{{ route('home') }}"><i class="bi bi-arrow-left me-1"></i> Back to website</a>
            <a class="text-link small" href="{{ route('login') }}">Customer login</a>
        </div>
    </div>
</main>
@endsection
