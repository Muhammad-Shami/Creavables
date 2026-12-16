@extends('emails.layout')
@section('badge', 'Admin')
@section('heading', 'New order #' . $order->order_id)
@section('content')
    <p style="margin:0 0 12px;">A new order has been placed and is waiting for confirmation.</p>
    @include('emails.partials.order-summary')
    @include('emails.partials.details', ['rows' => [
        'Customer' => $order->customer_name,
        'Phone' => $order->phone,
        'Email' => $email,
        'Address' => trim($order->address . ($order->city ? ', ' . $order->city : '')),
        'Instructions' => $order->instructions,
        'Payment' => $order->payment_method,
        'WhatsApp updates' => !empty($order->whatsapp_opt_in) ? 'Yes' : 'No',
    ]])
    @include('emails.partials.button', ['url' => $adminUrl, 'label' => 'Open order in admin'])
@endsection
