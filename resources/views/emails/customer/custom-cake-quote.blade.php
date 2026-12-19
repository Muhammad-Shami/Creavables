@extends('emails.layout')
@section('preheader', 'Your custom cake price is ready. Pay the ' . $percent . '% advance to confirm your order.')
@section('badge', 'Request #' . $cakeRequest->request_id)
@section('heading', 'Your custom cake price is ready')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $cakeRequest->customer_name }}, good news! We've reviewed your custom cake request <strong>#{{ $cakeRequest->request_id }}</strong> and it's approved. Here is your final price.</p>
    @include('emails.partials.details', ['rows' => [
        'Flavour' => $cakeRequest->flavour,
        'Size' => $cakeRequest->size,
        'Design' => $cakeRequest->design_description,
        'Preferred date' => $cakeRequest->preferred_date?->format('d M Y'),
    ]])
    @include('emails.partials.details', ['rows' => [
        'Total cake price' => 'Rs. ' . number_format($finalPrice, 2),
        $percent . '% advance (pay now)' => 'Rs. ' . number_format($advance, 2),
        'Remaining (pay on delivery)' => 'Rs. ' . number_format($balance, 2),
    ]])
    <p style="margin:0 0 12px;">To confirm your order, please pay the <strong>Rs. {{ number_format($advance, 2) }}</strong> advance online. Your cake order is confirmed only after this payment is successful.</p>
    @include('emails.partials.button', ['url' => $payUrl, 'label' => 'Pay Rs. ' . number_format($advance, 2) . ' Advance'])
@endsection
