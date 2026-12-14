@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;color:#5A3825;margin-top:0;">Your cake request is in!</h1>
    <p>Hi {{ $customRequest->customer_name }}, thank you for your custom cake request <strong>#{{ $customRequest->request_id }}</strong>. Our team will contact you to discuss the design, final price and advance payment.</p>

    <table role="presentation" cellpadding="4" cellspacing="0" style="font-size:14px;margin:12px 0;">
        <tr><td style="color:#88766e;">Flavour</td><td><strong>{{ $customRequest->flavour }}</strong></td></tr>
        <tr><td style="color:#88766e;">Size</td><td><strong>{{ $customRequest->size }}</strong></td></tr>
        @if($customRequest->preferred_date)
            <tr><td style="color:#88766e;">Preferred date</td><td><strong>{{ \Illuminate\Support\Carbon::parse($customRequest->preferred_date)->format('d M Y') }}</strong></td></tr>
        @endif
        @if($customRequest->cake_message)
            <tr><td style="color:#88766e;">Cake message</td><td><strong>{{ $customRequest->cake_message }}</strong></td></tr>
        @endif
    </table>

    @include('emails.partials.button', ['url' => route('custom-cake.track', $customRequest->token), 'text' => 'Track your request'])
@endsection
