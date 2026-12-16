@extends('emails.layout')
@section('badge', 'Admin')
@section('heading', 'New customer registered')
@section('content')
    <p style="margin:0 0 12px;">A new customer just created an account.</p>
    @include('emails.partials.details', ['rows' => [
        'Name' => $user->name,
        'Email' => $user->email,
        'Phone' => $user->phone,
        'Registered' => now()->format('d M Y, h:i A'),
    ]])
    @include('emails.partials.button', ['url' => $adminUrl, 'label' => 'View customer'])
@endsection
