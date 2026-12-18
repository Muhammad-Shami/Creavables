@extends('layouts.app')

@section('content')
<main class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">ONE LAST STEP</span>
        <h1>Check your email</h1>
        <p>Open the email we sent to <strong>{{ $email }}</strong> and press <strong>Verify Email Address</strong>. The link works once and expires after 60 minutes.</p>

        @foreach(['info' => 'info', 'success' => 'success', 'error' => 'danger'] as $key => $style)
            @if(session($key))<div class="alert alert-{{ $style }} py-2 mb-3 small" role="alert">{{ session($key) }}</div>@endif
        @endforeach

        @if($problem)
            <div class="alert alert-danger py-2 mb-3 small" role="alert">Our email provider could not deliver to <strong>{{ $email }}</strong>. The address may be mistyped or unable to receive mail. Please correct it below.</div>
        @endif

        <p class="small text-muted mb-1">Didn't receive it?</p>
        <p class="small text-muted">Check your <strong>Spam</strong>, <strong>Promotions</strong> and <strong>Updates</strong> folders, then wait a minute and press resend. Check that <strong>{{ $email }}</strong> is spelled correctly.</p>
        <form action="{{ route('verification.send') }}" method="POST">
            @csrf
            <button class="btn btn-primary-custom w-100" type="submit" id="resendButton" data-wait="{{ $wait }}">Resend Verification Email</button>
        </form>

        <details class="mt-3 text-start" @if($problem || $errors->has('email')) open @endif>
            <summary class="small">Wrong email address? Change it</summary>
            <form action="{{ route('verification.change') }}" method="POST" class="mt-2">
                @csrf
                <input type="email" name="email" class="form-control mb-1 @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="Your correct email address" required>
                @error('email')<div class="invalid-feedback d-block mb-1">{{ $message }}</div>@enderror
                <button class="btn btn-outline-custom w-100 mt-2" type="submit">Update and send link</button>
            </form>
        </details>

        <p class="auth-bottom mt-3">Already verified? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</main>
@endsection

@push('scripts')
<script>
    // Count down the one-minute pause between emails. The server enforces it too.
    (() => {
        const button = document.getElementById('resendButton');
        let wait = Number(button.dataset.wait);
        const label = button.textContent;
        const tick = () => {
            button.disabled = wait > 0;
            button.textContent = wait > 0 ? `Resend in ${wait}s` : label;
            if (wait-- > 0) setTimeout(tick, 1000);
        };
        tick();
    })();
</script>
@endpush
