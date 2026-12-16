@extends('emails.layout')
@section('badge', 'Admin')
@section('heading', 'New custom cake request #' . $cakeRequest->request_id)
@section('content')
    <p style="margin:0 0 12px;">{{ $cakeRequest->customer_name }} has sent a custom cake request. Please contact them to agree on the price and advance payment.</p>
    @include('emails.partials.details', ['rows' => [
        'Customer' => $cakeRequest->customer_name,
        'Phone' => $cakeRequest->phone,
        'Email' => $cakeRequest->email,
        'Flavour' => $cakeRequest->flavour,
        'Size' => $cakeRequest->size,
        'Design' => $cakeRequest->design_description,
        'Message on cake' => $cakeRequest->cake_message,
        'Preferred date' => $cakeRequest->preferred_date?->format('d M Y'),
        'Deliver to' => trim($cakeRequest->delivery_address . ($cakeRequest->city ? ', ' . $cakeRequest->city : '')),
        'Special instructions' => $cakeRequest->special_instructions,
        'Reference image' => $cakeRequest->reference_image ? 'Attached (see admin panel)' : null,
    ]])
    @include('emails.partials.button', ['url' => $adminUrl, 'label' => 'Open request in admin'])
@endsection
