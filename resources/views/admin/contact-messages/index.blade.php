@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CUSTOMER COMMUNICATIONS</span>
        <h1>Contact Messages</h1>
        <p>Inquiries, custom order requests, and customer feedback sent through the website.</p>
    </div>
    @if(isset($unreadCount) && $unreadCount > 0)
        <span class="badge bg-danger fs-6 px-3 py-2">
            <i class="bi bi-envelope-exclamation me-1"></i> {{ $unreadCount }} Unread {{ \Illuminate\Support\Str::plural('Message', $unreadCount) }}
        </span>
    @endif
</div>

{{-- Filters Toolbar --}}
<div class="admin-panel mb-4 p-3">
    <form action="{{ route('admin.contact-messages.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Search by sender, email, subject, or message text..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-md-3">
            <select name="filter" class="form-select">
                <option value="all" {{ request('filter') === 'all' ? 'selected' : '' }}>All Messages</option>
                <option value="unread" {{ request('filter') === 'unread' ? 'selected' : '' }}>Unread Only</option>
                <option value="read" {{ request('filter') === 'read' ? 'selected' : '' }}>Read Only</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request('search') || (request('filter') && request('filter') !== 'all'))
                <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-outline-secondary" title="Clear Filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Messages Table --}}
<div class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">Status</th>
                    <th>Sender Name</th>
                    <th>Email & Phone</th>
                    <th>Subject</th>
                    <th>Received</th>
                    <th class="text-end" style="min-width: 160px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($messages as $msg)
                    <tr class="{{ !$msg->is_read ? 'table-warning-subtle fw-semibold' : '' }}">
                        <td>
                            @if(!$msg->is_read)
                                <span class="badge bg-danger rounded-pill px-2 py-1" title="Unread Message">
                                    <i class="bi bi-envelope-fill"></i>
                                </span>
                            @else
                                <span class="badge bg-light text-muted border rounded-pill px-2 py-1" title="Read Message">
                                    <i class="bi bi-envelope-open"></i>
                                </span>
                            @endif
                        </td>
                        <td>
                            <strong class="text-dark">{{ $msg->name }}</strong>
                        </td>
                        <td>
                            <span>{{ $msg->email }}</span>
                            @if($msg->phone)
                                <small class="text-muted d-block">{{ $msg->phone }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="d-block text-dark">{{ $msg->subject }}</span>
                            <small class="text-muted d-block text-truncate" style="max-width: 320px;">{{ $msg->message }}</small>
                        </td>
                        <td>
                            <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($msg->created_at)->format('d M Y, h:i A') }}</small>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.contact-messages.show', $msg->message_id) }}" class="btn btn-sm btn-outline-custom" title="View Full Message">
                                    <i class="bi bi-eye"></i> View
                                </a>
                                <form action="{{ route('admin.contact-messages.toggle-read', $msg->message_id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ $msg->is_read ? 'Mark as Unread' : 'Mark as Read' }}">
                                        <i class="bi {{ $msg->is_read ? 'bi-envelope' : 'bi-envelope-check' }}"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.contact-messages.destroy', $msg->message_id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this message from {{ addslashes($msg->name) }}?');" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Message">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-chat-dots fs-1 d-block mb-2"></i>
                            No contact messages found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($messages->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $messages->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
