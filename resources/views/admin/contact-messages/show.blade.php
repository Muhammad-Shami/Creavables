@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CUSTOMER MESSAGE</span>
        <h1>{{ $msg->subject }}</h1>
        <p>Received from <strong>{{ $msg->name }}</strong> on {{ \Illuminate\Support\Carbon::parse($msg->created_at)->format('F d, Y \a\t h:i A') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-outline-custom">
            <i class="bi bi-arrow-left me-1"></i> Back to Messages
        </a>
    </div>
</div>

<div class="row g-4">
    {{-- Main Message Content --}}
    <div class="col-lg-8">
        <div class="admin-panel mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center text-primary-custom fw-bold" style="width: 50px; height: 50px; font-size: 20px;">
                        {{ strtoupper(substr($msg->name, 0, 1)) }}
                    </div>
                    <div>
                        <h3 class="mb-0">{{ $msg->name }}</h3>
                        <small class="text-muted">{{ $msg->email }}</small>
                    </div>
                </div>
                <div>
                    @if($msg->is_read)
                        <span class="badge bg-light text-muted border px-3 py-2">
                            <i class="bi bi-check2 me-1"></i> Read
                        </span>
                    @else
                        <span class="badge bg-danger px-3 py-2">
                            <i class="bi bi-envelope-fill me-1"></i> Unread
                        </span>
                    @endif
                </div>
            </div>

            <h4 class="mb-3 text-dark fw-bold">{{ $msg->subject }}</h4>
            <div class="p-4 bg-light rounded-4 border mb-4" style="white-space: pre-line; line-height: 1.7; font-size: 15px;">
                {{ $msg->message }}
            </div>

            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                <form action="{{ route('admin.contact-messages.toggle-read', $msg->message_id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-custom btn-sm">
                        <i class="bi {{ $msg->is_read ? 'bi-envelope' : 'bi-envelope-check' }} me-1"></i>
                        {{ $msg->is_read ? 'Mark as Unread' : 'Mark as Read' }}
                    </button>
                </form>

                <form action="{{ route('admin.contact-messages.destroy', $msg->message_id) }}" method="POST" onsubmit="return confirm('Delete this message permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash3 me-1"></i> Delete Message
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-panel mb-4">
            <h3 class="mb-3"><i class="bi bi-reply me-1"></i> Reply by Email</h3>
            <form action="{{ route('admin.contact-messages.reply', $msg->message_id) }}" method="POST">
                @csrf
                <label class="form-label" for="reply_message">Your reply to {{ $msg->email }}</label>
                <textarea id="reply_message" name="reply_message" class="form-control @error('reply_message') is-invalid @enderror" rows="6" maxlength="5000" required placeholder="Hi {{ $msg->name }}, ...">{{ old('reply_message') }}</textarea>
                @error('reply_message')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <button type="submit" class="btn btn-primary-custom btn-sm mt-3">
                    <i class="bi bi-send me-1"></i> Send Reply
                </button>
            </form>
        </div>
    </div>

    {{-- Sender Details Sidebar --}}
    <div class="col-lg-4">
        <div class="admin-panel mb-4">
            <h3 class="mb-3">Sender Details</h3>
            <div class="d-flex flex-column gap-3">
                <div>
                    <small class="text-muted d-block">Sender Name</small>
                    <strong>{{ $msg->name }}</strong>
                </div>
                <div>
                    <small class="text-muted d-block">Email Address</small>
                    <a href="mailto:{{ $msg->email }}" class="text-link">
                        <i class="bi bi-envelope me-1"></i> {{ $msg->email }}
                    </a>
                </div>
                @if($msg->phone)
                    <div>
                        <small class="text-muted d-block">Contact Phone</small>
                        <a href="tel:{{ $msg->phone }}" class="text-link">
                            <i class="bi bi-telephone me-1"></i> {{ $msg->phone }}
                        </a>
                    </div>
                @endif
                <div>
                    <small class="text-muted d-block">Submitted At</small>
                    <span>{{ \Illuminate\Support\Carbon::parse($msg->created_at)->format('d M Y, h:i A') }}</span>
                    <small class="text-muted d-block">({{ \Illuminate\Support\Carbon::parse($msg->created_at)->diffForHumans() }})</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
