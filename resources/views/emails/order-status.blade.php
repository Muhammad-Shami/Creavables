@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;color:#5A3825;margin-top:0;">Order #{{ $order->order_id }}: {{ $status }}</h1>
    <p>Hi {{ $order->customer_name }}, {{ $statusMessage }}</p>

    <p style="display:inline-block;background:#FFF8F0;border:1px solid #F8CACA;border-radius:20px;padding:6px 16px;font-weight:bold;color:#5A3825;">
        Current status: {{ $status }}
    </p>

    @if($trackingUrl)
        @include('emails.partials.button', ['url' => $trackingUrl, 'text' => 'View order details'])
    @endif

    <p style="color:#88766e;font-size:13px;">Order total: Rs. {{ number_format((float) $order->total, 2) }}</p>
@endsection
