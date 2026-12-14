@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;color:#5A3825;margin-top:0;">Thanks for reaching out, {{ $contact->name }}!</h1>
    <p>We have received your message and our team will get back to you as soon as possible.</p>
    <div style="background:#FFF8F0;border-left:4px solid #C58B55;padding:12px 16px;margin:18px 0;">
        <strong>{{ $contact->subject }}</strong>
        <p style="margin:8px 0 0;white-space:pre-line;">{{ $contact->message }}</p>
    </div>
    <p style="color:#88766e;font-size:13px;">This is an automatic confirmation. You can simply reply to this email if you want to add anything.</p>
@endsection
