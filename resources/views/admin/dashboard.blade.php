@extends('layouts.admin')

@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">STORE MANAGEMENT OVERVIEW</span>
        <h1>Dashboard</h1>
        <p>Welcome back! Here is an overview of your Craveable store.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.add-product') }}" class="btn btn-primary-custom">
            <i class="bi bi-plus-lg me-1"></i> Add Product
        </a>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-custom">
            <i class="bi bi-tags me-1"></i> Categories
        </a>
    </div>
</div>

@if(!$dbAvailable)
    <div class="alert alert-warning">
        Some dashboard figures could not be loaded. Please check the database connection and table structure.
    </div>
@endif

<div class="row g-3 mb-3">
    @foreach([
        ['Total Products', 'products', 'bi-cake2', 'Products in your catalogue'],
        ['Customers', 'customers', 'bi-people', 'Registered customer accounts'],
        ['Total Orders', 'orders', 'bi-receipt', 'Orders received'],
        ['Pending Orders', 'pending', 'bi-clock-history', 'Orders awaiting action']
    ] as $stat)
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <span>{{ $stat[0] }}</span>
                <strong>{{ number_format($stats[$stat[1]]) }}</strong>
                <i class="bi {{ $stat[2] }}"></i>
                <small>{{ $stat[3] }}</small>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span>Categories</span>
            <strong>{{ number_format($stats['categories']) }}</strong>
            <i class="bi bi-tags"></i>
            <small>Store categories</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span>Custom Cake Requests</span>
            <strong>{{ number_format($stats['custom_cake_requests']) }}</strong>
            <i class="bi bi-cake2"></i>
            <small>{{ $stats['new_cake_requests'] }} new requests awaiting review</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span>Delivered Orders</span>
            <strong>{{ number_format($stats['completed']) }}</strong>
            <i class="bi bi-check-circle"></i>
            <small>Orders marked Delivered</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span>Delivered Order Value</span>
            <strong>Rs. {{ number_format($stats['delivered_value'], 2) }}</strong>
            <i class="bi bi-cash-stack"></i>
            <small>Value of delivered orders, not payment confirmation</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span>Unread Messages</span>
            <strong>{{ number_format($stats['unread_messages']) }}</strong>
            <i class="bi bi-chat-left-dots"></i>
            <small>Messages awaiting review</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <section class="admin-panel h-100">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="mb-1">Recent Orders</h2>
                    <p class="mb-0">The latest orders placed by customers.</p>
                </div>
                <a href="{{ route('admin.orders') }}" class="text-link">View all orders</a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td>#{{ (int) $order->order_id }}</td>
                                <td>
                                    {{ $order->customer_name }}
                                    <small class="text-muted d-block">{{ $order->phone }}</small>
                                </td>
                                <td>{{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y') }}</td>
                                <td>Rs. {{ number_format((float) $order->total, 2) }}</td>
                                <td><span class="status-pill">{{ $order->status }}</span></td>
                                <td>
                                    <a href="{{ route('admin.order-details', $order->order_id) }}" class="btn btn-outline-custom btn-sm">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No orders to show yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="admin-panel h-100">
            <h2 class="mb-1">Order Status Overview</h2>
            <p class="mb-4">Orders grouped by their current status.</p>

            @php
                $totalStatusOrders = max(1, array_sum($statusCounts));
            @endphp

            @foreach($statusCounts as $status => $count)
                @php
                    $percentage = round(($count / $totalStatusOrders) * 100);
                    $barColor = match($status) {
                        'Pending' => 'bg-warning',
                        'Confirmed' => 'bg-info',
                        'Baking', 'Decorating' => 'bg-primary',
                        'Out for Delivery' => 'bg-info',
                        'Delivered' => 'bg-success',
                        'Cancelled' => 'bg-danger',
                        default => 'bg-secondary'
                    };
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>{{ $status }}</span>
                        <span>{{ $count }} ({{ $percentage }}%)</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar {{ $barColor }}" style="width: {{ $percentage }}%"></div>
                    </div>
                </div>
            @endforeach

            <a href="{{ route('admin.orders') }}?status=Pending" class="btn btn-outline-custom btn-sm w-100 mt-2">
                Review Pending Orders
            </a>
        </section>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <section class="admin-panel">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="mb-1">Recent Custom Cake Requests</h2>
                    <p class="mb-0">Latest customized cake requests submitted by customers.</p>
                </div>
                <a href="{{ route('admin.custom-cake-requests') }}" class="text-link">
                    View all requests
                </a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Request</th>
                            <th>Customer</th>
                            <th>Cake</th>
                            <th>Submitted</th>
                            <th>Request Status</th><th>Order Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentCakeRequests as $cakeRequest)
                            <tr>
                                <td>#{{ $cakeRequest->request_id }}</td>
                                <td>
                                    {{ $cakeRequest->customer_name }}
                                    <small class="text-muted d-block">{{ $cakeRequest->phone }}</small>
                                </td>
                                <td>
                                    {{ $cakeRequest->flavour }}
                                    <small class="text-muted d-block">{{ $cakeRequest->size }}</small>
                                </td>
                                <td>
                                    {{ \Illuminate\Support\Carbon::parse($cakeRequest->created_at)->format('d M Y') }}
                                </td>
                                                                <td>
                                    <span class="status-pill">{{ $cakeRequest->status }}</span>
                                </td>
                                <td>
                                    <span class="status-pill">{{ $cakeRequest->order_status ?? 'No order yet' }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.custom-cake-requests.show', $cakeRequest->request_id) }}"
                                       class="btn btn-outline-custom btn-sm">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No custom cake requests received yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="admin-panel h-100">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="mb-1">Recent Contact Messages</h2>
                    <p class="mb-0">Messages submitted by store visitors.</p>
                </div>
                <a href="{{ route('admin.contact-messages.index') }}" class="text-link">View all messages</a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Sender</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentMessages as $msg)
                            <tr>
                                <td>
                                    {{ $msg->name }}
                                    <small class="text-muted d-block">{{ $msg->email }}</small>
                                </td>
                                <td>{{ $msg->subject }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($msg->created_at)->diffForHumans() }}</td>
                                <td>
                                    @if($msg->is_read)
                                        <span class="badge bg-light text-muted border">Read</span>
                                    @else
                                        <span class="badge bg-danger">Unread</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.contact-messages.show', $msg->message_id) }}" class="btn btn-outline-custom btn-sm">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No messages received yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="admin-panel h-100">
            <h2 class="mb-1">Quick Actions</h2>
            <p class="mb-3">Manage the main areas of your store.</p>

            <div class="d-grid gap-2">
                <a href="{{ route('admin.products') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-box-seam me-2"></i> Manage Products
                </a>
                <a href="{{ route('admin.add-product') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-plus-circle me-2"></i> Add a Product
                </a>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-tags me-2"></i> Manage Categories
                </a>
                <a href="{{ route('admin.orders') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-receipt me-2"></i> Manage Orders
                </a>
                <a href="{{ route('admin.custom-cake-requests') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-cake2 me-2"></i> Custom Cake Requests
                </a>
                <a href="{{ route('admin.customers') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-people me-2"></i> View Customers
                </a>
                <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-chat-dots me-2"></i> Contact Messages
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-custom text-start">
                    <i class="bi bi-shop me-2"></i> View Website
                </a>
            </div>
        </section>
    </div>
</div>
@endsection