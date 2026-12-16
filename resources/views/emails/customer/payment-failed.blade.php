@extends('emails.layout')
@section('preheader', 'We could not collect payment for order #' . $order->order_id . '.')
@section('badge', 'Action needed')
@section('heading', 'There was a problem with your payment')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $order->customer_name }}, we weren't able to collect payment for order <strong>#{{ $order->order_id }}</strong> (Rs. {{ number_format((float) $order->total, 2) }}).</p>
    @if($reason)
        @include('emails.partials.details', ['rows' => ['Reason' => $reason]])
    @endif
    <p style="margin:0 0 12px;">Your order is on hold for now. Please get in touch so we can sort it out and get your treats to you.</p>
    @include('emails.partials.button', ['url' => route('contact'), 'label' => 'Contact us', 'color' => '#bd5c5c'])
@endsection
