@extends('layouts.app')

@section('content')
<main class="auth-section">
    <div class="auth-card">

        <span class="eyebrow">ACCOUNT HELP</span>

        <h1>Forgot your password?</h1>

        <p>Enter the email you registered with and we'll send you a link to choose a new password.</p>

        <form action="{{ route('password.email') }}" method="POST" novalidate>
            @csrf

            <div class="mb-3 text-start">
                <label class="form-label" for="forgotEmail">Email Address</label>
                <input
                    id="forgotEmail"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control"
                    required
                    autocomplete="email"
                    autofocus
                    placeholder="Enter your email"
                >
            </div>

            <button class="btn btn-primary-custom w-100" type="submit">
                Send reset link
            </button>
        </form>

        <p class="auth-bottom mt-3">
            Remembered it?
            <a href="{{ route('login') }}">Back to login</a>
        </p>

    </div>
</main>
@endsection
