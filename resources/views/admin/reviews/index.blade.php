@extends('layouts.admin')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CUSTOMER ACTIVITY</span>
        <h1>Product Reviews</h1>
        <p>New reviews stay hidden until you approve them. Approving emails the customer.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach (['pending' => 'Pending (' . $pendingCount . ')', 'approved' => 'Approved', 'all' => 'All'] as $key => $label)
        <a href="{{ route('admin.reviews.index', ['status' => $key]) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary-custom' : 'btn-outline-secondary' }}">{{ $label }}</a>
    @endforeach
</div>

@forelse ($reviews as $review)
    <div class="admin-panel mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <h5 class="mb-1">
                    @if ($review->product)
                        <a href="{{ route('product-details', $review->product_id) }}" class="text-link" target="_blank">{{ $review->product->name }}</a>
                    @else
                        Product unavailable
                    @endif
                </h5>
                <small class="text-muted">{{ $review->user?->name ?? 'Customer' }} · {{ $review->created_at?->format('d M Y, h:i A') }}</small>
            </div>
            <span class="status-pill align-self-start">{{ ucfirst($review->status) }}</span>
        </div>

        <div class="my-2 text-warning">
            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
        </div>
        <p class="mb-2">{{ $review->review }}</p>

        @if ($review->photos)
            <div class="d-flex gap-2 mb-2">
                @foreach ($review->photos as $photo)
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" target="_blank">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="Review photo" style="width:70px;height:70px;object-fit:cover;border-radius:8px;">
                    </a>
                @endforeach
            </div>
        @endif

        <div class="d-flex gap-2">
            @if ($review->status !== 'approved')
                <form method="POST" action="{{ route('admin.reviews.approve', $review->review_id) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary-custom"><i class="bi bi-check-lg me-1"></i> Approve</button>
                </form>
            @endif
            <form method="POST" action="{{ route('admin.reviews.destroy', $review->review_id) }}"
                  onsubmit="return confirm('Delete this review permanently?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Delete</button>
            </form>
        </div>
    </div>
@empty
    <div class="admin-panel text-center text-muted py-5">No reviews here.</div>
@endforelse

{{ $reviews->links('pagination::bootstrap-5') }}
@endsection
