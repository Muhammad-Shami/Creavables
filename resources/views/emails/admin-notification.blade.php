@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;color:#5A3825;margin-top:0;font-size:22px;">{{ $heading }}</h1>

    <table role="presentation" width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
        @foreach($details as $label => $value)
            <tr>
                <td style="border-bottom:1px solid #f1e6dc;color:#88766e;width:35%;vertical-align:top;">{{ $label }}</td>
                <td style="border-bottom:1px solid #f1e6dc;white-space:pre-line;">{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    @if($actionUrl)
        @include('emails.partials.button', ['url' => $actionUrl, 'text' => $actionText])
    @endif
@endsection
