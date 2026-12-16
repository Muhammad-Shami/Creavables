@extends('emails.layout')
@section('preheader', 'Use this link to choose a new password.')
@section('badge', 'Security')
@section('heading', 'Reset your password')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $user->name }}, we received a request to reset the password for your Craveable account.</p>
    @include('emails.partials.button', ['url' => $resetUrl, 'label' => 'Choose a new password'])
    <p style="margin:0 0 12px;">This link expires in {{ $expiresIn }} minutes and can only be used once.</p>
    <p style="margin:0 0 12px;color:#88766e;font-size:13px;">If the button doesn't work, copy this link into your browser:<br><a href="{{ $resetUrl }}" style="color:#5A3825;word-break:break-all;">{{ $resetUrl }}</a></p>
    <p style="margin:0;color:#88766e;font-size:13px;">If you didn't ask to reset your password, you can ignore this email. Your password will stay the same.</p>
@endsection
