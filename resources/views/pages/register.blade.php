
@extends('layouts.app')

@section('content')

<main class="auth-section">

    <div class="auth-card">

        <span class="eyebrow">JOIN THE SWEET SIDE</span>

        <h1>Create an account</h1>

        <p>Save your details and keep your orders together.</p>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST">
            @csrf

            <label class="form-label">Full Name</label>

            <input
                type="text"
                name="name"
                class="form-control mb-3"
                value="{{ old('name') }}"
                required
                maxlength="120"
                placeholder="Your name"
            >

            <label class="form-label">Email Address</label>

            <input
                type="email"
                name="email"
                class="form-control mb-3"
                value="{{ old('email') }}"
                required
                maxlength="150"
                placeholder="you@example.com"
            >

            <label class="form-label">Phone Number</label>

            <input
                type="tel"
                name="phone"
                class="form-control mb-3"
                value="{{ old('phone') }}"
                maxlength="30"
                placeholder="+92 3XX XXXXXXX"
            >

            <label class="form-label">Password</label>

            <input
                type="password"
                name="password"
                class="form-control mb-3"
                required
                minlength="8"
                placeholder="Create a password"
            >

            <label class="form-label">Confirm Password</label>

            <input
                type="password"
                name="password_confirmation"
                class="form-control mb-3"
                required
                minlength="8"
                placeholder="Repeat password"
            >

            <button class="btn btn-primary-custom w-100" type="submit">
                Create Account
            </button>

        </form>

        <p class="auth-bottom">
            Already registered?
            <a href="{{ route('login') }}">Login</a>
        </p>

    </div>

</main>

@endsection
