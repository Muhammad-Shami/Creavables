@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">COMMUNITY & CLIENTS</span>
        <h1>Registered Customers</h1>
        <p>Review customer accounts, contact information, and lifetime order activity.</p>
    </div>
</div>

{{-- Filters Toolbar --}}
<div class="admin-panel mb-4 p-3">
    <form action="{{ route('admin.customers') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-7">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Search by name, email, or phone number..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="customer" {{ request('role') == 'customer' ? 'selected' : '' }}>Customers Only</option>
                <option value="" {{ request('role') === '' ? 'selected' : '' }}>All Users</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request('search'))
                <a href="{{ route('admin.customers') }}" class="btn btn-outline-secondary" title="Clear Filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Customers Table --}}
<div class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead class="table-light">
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Customer Name</th>
                    <th>Email Address</th>
                    <th>Phone Number</th>
                    <th>Joined</th>
                    <th>Orders</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td><strong>#{{ $customer->user_id }}</strong></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center text-secondary fw-bold" style="width: 36px; height: 36px; font-size: 14px;">
                                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                                </div>
                                <div>
                                    <strong class="text-dark">{{ $customer->name }}</strong>
                                    @if($customer->role === 'admin')
                                        <span class="badge bg-danger-subtle text-danger ms-1">Admin</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $customer->email }}</td>
                        <td>
                            {{ $customer->phone ?? 'Not provided' }}
                            @if(!\App\Services\PhoneVerificationService::enabled())
                            @elseif(!empty($customer->phone_verified_at))
                                <span class="badge bg-success">Verified</span>
                            @elseif($customer->phone)
                                <span class="badge bg-warning text-dark">Unverified</span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($customer->created_at)->format('d M Y') }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border">
                                {{ $customer->orders_count }} {{ \Illuminate\Support\Str::plural('order', $customer->orders_count) }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.customers.show', $customer->user_id) }}" class="btn btn-sm btn-outline-custom">
                                <i class="bi bi-person-lines-fill me-1"></i> View History
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2"></i>
                            No registered customers found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $customers->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
