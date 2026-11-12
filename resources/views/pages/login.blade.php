
@extends('layouts.app')

@section('content')

<main class="auth-section">

    <div class="auth-card">

        <span class="eyebrow">WELCOME BACK</span>

        <h1>Good to see you</h1>

        <p>Sign in to continue to your Creavables account.</p>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('login.authenticate') }}" method="POST">

            @csrf

            <label class="form-label">Email Address</label>

            <input
                type="email"
                name="email"
                class="form-control mb-3"
                value="{{ old('email') }}"
                required
                placeholder="Enter your email"
            >

            <label class="form-label">Password</label>

            <input
                type="password"
                name="password"
                class="form-control mb-3"
                required
                placeholder="Enter your password"
            >

            <button class="btn btn-primary-custom w-100" type="submit">
                Login
            </button>

        </form>

        <p class="auth-bottom">
            Don't have an account?
            <a href="{{ route('register') }}">Create one</a>
        </p>

    </div>

</main>

@endsection
