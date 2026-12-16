@extends('emails.layout')
@section('preheader', 'Thanks! We received your custom cake request.')
@section('badge', 'Request #' . $cakeRequest->request_id)
@section('heading', 'We received your custom cake request')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $cakeRequest->customer_name }}, thank you for sharing your cake idea with us! Our team will review your design and contact you on <strong>{{ $cakeRequest->phone }}</strong> to confirm the final price and advance payment.</p>
    @include('emails.partials.details', ['rows' => [
        'Request number' => '#' . $cakeRequest->request_id,
        'Flavour' => $cakeRequest->flavour,
        'Size' => $cakeRequest->size,
        'Design' => $cakeRequest->design_description,
        'Message on cake' => $cakeRequest->cake_message,
        'Preferred date' => $cakeRequest->preferred_date?->format('d M Y'),
        'Deliver to' => trim($cakeRequest->delivery_address . ($cakeRequest->city ? ', ' . $cakeRequest->city : '')),
        'Special instructions' => $cakeRequest->special_instructions,
    ]])
    <p style="margin:0 0 12px;">Your order is confirmed only after we agree on the price and receive the advance payment.</p>
    @include('emails.partials.button', ['url' => $trackUrl, 'label' => 'Track your request'])
@endsection
