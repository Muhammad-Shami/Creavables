{{-- Send and check an SMS code for a visitor (guest checkout, custom cake advance). --}}
@php
    $pending = $pending ?? null;
    $fixedPhone = $phone ?? null;
    $shownPhone = old('phone', $pending ? \App\Services\PhoneVerificationService::display($pending) : ($fixedPhone ? \App\Services\PhoneVerificationService::display($fixedPhone) : ''));
@endphp
<form action="{{ route('phone.visitor.send') }}" method="POST" class="row g-2 align-items-start mt-1" novalidate>
    @csrf
    <div class="col-sm-7">
        <label class="visually-hidden" for="visitorPhone">Mobile number</label>
        <input type="tel" id="visitorPhone" name="phone" class="form-control @error('phone') is-invalid @enderror"
               value="{{ $shownPhone }}" placeholder="03XX XXXXXXX" maxlength="30" inputmode="tel" required
               @if($fixedPhone) readonly @endif>
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-sm-5">
        <button class="btn btn-outline-custom w-100" type="submit">{{ $pending ? 'Resend Code' : 'Send Code' }}</button>
    </div>
</form>

@if($pending)
    <form action="{{ route('phone.visitor.verify') }}" method="POST" class="row g-2 align-items-start mt-2" novalidate>
        @csrf
        <input type="hidden" name="phone" value="{{ $pending }}">
        <div class="col-sm-7">
            <label class="visually-hidden" for="visitorCode">SMS code</label>
            <input type="text" id="visitorCode" name="code" class="form-control @error('code') is-invalid @enderror"
                   inputmode="numeric" autocomplete="one-time-code" maxlength="{{ \App\Services\PhoneVerificationService::CODE_LENGTH }}"
                   placeholder="Enter the {{ \App\Services\PhoneVerificationService::CODE_LENGTH }}-digit code" required>
            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-5">
            <button class="btn btn-primary-custom w-100" type="submit">Verify</button>
        </div>
        <small class="text-muted">Sent to {{ \App\Services\PhoneVerificationService::display($pending) }}. The code expires in {{ \App\Services\PhoneVerificationService::EXPIRES_MINUTES }} minutes.</small>
    </form>
@endif
