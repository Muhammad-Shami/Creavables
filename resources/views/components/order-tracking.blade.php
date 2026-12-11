{{--
    Order tracking timeline, shared by normal orders and customized cake orders.
    Needs: $order (with status and order_date) and $statusUpdates (OrderStatusUpdate rows).
--}}
@php
    $steps = \App\Models\Order::TRACKING_STEPS;
    $stepLabels = ['Pending' => 'Order Placed'];
    $currentIndex = array_search($order->status, $steps, true);
    // Latest time each status was reached.
    $stepTimes = collect($statusUpdates)->keyBy('status');
@endphp

<div class="order-tracking">
    @if($order->status === 'Cancelled')
        <div class="alert alert-secondary mb-0">
            <i class="bi bi-x-circle me-1"></i> This order was cancelled
            @if($stepTimes->has('Cancelled')) on {{ $stepTimes['Cancelled']->created_at->format('d M Y, h:i A') }}@endif.
        </div>
    @else
        <ol class="tracking-steps">
            @foreach($steps as $index => $step)
                @php
                    $isDone = $currentIndex !== false && $index <= $currentIndex;
                    $time = $stepTimes->get($step)?->created_at;
                    if ($step === 'Pending' && !$time && !empty($order->order_date)) {
                        $time = \Carbon\Carbon::parse($order->order_date);
                    }
                @endphp
                <li class="tracking-step {{ $isDone ? 'is-done' : '' }} {{ $index === $currentIndex ? 'is-current' : '' }}">
                    <span class="tracking-dot"><i class="bi {{ $isDone ? 'bi-check-lg' : 'bi-circle' }}"></i></span>
                    <span class="tracking-label">{{ $stepLabels[$step] ?? $step }}</span>
                    <small class="tracking-time">{{ $isDone && $time ? $time->format('d M, h:i A') : '' }}</small>
                </li>
            @endforeach
        </ol>
    @endif
</div>
