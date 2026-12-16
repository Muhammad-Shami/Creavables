@extends('emails.layout')
@section('preheader', 'Order #' . $order->order_id . ' was delivered. Enjoy!')
@section('badge', 'Delivered')
@section('heading', 'Your order has been delivered')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $order->customer_name }}, order <strong>#{{ $order->order_id }}</strong> has been delivered. We hope every bite brings a smile!</p>
    @include('emails.partials.order-summary')
    @php($reviewItems = $items->filter(fn ($item) => $item->product_id && $item->product_name)->unique('product_id'))
    @if($orderUrl && $reviewItems->isNotEmpty())
        <p style="margin:0 0 8px;"><strong>Loved it?</strong> Tell other dessert lovers what you thought:</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 8px;">
            @foreach($reviewItems as $item)
                <tr>
                    <td style="padding:8px 0;border-bottom:1px solid #f1e6dc;font-size:14px;">{{ $item->product_name }}</td>
                    <td align="right" style="padding:8px 0;border-bottom:1px solid #f1e6dc;">
                        <a href="{{ route('product-details', $item->product_id) }}#reviews" style="display:inline-block;padding:6px 16px;border-radius:20px;background:#5A3825;color:#FFFFFF;text-decoration:none;font-size:13px;font-weight:bold;">&#9733; Write a review</a>
                    </td>
                </tr>
            @endforeach
        </table>
        <p style="margin:0 0 12px;color:#88766e;font-size:13px;">Please sign in with the account you ordered from to leave a review.</p>
    @endif
@endsection
