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

        <p class="small text-muted">Didn't receive it?</p>
        <form action="{{ route('verification.send') }}" method="POST">
            @csrf
            <button class="btn btn-primary-custom w-100" type="submit" id="resendButton" data-wait="{{ $wait }}">Resend Verification Email</button>
        </form>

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
