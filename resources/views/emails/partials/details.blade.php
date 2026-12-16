<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;background:#FFF8F0;border-radius:10px;">
    @foreach($rows as $label => $value)
        @if(filled($value))
            <tr>
                <td style="padding:8px 14px;font-size:13px;color:#88766e;width:38%;vertical-align:top;">{{ $label }}</td>
                <td style="padding:8px 14px;font-size:14px;color:#49372f;vertical-align:top;">{!! nl2br(e($value)) !!}</td>
            </tr>
        @endif
    @endforeach
</table>
