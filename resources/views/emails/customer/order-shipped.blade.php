@extends('emails.layout')
@section('preheader', 'Order #' . $order->order_id . ' is on its way.')
@section('badge', 'On the way')
@section('heading', 'Your order is out for delivery')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $order->customer_name }}, your treats are packed and on their way to you! Please keep your phone ({{ $order->phone }}) nearby so our rider can reach you.</p>
    @include('emails.partials.delivery')
    @if($orderUrl)
        @include('emails.partials.button', ['url' => $orderUrl, 'label' => 'Track your order'])
    @endif
@endsection
