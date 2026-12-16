@extends('emails.layout')
@section('preheader', 'Your Craveable account is ready.')
@section('heading', 'Welcome to Craveable, ' . $user->name . '!')
@section('content')
    <p style="margin:0 0 12px;">Thank you for creating an account with us. We bake every order by hand, and we are so happy to have you here.</p>
    <p style="margin:0 0 12px;">With your account you can:</p>
    <ul style="margin:0 0 12px;padding-left:20px;">
        <li>Track every order from the oven to your door</li>
        <li>Check out faster with your details saved</li>
        <li>Review the treats you have tried</li>
    </ul>
    @include('emails.partials.button', ['url' => route('shop'), 'label' => 'Start shopping'])
    <p style="margin:0;color:#88766e;font-size:13px;">Signed up with {{ $user->email }}. If this wasn't you, please <a href="{{ route('contact') }}" style="color:#5A3825;">contact us</a>.</p>
@endsection
