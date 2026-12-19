@extends('layouts.app')

@php
    use App\Services\PhoneVerificationService as Phones;
    $isVerified = $user->phone_verified_at && !$user->pending_phone;
@endphp

@section('content')
<main class="auth-section">
    <div class="auth-card">
        <span class="eyebrow">{{ $user->pending_phone ? 'NEW NUMBER' : 'ACCOUNT ACTIVATION' }}</span>
        <h1>Verify your phone</h1>

        @if ($isVerified)
            <p>Your number <strong>{{ Phones::display($user->phone) }}</strong> is verified. <span class="badge bg-success">Verified</span></p>
        @elseif ($target)
            <p>We will send a {{ Phones::CODE_LENGTH }}-digit code by SMS to <strong>{{ Phones::display($target) }}</strong>. The code expires after {{ Phones::EXPIRES_MINUTES }} minutes.</p>
            @if ($user->pending_phone && $user->phone_verified_at)
                <p class="small text-muted">Until you verify it, your current number <strong>{{ Phones::display($user->phone) }}</strong> stays on your account.</p>
            @endif
        @else
            <p>Add your mobile number so we can send you a verification code by SMS.</p>
        @endif

        @foreach(['info' => 'info', 'success' => 'success', 'error' => 'danger'] as $key => $style)
            @if(session($key))<div class="alert alert-{{ $style }} py-2 mb-3 small" role="alert">{{ session($key) }}</div>@endif
        @endforeach

        @if (!$isVerified && $target)
            @if ($codeSent)
                <form action="{{ route('phone.verify.confirm') }}" method="POST" class="mb-3" novalidate>
                    @csrf
                    <label class="form-label" for="code">Verification code</label>
                    <input type="text" id="code" name="code" class="form-control text-center fs-4 @error('code') is-invalid @enderror"
                           inputmode="numeric" autocomplete="one-time-code" maxlength="{{ Phones::CODE_LENGTH }}"
                           pattern="[0-9]*" placeholder="••••••" required autofocus>
                    @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <button class="btn btn-primary-custom w-100 mt-3" type="submit">Verify</button>
                </form>
            @endif

            <form action="{{ route('phone.verify.send') }}" method="POST">
                @csrf
                <button class="btn {{ $codeSent ? 'btn-outline-custom' : 'btn-primary-custom' }} w-100" type="submit" id="resendButton" data-wait="{{ $wait }}">
                    {{ $codeSent ? 'Resend Code' : 'Send Code' }}
                </button>
            </form>
        @endif

        <details class="mt-3 text-start" @if(!$target || $errors->has('phone')) open @endif>
            <summary class="small">{{ $target ? 'Use a different number' : 'Add your mobile number' }}</summary>
            <form action="{{ route('phone.verify.send') }}" method="POST" class="mt-2" novalidate>
                @csrf
                <input type="tel" name="phone" class="form-control mb-1 @error('phone') is-invalid @enderror" value="{{ old('phone') }}"
                       placeholder="03XX XXXXXXX" maxlength="30" inputmode="tel" required>
                @error('phone')<div class="invalid-feedback d-block mb-1">{{ $message }}</div>@enderror
                <button class="btn btn-outline-custom w-100 mt-2" type="submit">Save and send code</button>
            </form>
        </details>

        @if ($user->pending_phone && $user->phone_verified_at)
            <form action="{{ route('phone.verify.cancel-change') }}" method="POST" class="mt-2">
                @csrf
                <button class="btn btn-link btn-sm p-0" type="submit">Keep my current number instead</button>
            </form>
        @endif

        <form action="{{ route('logout') }}" method="POST" class="auth-bottom mt-3">
            @csrf
            <button class="btn btn-link btn-sm p-0" type="submit">Sign out</button>
        </form>
    </div>
</main>
@endsection

@push('scripts')
<script>
    // Count down the pause between codes. The server enforces it too.
    (() => {
        const button = document.getElementById('resendButton');
        if (!button) return;
        let wait = Number(button.dataset.wait);
        const label = button.textContent.trim();
        const tick = () => {
            button.disabled = wait > 0;
            button.textContent = wait > 0 ? `Resend in ${wait}s` : label;
            if (wait-- > 0) setTimeout(tick, 1000);
        };
        tick();
    })();
</script>
@endpush
