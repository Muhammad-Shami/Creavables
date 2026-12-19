@extends('layouts.app')

@section('content')
@include('components.page-hero', [
    'eyebrow' => 'YOUR REQUEST',
    'heading' => 'Customization Request',
    'subheading' => 'Keep this request link so you can check its latest status.'
])
<main class="section-pad"><div class="container" style="max-width: 760px;">
    @foreach(['info' => 'info'] as $key => $style)
        @if(session($key))<div class="alert alert-{{ $style }}">{{ session($key) }}</div>@endif
    @endforeach
    <div class="request-tracking-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><h2 class="h4 mb-0">Request #{{ $customRequest->request_id }}</h2><span class="status-pill">{{ $customRequest->status }}</span></div>
        <p class="text-muted mt-2">Submitted {{ $customRequest->created_at->format('d M Y, h:i A') }}</p>
        <hr>
        <p><strong>Name:</strong> {{ $customRequest->customer_name }}</p>
        <p><strong>Cake:</strong> {{ $customRequest->flavour }} · {{ $customRequest->size }}</p>
        <p><strong>Design:</strong> {{ $customRequest->design_description }}</p>
        @if($customRequest->reference_image)<p><strong>Reference image:</strong> <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($customRequest->reference_image) }}" target="_blank" rel="noopener">View uploaded image</a></p>@endif
        @if($customRequest->status === 'New')<div class="alert alert-info mb-0">Your request has been received. Our team will contact you to discuss the design, final price and advance payment.</div>
        @elseif($customRequest->status === 'Contacted')<div class="alert alert-info mb-0">Our team has contacted you. Please discuss your requirements with them.</div>
        @elseif($customRequest->status === 'Awaiting Customer')
            @if($customRequest->awaitingAdvance())
                @php
                    $percent = \App\Models\Order::ADVANCE_PERCENT;
                @endphp
                <div class="rounded p-3" style="background:#fff6ef">
                    <h3 class="h5">Your cake is approved. Pay the {{ $percent }}% advance to confirm</h3>
                    <div class="summary-line"><span>Total cake price</span><strong>Rs. {{ number_format((float) $customRequest->final_price, 2) }}</strong></div>
                    <div class="summary-line"><span>{{ $percent }}% advance (pay now online)</span><strong>Rs. {{ number_format((float) $customRequest->advanceDue(), 2) }}</strong></div>
                    <div class="summary-line"><span>Remaining {{ 100 - $percent }}% (pay on delivery)</span><strong>Rs. {{ number_format((float) $customRequest->final_price - (float) $customRequest->advanceDue(), 2) }}</strong></div>
                    <p class="small text-muted mt-2 mb-3">Your order is confirmed only after the advance payment is successful.</p>

                    <form method="POST" action="{{ route('custom-cake.pay-advance', $customRequest->token) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary-custom w-100">Pay Rs. {{ number_format((float) $customRequest->advanceDue(), 2) }} Advance (Safepay)</button>
                    </form>
                </div>
            @else
                <div class="alert alert-warning mb-0">We are waiting for your response. Please contact our team if you have any questions.</div>
            @endif
        @elseif($customRequest->status === 'Confirmed')<div class="alert alert-success mb-0">Your customized cake order is confirmed. Order number: #{{ $customRequest->order_id }}.</div>
        @elseif($customRequest->status === 'Declined')<div class="alert alert-secondary mb-0">This request has been closed. You can contact us if you want to discuss a new request.</div>@endif
        @if($order && $order->advance_amount !== null)
            <div class="mt-3">
                <div class="summary-line"><span>Advance paid</span><strong>Rs. {{ number_format((float) $order->advance_amount, 2) }} @if($order->advance_paid_at)<span class="badge bg-success">Paid</span>@endif</strong></div>
                <div class="summary-line"><span>Remaining balance</span><strong>Rs. {{ number_format(\App\Models\Order::balanceDue($order), 2) }} @if($order->balance_paid_at)<span class="badge bg-success">Paid</span>@else<span class="badge bg-warning text-dark">Due on delivery</span>@endif</strong></div>
            </div>
        @endif
        @if($order)
            <h3 class="h5 mt-4">Order Tracking</h3>
            @include('components.order-tracking')
        @endif
    </div>
    <a href="{{ route('shop') }}" class="btn btn-primary-custom mt-4">Back to Shop</a>
</div></main>
@endsection
