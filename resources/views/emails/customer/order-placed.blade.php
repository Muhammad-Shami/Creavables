@extends('emails.layout')
@section('preheader', 'Thank you! We received order #' . $order->order_id . '.')
@section('badge', 'Order #' . $order->order_id)
@section('heading', 'Thank you for your order!')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $order->customer_name }}, we've received your order and our team will confirm it shortly. You'll get an email at each step.</p>
    @include('emails.partials.order-summary')
    @include('emails.partials.delivery')
    @if($orderUrl)
        @include('emails.partials.button', ['url' => $orderUrl, 'label' => 'Track your order'])
    @endif
@endsection
