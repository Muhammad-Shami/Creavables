@extends('emails.layout')
@section('preheader', 'Order #' . $order->order_id . ' has been cancelled.')
@section('badge', 'Cancelled')
@section('heading', 'Your order has been cancelled')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $order->customer_name }}, order <strong>#{{ $order->order_id }}</strong> has been cancelled.</p>
    @include('emails.partials.order-summary')
    @if(($order->payment_status ?? 'Unpaid') === 'Paid')
        <p style="margin:0 0 12px;">You've already paid for this order, so our team will contact you about your refund.</p>
    @endif
    <p style="margin:0 0 12px;">If you didn't expect this or have any questions, we're happy to help.</p>
    @include('emails.partials.button', ['url' => route('contact'), 'label' => 'Contact us'])
@endsection
