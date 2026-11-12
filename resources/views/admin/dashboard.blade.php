@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">STORE MANAGEMENT OVERVIEW</span>
        <h1>Admin Dashboard</h1>
        <p>Real-time metrics, live database records, and operational shortcuts for Craveables.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.add-product') }}" class="btn btn-primary-custom">
            <i class="bi bi-plus-lg me-1"></i> Add Product
        </a>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-custom">
            <i class="bi bi-tags me-1"></i> Categories
        </a>
    </div>
</div>

{{-- Top Row: 4 Primary Metrics --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span>TOTAL REVENUE</span>
                <strong class="text-success">Rs. {{ number_format($stats['total_sales'], 2) }}</strong>
                <i class="bi bi-cash-stack"></i>
            </div>
            <small>Active & completed orders</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span>TOTAL ORDERS</span>
                <strong>{{ number_format($stats['orders']) }}</strong>
                <i class="bi bi-receipt"></i>
            </div>
            <small>{{ $stats['pending'] }} pending orders awaiting action</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span>TOTAL PRODUCTS</span>
                <strong>{{ number_format($stats['products']) }}</strong>
                <i class="bi bi-cake2"></i>
            </div>
            <small>Across {{ $stats['categories'] }} store categories</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <span>REGISTERED CUSTOMERS</span>
                <strong>{{ number_format($stats['customers']) }}</strong>
                <i class="bi bi-people"></i>
            </div>
            <small>Active customer accounts</small>
        </div>
    </div>
</div>

{{-- Second Row: 4 Operational Metrics --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-warning">
            <div>
                <span>PENDING ORDERS</span>
                <strong class="text-warning">{{ number_format($stats['pending']) }}</strong>
                <i class="bi bi-hourglass-split text-warning"></i>
            </div>
            <small>Orders requiring confirmation</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-success">
            <div>
                <span>COMPLETED ORDERS</span>
                <strong class="text-success">{{ number_format($stats['completed']) }}</strong>
                <i class="bi bi-check2-circle text-success"></i>
            </div>
            <small>Delivered or confirmed</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-info">
            <div>
                <span>CATEGORIES</span>
                <strong class="text-info">{{ number_format($stats['categories']) }}</strong>
                <i class="bi bi-tags text-info"></i>
            </div>
            <small>Active dessert categories</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card border-start border-4 border-danger">
            <div>
                <span>UNREAD MESSAGES</span>
                <strong class="text-danger">{{ number_format($stats['unread_messages']) }}</strong>
                <i class="bi bi-chat-left-dots text-danger"></i>
            </div>
            <small>Inquiries awaiting reply</small>
        </div>
    </div>
</div>

{{-- Middle Row: Recent Orders (8 cols) & Order Status Overview Chart (4 cols) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <section class="admin-panel h-100">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="mb-1">Recent Customer Orders</h2>
                    <p class="mb-0 text-muted">Latest purchases placed across the Craveables store.</p>
                </div>
                <a href="{{ route('admin.orders') }}" class="btn btn-outline-custom btn-sm">
                    View All Orders <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><strong>#{{ $order->order_id }}</strong></td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $order->customer_name }}</span>
                                    <small class="text-muted d-block">{{ $order->phone }}</small>
                                </td>
                                <td>{{ \Illuminate\Support\Carbon::parse($order->order_date)->format('d M Y, h:i A') }}</td>
                                <td><strong>Rs. {{ number_format((float)$order->total, 2) }}</strong></td>
                                <td>
                                    <span class="status-pill status-{{ strtolower($order->status) }}">{{ $order->status }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.orders.show', $order->order_id) }}" class="btn btn-outline-custom btn-sm">
                                        <i class="bi bi-eye"></i> Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No orders found in the database.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="admin-panel h-100">
            <h2 class="mb-1">Order Pipeline Overview</h2>
            <p class="text-muted mb-4">Distribution of orders by operational status.</p>

            @php
                $totalStatusOrders = max(1, array_sum($statusCounts));
            @endphp

            <div class="d-flex flex-column gap-3">
                @foreach($statusCounts as $status => $count)
                    @php
                        $percentage = round(($count / $totalStatusOrders) * 100);
                        $barColor = match($status) {
                            'Pending' => 'bg-warning',
                            'Confirmed' => 'bg-info',
                            'Preparing' => 'bg-primary',
                            'Processing' => 'bg-secondary',
                            'Shipped' => 'bg-info-subtle text-dark',
                            'Delivered' => 'bg-success',
                            'Cancelled' => 'bg-danger',
                            default => 'bg-secondary'
                        };
                    @endphp
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $status }}</span>
                            <span class="text-muted">{{ $count }} ({{ $percentage }}%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <hr class="my-4">

            <div class="d-grid gap-2">
                <a href="{{ route('admin.orders') }}?status=Pending" class="btn btn-outline-warning btn-sm text-start">
                    <i class="bi bi-clock me-2"></i> Review {{ $statusCounts['Pending'] }} Pending Orders
                </a>
            </div>
        </section>
    </div>
</div>

{{-- Bottom Row: Recent Contact Messages (8 cols) & Quick Actions (4 cols) --}}
<div class="row g-3">
    <div class="col-lg-8">
        <section class="admin-panel h-100">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="mb-1">Recent Contact Messages</h2>
                    <p class="mb-0 text-muted">Inquiries and messages submitted by store visitors.</p>
                </div>
                <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-outline-custom btn-sm">
                    View All Messages <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Sender</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentMessages as $msg)
                            <tr>
                                <td>
                                    <strong>{{ $msg->name }}</strong>
                                    <small class="text-muted d-block">{{ $msg->email }}</small>
                                </td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 260px;">{{ $msg->subject }}</span>
                                </td>
                                <td>{{ \Illuminate\Support\Carbon::parse($msg->created_at)->diffForHumans() }}</td>
                                <td>
                                    @if($msg->is_read)
                                        <span class="badge bg-light text-muted border">Read</span>
                                    @else
                                        <span class="badge bg-danger">Unread</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.contact-messages.show', $msg->message_id) }}" class="btn btn-outline-custom btn-sm">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No messages received yet.</td>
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
            <p class="text-muted mb-3">Frequent administrative shortcuts.</p>

            <div class="d-grid gap-2">
                <a href="{{ route('admin.add-product') }}" class="btn btn-outline-custom text-start p-3">
                    <i class="bi bi-plus-circle text-primary-custom me-2"></i> Add New Product
                </a>
                <a href="{{ route('admin.products') }}" class="btn btn-outline-custom text-start p-3">
                    <i class="bi bi-box-seam text-primary-custom me-2"></i> Manage Products Catalogue
                </a>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-custom text-start p-3">
                    <i class="bi bi-tags text-primary-custom me-2"></i> Manage Categories
                </a>
                <a href="{{ route('admin.orders') }}" class="btn btn-outline-custom text-start p-3">
                    <i class="bi bi-receipt text-primary-custom me-2"></i> Manage Orders
                </a>
                <a href="{{ route('admin.customers') }}" class="btn btn-outline-custom text-start p-3">
                    <i class="bi bi-people text-primary-custom me-2"></i> View Customers
                </a>
                <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-outline-custom text-start p-3">
                    <i class="bi bi-chat-dots text-primary-custom me-2"></i> Read Contact Messages
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary text-start p-3" target="_blank">
                    <i class="bi bi-shop me-2"></i> Open Storefront
                </a>
            </div>
        </section>
    </div>
</div>
@endsection
