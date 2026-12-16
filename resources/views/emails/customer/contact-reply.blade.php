@extends('emails.layout')
@section('heading', 'Hi ' . $contact->name . ',')
@section('content')
    <div style="margin:0 0 16px;">{!! nl2br(e($reply)) !!}</div>
    <p style="margin:0 0 16px;">— The Craveable Team</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0 0;border-left:3px solid #F8CACA;">
        <tr>
            <td style="padding:4px 14px;font-size:13px;color:#88766e;">
                <strong>Your message: {{ $contact->subject }}</strong><br>
                {!! nl2br(e($contact->message)) !!}
            </td>
        </tr>
    </table>
@endsection
