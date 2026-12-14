@extends('emails.layout')

@section('content')
    <p>Hi {{ $contact->name }},</p>
    <div style="white-space:pre-line;">{{ $replyBody }}</div>
    <p style="margin-top:24px;">Warm regards,<br>The {{ config('app.name') }} Team</p>

    <div style="border-top:1px solid #f1e6dc;margin-top:28px;padding-top:12px;color:#88766e;font-size:13px;">
        <strong>Your original message:</strong> {{ $contact->subject }}
        <p style="margin:6px 0 0;white-space:pre-line;">{{ $contact->message }}</p>
    </div>
@endsection
