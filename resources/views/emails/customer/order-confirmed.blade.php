@extends('emails.layout')
@section('preheader', 'Order #' . $order->order_id . ' is confirmed and heading to the kitchen.')
@section('badge', 'Confirmed')
@section('heading', 'Your order is confirmed')
@section('content')
    <p style="margin:0 0 12px;">Good news, {{ $order->customer_name }}! Order <strong>#{{ $order->order_id }}</strong> is confirmed and our bakers are getting started.</p>
    @include('emails.partials.order-summary')
    @include('emails.partials.delivery')
    @if($orderUrl)
        @include('emails.partials.button', ['url' => $orderUrl, 'label' => 'Track your order'])
    @endif
@endsection
