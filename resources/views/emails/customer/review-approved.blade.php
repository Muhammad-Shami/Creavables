@extends('emails.layout')
@section('preheader', 'Your review of ' . ($review->product?->name ?? 'our product') . ' is now live.')
@section('heading', 'Your review is live!')
@section('content')
    <p style="margin:0 0 12px;">Hi {{ $review->user?->name }}, thank you for sharing your thoughts. Your review of <strong>{{ $review->product?->name ?? 'our product' }}</strong> has been approved and is now on the product page.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;background:#FFF8F0;border-radius:10px;">
        <tr>
            <td style="padding:14px 16px;">
                <div style="color:#C58B55;font-size:18px;letter-spacing:2px;">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</div>
                <p style="margin:8px 0 0;font-style:italic;">“{{ $review->review }}”</p>
            </td>
        </tr>
    </table>
    @include('emails.partials.button', ['url' => $productUrl, 'label' => 'See your review'])
@endsection
