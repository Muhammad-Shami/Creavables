<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0;border-collapse:collapse;">
    <tr>
        <th align="left" style="padding:8px 0;border-bottom:2px solid #F8CACA;font-size:13px;color:#88766e;">Item</th>
        <th align="center" style="padding:8px 0;border-bottom:2px solid #F8CACA;font-size:13px;color:#88766e;">Qty</th>
        <th align="right" style="padding:8px 0;border-bottom:2px solid #F8CACA;font-size:13px;color:#88766e;">Subtotal</th>
    </tr>
    @foreach($items as $item)
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #f1e6dc;font-size:14px;">
                {{ $item->product_name ?? 'Product' }}
                @if($item->option_name)<span style="color:#88766e;"> &middot; {{ $item->option_name }}</span>@endif
                @if($item->custom_details)<br><span style="font-size:12px;color:#88766e;">{{ $item->custom_details }}</span>@endif
            </td>
            <td align="center" style="padding:10px 0;border-bottom:1px solid #f1e6dc;font-size:14px;">{{ $item->quantity }}</td>
            <td align="right" style="padding:10px 0;border-bottom:1px solid #f1e6dc;font-size:14px;">Rs. {{ number_format((float) $item->subtotal, 2) }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="2" align="right" style="padding:12px 0;font-weight:bold;color:#5A3825;">Total</td>
        <td align="right" style="padding:12px 0;font-weight:bold;color:#5A3825;font-size:16px;">Rs. {{ number_format((float) $order->total, 2) }}</td>
    </tr>
</table>
