@extends('emails.layout')
@section('preheader', 'Confirm your email address to sign in to Craveable.')
@section('badge', 'Verify')
@section('heading', 'Verify your email address')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $user->name }}, please confirm that <strong>{{ $user->email }}</strong> is your email address. You'll need to verify it before you can sign in to your Craveable account.</p>
    @include('emails.partials.button', ['url' => $verificationUrl, 'label' => 'Verify my email'])
    @if($code)
        <p style="margin:0 0 8px;">Or enter this code on the verification page:</p>
        <p style="margin:0 0 16px;font-size:28px;font-weight:bold;letter-spacing:6px;color:#5A3825;background:#FFF8F0;border-radius:10px;padding:12px 0;text-align:center;">{{ $code }}</p>
    @endif
    <p style="margin:0 0 12px;">This link expires in {{ $expiresIn }} minutes.</p>
    <p style="margin:0 0 12px;color:#88766e;font-size:13px;">If the button doesn't work, copy this link into your browser:<br><a href="{{ $verificationUrl }}" style="color:#5A3825;word-break:break-all;">{{ $verificationUrl }}</a></p>
    <p style="margin:0;color:#88766e;font-size:13px;">If you didn't create a Craveable account, you can ignore this email.</p>
@endsection
