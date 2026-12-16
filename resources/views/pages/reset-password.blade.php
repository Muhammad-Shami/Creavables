@extends('layouts.app')

@section('content')
<main class="auth-section">
    <div class="auth-card">

        <span class="eyebrow">ACCOUNT HELP</span>

        <h1>Choose a new password</h1>

        <p>Your new password must be at least 8 characters long.</p>

        <form action="{{ route('password.update') }}" method="POST" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="mb-3 text-start">
                <label class="form-label" for="resetEmail">Email Address</label>
                <input
                    id="resetEmail"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    class="form-control"
                    required
                    autocomplete="email"
                >
            </div>

            <div class="mb-3 text-start">
                <label class="form-label" for="resetPassword">New Password</label>
                <input
                    id="resetPassword"
                    type="password"
                    name="password"
                    class="form-control"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    autofocus
                >
            </div>

            <div class="mb-3 text-start">
                <label class="form-label" for="resetPasswordConfirm">Confirm New Password</label>
                <input
                    id="resetPasswordConfirm"
                    type="password"
                    name="password_confirmation"
                    class="form-control"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
            </div>

            <button class="btn btn-primary-custom w-100" type="submit">
                Reset password
            </button>
        </form>

        <p class="auth-bottom mt-3">
            <a href="{{ route('password.request') }}">Request a new link</a>
        </p>

    </div>
</main>
@endsection
