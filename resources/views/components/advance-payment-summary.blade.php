{{-- Custom cake orders: advance and remaining balance, for the customer. --}}
@php
    $advanceStatus = \App\Models\Order::advanceStatus($order);
@endphp
@if($advanceStatus !== null)
    <div class="rounded p-3 my-3" style="background:#fff6ef">
        <strong class="d-block mb-2">Custom cake payment</strong>
        <div class="summary-line small"><span>Order total</span><span>Rs. {{ number_format((float) $order->total, 2) }}</span></div>
        <div class="summary-line small">
            <span>{{ \App\Models\Order::ADVANCE_PERCENT }}% advance</span>
            <span>Rs. {{ number_format((float) $order->advance_amount, 2) }}
                <span class="badge {{ $advanceStatus === 'Paid' ? 'bg-success' : ($advanceStatus === 'Failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $advanceStatus }}</span>
            </span>
        </div>
        <div class="summary-line small">
            <span>Remaining balance</span>
            <span>Rs. {{ number_format(\App\Models\Order::balanceDue($order), 2) }}
                @if($order->balance_paid_at)<span class="badge bg-success">Paid</span>@else<span class="badge bg-secondary">Due on delivery</span>@endif
            </span>
        </div>
        @if($advanceStatus === 'Awaiting Payment')
            <small class="text-muted d-block mt-1">Your order is confirmed only after the advance payment is successful.</small>
        @endif
    </div>
@endif
