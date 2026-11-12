
@extends('layouts.admin-auth')

@section('content')
<main class="auth-section admin-login-bg">
    <div class="auth-card">
        <span class="eyebrow">CRAVEABLES ADMIN</span>
        <h1>Admin Login</h1>
        <p>Sign in to manage the dessert shop.</p>

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.authenticate') }}"
              method="POST" class="needs-validation" novalidate>
            @csrf

            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email"
                   class="form-control mb-3"
                   value="{{ old('email') }}"
                   required placeholder="Admin email">

            <label class="form-label" for="password">Password</label>
            <input type="password" id="password" name="password"
                   class="form-control mb-3"
                   required placeholder="Password">

            <button type="submit" class="btn btn-primary-custom w-100">
                Login
            </button>
        </form>

        <a class="text-link d-inline-block mt-3"
           href="{{ route('home') }}">Back to website</a>
    </div>
</main>
@endsection
