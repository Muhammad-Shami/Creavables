@extends('emails.layout')
@section('badge', 'Admin')
@section('heading', 'New review waiting for approval')
@section('content')
    <p style="margin:0 0 12px;">{{ $review->user?->name ?? 'A customer' }} reviewed <strong>{{ $review->product?->name ?? 'a product' }}</strong>. It will appear on the site after you approve it.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;background:#FFF8F0;border-radius:10px;">
        <tr>
            <td style="padding:14px 16px;">
                <div style="color:#C58B55;font-size:18px;letter-spacing:2px;">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</div>
                <p style="margin:8px 0 0;font-style:italic;">“{{ $review->review }}”</p>
                @if(!empty($review->photos))
                    <p style="margin:8px 0 0;font-size:13px;color:#88766e;">Includes {{ count($review->photos) }} photo(s).</p>
                @endif
            </td>
        </tr>
    </table>
    @include('emails.partials.button', ['url' => $adminUrl, 'label' => 'Review & approve'])
@endsection
