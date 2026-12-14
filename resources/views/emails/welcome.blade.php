@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;color:#5A3825;margin-top:0;">Welcome, {{ $user->name }}!</h1>
    <p>Thank you for creating an account with {{ config('app.name') }}. You can now track your orders, leave reviews and check out faster.</p>
    @include('emails.partials.button', ['url' => route('shop'), 'text' => 'Start shopping'])
    <p style="color:#88766e;font-size:13px;">If you did not create this account, you can ignore this email.</p>
@endsection
