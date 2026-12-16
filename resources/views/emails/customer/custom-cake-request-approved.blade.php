@extends('emails.layout')
@section('preheader', 'Your custom cake is confirmed. Order #' . $order->order_id . '.')
@section('badge', 'Approved')
@section('heading', 'Your custom cake request is approved!')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $cakeRequest->customer_name }}, great news! We've approved your custom cake request <strong>#{{ $cakeRequest->request_id }}</strong> and received your advance payment. Your cake is now order <strong>#{{ $order->order_id }}</strong> and our bakers will start on it soon.</p>
    @include('emails.partials.details', ['rows' => [
        'Order number' => '#' . $order->order_id,
        'Flavour' => $cakeRequest->flavour,
        'Size' => $cakeRequest->size,
        'Design' => $cakeRequest->design_description,
        'Message on cake' => $cakeRequest->cake_message,
        'Delivery date' => $cakeRequest->preferred_date?->format('d M Y'),
        'Deliver to' => trim($order->address . ($order->city ? ', ' . $order->city : '')),
    ]])
    @include('emails.partials.details', ['rows' => [
        'Final price' => 'Rs. ' . number_format($finalPrice, 2),
        'Advance received' => 'Rs. ' . number_format($advance, 2),
        'Balance due' => 'Rs. ' . number_format($balance, 2),
    ]])
    @if($balance > 0)
        <p style="margin:0 0 12px;">The remaining <strong>Rs. {{ number_format($balance, 2) }}</strong> is due on delivery. We'll email you at each step until your cake arrives.</p>
    @else
        <p style="margin:0 0 12px;">Your cake is fully paid. We'll email you at each step until it arrives.</p>
    @endif
    @include('emails.partials.button', ['url' => $trackUrl, 'label' => 'Track your cake'])
@endsection
