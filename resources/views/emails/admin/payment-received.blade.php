@extends('emails.layout')
@section('badge', 'Admin')
@section('heading', 'Payment received for order #' . $order->order_id)
@section('content')
    <p style="margin:0 0 12px;">A payment has been recorded.</p>
    @include('emails.partials.details', ['rows' => [
        'Amount' => 'Rs. ' . number_format($amount, 2),
        'Order total' => 'Rs. ' . number_format((float) $order->total, 2),
        'Customer' => $order->customer_name,
        'Payment method' => $order->payment_method,
        'Recorded' => now()->format('d M Y, h:i A'),
        'Note' => $note,
    ]])
    @include('emails.partials.button', ['url' => $adminUrl, 'label' => 'Open order in admin'])
@endsection
