@extends('layouts.app')
@section('content')
<main class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">JOIN THE SWEET SIDE</span>
        <h1>Create an account</h1>
        <p>Save your details and keep your orders together.</p>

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

        @if($errors->any())
            <div class="alert alert-danger py-2 mb-3 small text-start" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="needs-validation text-start" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label" for="regName">Full Name</label>
                <input id="regName" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required placeholder="Your full name" autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label" for="regEmail">Email Address</label>
                <input id="regEmail" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required placeholder="you@example.com">
            </div>

            <div class="mb-3">
                <label class="form-label" for="regPhone">Phone Number</label>
                <input id="regPhone" type="text" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="+92 3XX XXXXXXX">
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="6" placeholder="Create a password (min 6 characters)">
            </div>

            <div class="mb-3">
                <label class="form-label" for="confirmPassword">Confirm Password</label>
                <input id="confirmPassword" type="password" name="password_confirmation" class="form-control" required placeholder="Repeat password">
            </div>

            <button class="btn btn-primary-custom w-100 mt-2" type="submit">Create Account</button>
        </form>

        <p class="auth-bottom mt-3">Already registered? <a href="{{ route('login') }}">Login</a></p>
    </div>
</main>
@endsection
