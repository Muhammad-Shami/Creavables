@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CUSTOMER PROFILE</span>
        <h1>{{ $customer->name }}</h1>
        <p>Member registered on {{ \Illuminate\Support\Carbon::parse($customer->created_at)->format('F d, Y') }}</p>
    </div>
    <a href="{{ route('admin.customers') }}" class="btn btn-outline-custom">
        <i class="bi bi-arrow-left me-1"></i> Back to Customers
    </a>
</div>

<div class="row g-4">
    {{-- Left: Customer Details Card --}}
    <div class="col-lg-4">
        <div class="admin-panel mb-4">
            <div class="text-center pb-3 border-bottom mb-3">
                <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center text-primary-custom fw-bold mx-auto mb-2" style="width: 72px; height: 72px; font-size: 28px;">
                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                </div>
                <h3 class="mb-0">{{ $customer->name }}</h3>
                <span class="badge bg-light text-secondary border mt-1">{{ ucfirst($customer->role) }}</span>
            </div>

            <div class="d-flex flex-column gap-3">
                <div>
                    <small class="text-muted d-block">Email Address</small>
                    <strong class="text-dark">{{ $customer->email }}</strong>
                </div>
                <div>
                    <small class="text-muted d-block">Phone Number</small>
                    <strong class="text-dark">{{ $customer->phone ?? 'Not provided' }}</strong>
                    @if(!\App\Services\PhoneVerificationService::enabled())
                    @elseif(!empty($customer->phone_verified_at))
                        <span class="badge bg-success">Verified</span>
                    @elseif($customer->phone)
                        <span class="badge bg-warning text-dark">Unverified</span>
                    @endif
                </div>
                <div>
                    <small class="text-muted d-block">Account Created</small>
                    <span>{{ \Illuminate\Support\Carbon::parse($customer->created_at)->format('d M Y, h:i A') }}</span>
                </div>
                <div>
                    <small class="text-muted d-block">Total Orders</small>
                    <span class="badge bg-info-subtle text-info fs-6 px-3 py-1">{{ $orders->count() }} Orders</span>
                </div>
                <div>
                    <small class="text-muted d-block">Lifetime Spend</small>
                    <strong class="text-success fs-5">Rs. {{ number_format($totalSpent, 2) }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Customer Order History --}}
    <div class="col-lg-8">
        <div class="admin-panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0">Order History</h2>
                <span class="badge bg-light text-dark border">{{ $orders->count() }} Orders</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $ord)
                            <tr>
                                <td><strong>#{{ $ord->order_id }}</strong></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($ord->order_date)->format('d M Y') }}</td>
                                <td>
                                    <span class="badge bg-light text-secondary border">
                                        {{ $ord->details->count() }} {{ \Illuminate\Support\Str::plural('item', $ord->details->count()) }}
                                    </span>
                                </td>
                                <td><strong>Rs. {{ number_format((float)$ord->total, 2) }}</strong></td>
                                <td>
                                    <span class="status-pill status-{{ strtolower($ord->status) }}">{{ $ord->status }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.order-details', $ord->order_id) }}" class="btn btn-sm btn-outline-custom">
                                        <i class="bi bi-eye"></i> Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">This customer has not placed any orders yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
