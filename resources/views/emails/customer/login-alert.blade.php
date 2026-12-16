@extends('emails.layout')
@section('preheader', 'A new device signed in to your account.')
@section('badge', 'Security')
@section('heading', 'New sign-in to your account')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $user->name }}, your Craveable account was just signed in to from a device we haven't seen before.</p>
    @include('emails.partials.details', ['rows' => [
        'Device' => $device['browser'] ?? 'Unknown',
        'IP address' => $device['ip'] ?? 'Unknown',
        'Time' => $device['time'] ?? now()->format('d M Y, h:i A'),
    ]])
    <p style="margin:0 0 12px;">If this was you, there is nothing else to do.</p>
    <p style="margin:0 0 4px;"><strong>Wasn't you?</strong> Reset your password right away to secure your account.</p>
    @include('emails.partials.button', ['url' => route('password.request'), 'label' => 'Reset my password', 'color' => '#bd5c5c'])
@endsection
