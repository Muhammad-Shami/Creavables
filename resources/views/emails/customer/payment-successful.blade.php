@extends('emails.layout')
@section('preheader', 'We received Rs. ' . number_format($amount, 2) . ' for order #' . $order->order_id . '.')
@section('badge', 'Paid')
@section('heading', 'Payment received')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $order->customer_name }}, thank you! We've received your payment for order <strong>#{{ $order->order_id }}</strong>.</p>
    @include('emails.partials.details', ['rows' => [
        'Amount received' => 'Rs. ' . number_format($amount, 2),
        'Order total' => 'Rs. ' . number_format((float) $order->total, 2),
        'Payment method' => $order->payment_method,
        'Date' => now()->format('d M Y, h:i A'),
        'Note' => $note,
    ]])
    <p style="margin:0 0 12px;color:#88766e;font-size:13px;">Please keep this email as your payment receipt.</p>
    @if($orderUrl)
        @include('emails.partials.button', ['url' => $orderUrl, 'label' => 'View order'])
    @endif
@endsection
