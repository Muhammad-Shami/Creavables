@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;color:#5A3825;margin-top:0;">Thank you for your order!</h1>
    <p>Hi {{ $order->customer_name }}, we have received order <strong>#{{ $order->order_id }}</strong> and will start working on it soon.</p>

    <table role="presentation" width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:18px 0;">
        <thead>
            <tr style="background:#FFF8F0;text-align:left;">
                <th style="border-bottom:2px solid #F8CACA;">Item</th>
                <th style="border-bottom:2px solid #F8CACA;text-align:center;">Qty</th>
                <th style="border-bottom:2px solid #F8CACA;text-align:right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                <tr>
                    <td style="border-bottom:1px solid #f1e6dc;">
                        {{ $item->product_name ?? 'Dessert' }}
                        @if($item->option_name)<br><small style="color:#88766e;">{{ $item->option_name }}</small>@endif
                        @if($item->custom_details)<br><small style="color:#88766e;">{{ $item->custom_details }}</small>@endif
                    </td>
                    <td style="border-bottom:1px solid #f1e6dc;text-align:center;">{{ $item->quantity }}</td>
                    <td style="border-bottom:1px solid #f1e6dc;text-align:right;">Rs. {{ number_format((float) $item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2" style="text-align:left;padding-top:12px;">Total</th>
                <th style="text-align:right;padding-top:12px;">Rs. {{ number_format((float) $order->total, 2) }}</th>
            </tr>
        </tfoot>
    </table>

    <p style="margin:0;"><strong>Payment:</strong> {{ $order->payment_method }}</p>
    <p style="margin:0;"><strong>Deliver to:</strong> {{ $order->address }}@if($order->city), {{ $order->city }}@endif</p>
    <p style="margin:0 0 8px;"><strong>Phone:</strong> {{ $order->phone }}</p>

    @if($trackingUrl)
        @include('emails.partials.button', ['url' => $trackingUrl, 'text' => 'Track your order'])
    @endif

    <p>We will email you whenever the status of your order changes.</p>
@endsection
