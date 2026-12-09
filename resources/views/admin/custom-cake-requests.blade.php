@extends('layouts.admin')
@section('content')
<div class="admin-heading"><div><span class="eyebrow">CUSTOMER REQUESTS</span><h1>Customized Cake Requests</h1><p>Review cake designs and contact customers before confirming an order.</p></div></div>
<div class="admin-panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Request</th><th>Customer</th><th>Phone</th><th>Cake</th><th>Submitted</th><th>Request Status</th><th>Order Status</th><th>Action</th></tr></thead><tbody>
@forelse($requests as $item)
<tr><td>#{{ $item->request_id }}</td><td>{{ $item->customer_name }}</td><td>{{ $item->phone }}</td><td>{{ $item->flavour }}<br><small class="text-muted">{{ $item->size }}</small></td><td>{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d M Y') }}</td><td><span class="status-pill">{{ $item->status }}</span></td><td><span class="status-pill">{{ $item->order_status ?? 'No order yet' }}</span></td><td><a class="btn btn-sm btn-primary-custom" href="{{ route('admin.custom-cake-requests.show', $item->request_id) }}">Review</a></td></tr>
@empty<tr><td colspan="8" class="text-center text-muted py-5">No customized cake requests received yet.</td></tr>@endforelse
</tbody></table></div>{{ $requests->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
@endsection
