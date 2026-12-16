@extends('emails.layout')
@section('heading', 'Brevo is connected')
@section('content')
    <p style="margin:0 0 12px;">This is a test email from Craveable. If you can read this, your <strong>BREVO_*</strong> settings are working.</p>
    <p style="margin:0;color:#88766e;font-size:13px;">Sent at {{ now()->format('d M Y, h:i A') }}.</p>
@endsection
