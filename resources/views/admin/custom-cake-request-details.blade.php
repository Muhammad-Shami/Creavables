@extends('layouts.admin')
@section('content')
<div class="admin-heading"><div><span class="eyebrow">REQUEST #{{ $customRequest->request_id }}</span><h1>Customized Cake Request</h1><p>Review the customer requirements and contact them to agree on price and advance payment.</p></div><a href="{{ route('admin.custom-cake-requests') }}" class="btn btn-outline-custom">Back to Requests</a></div>
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
<div class="row g-3">
    <div class="col-lg-7"><section class="admin-panel h-100"><div class="d-flex justify-content-between align-items-center"><h2>Customer & Cake Details</h2><span class="status-pill">{{ $customRequest->status }}</span></div>
        <div class="row g-3 mt-1"><div class="col-sm-6"><small class="text-muted">Customer</small><p>{{ $customRequest->customer_name }}</p></div><div class="col-sm-6"><small class="text-muted">Phone / WhatsApp</small><p>{{ $customRequest->phone }}</p><a class="btn btn-sm btn-outline-success" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D+/', '', $customRequest->phone) }}?text={{ urlencode('Hello '.$customRequest->customer_name.', we are contacting you about Craveable custom cake request #'.$customRequest->request_id.'.') }}"><i class="bi bi-whatsapp me-1"></i> Contact on WhatsApp</a></div>
        <div class="col-sm-6"><small class="text-muted">Email</small><p>{{ $customRequest->email ?: 'Not provided' }}</p></div><div class="col-sm-6"><small class="text-muted">Required Date</small><p>{{ $customRequest->preferred_date?->format('d M Y') ?: 'Not specified' }}</p></div><div class="col-sm-6"><small class="text-muted">Flavour</small><p>{{ $customRequest->flavour }}</p></div><div class="col-sm-6"><small class="text-muted">Size</small><p>{{ $customRequest->size }}</p></div><div class="col-12"><small class="text-muted">Design / Shape</small><p>{{ $customRequest->design_description }}</p></div><div class="col-12"><small class="text-muted">Message on Cake</small><p>{{ $customRequest->cake_message ?: 'None' }}</p></div><div class="col-12"><small class="text-muted">Special Instructions</small><p>{{ $customRequest->special_instructions ?: 'None' }}</p></div><div class="col-12"><small class="text-muted">Delivery Address</small><p>{{ $customRequest->delivery_address }}{{ $customRequest->city ? ', '.$customRequest->city : '' }}</p></div>
        @if($customRequest->reference_image)<div class="col-12"><small class="text-muted d-block mb-2">Reference Image</small><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($customRequest->reference_image) }}" target="_blank" rel="noopener"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($customRequest->reference_image) }}" alt="Cake reference" class="img-fluid rounded" style="max-height:360px"></a></div>@endif
        </div>
        <p class="small text-muted mt-3 mb-0">Customer tracking link: <a href="{{ route('custom-cake.track', $customRequest->token) }}" target="_blank" rel="noopener">Open request status page</a></p>
    </section></div>
    <div class="col-lg-5"><section class="admin-panel mb-3"><h2>Update Request</h2><form method="POST" action="{{ route('admin.custom-cake-requests.status', $customRequest->request_id) }}">@csrf @method('PATCH')<label class="form-label">Status</label><select name="status" class="form-select mb-3" @disabled($customRequest->order_id)>@foreach(['New','Contacted','Awaiting Customer','Declined'] as $status)<option value="{{ $status }}" @selected($customRequest->status === $status)>{{ $status }}</option>@endforeach</select><label class="form-label">Admin Notes</label><textarea name="admin_notes" class="form-control mb-3" rows="3">{{ old('admin_notes', $customRequest->admin_notes) }}</textarea><button class="btn btn-outline-custom" type="submit" @disabled($customRequest->order_id)>Save Status</button></form></section>
    @if(!$customRequest->order_id && $customRequest->status !== 'Declined')<section class="admin-panel mb-3"><h2>Approve & Send Price</h2><p class="small text-muted">After you send the price, the customer can pay the {{ \App\Models\CustomCakeRequest::ADVANCE_PERCENT }}% advance online from their request page. The order is created automatically once Safepay confirms the payment. {{ $customRequest->email ? 'The price and payment link are emailed to ' . $customRequest->email . '.' : 'This request has no email address, so share the request page link with the customer.' }}{{ $customRequest->whatsapp_opt_in ? ' They are also sent on WhatsApp.' : '' }}</p>@if($customRequest->final_price !== null)<p class="small mb-3"><strong>Current quote:</strong> Rs. {{ number_format((float) $customRequest->final_price, 2) }} · Advance due: Rs. {{ number_format((float) $customRequest->advanceDue(), 2) }} · Remaining later: Rs. {{ number_format((float) $customRequest->final_price - (float) $customRequest->advanceDue(), 2) }}</p>@endif<form method="POST" action="{{ route('admin.custom-cake-requests.quote', $customRequest->request_id) }}">@csrf<label class="form-label">Final Price (Rs.)</label><input type="number" name="final_price" class="form-control mb-3" min="1" step="0.01" required value="{{ old('final_price', $customRequest->final_price) }}"><button type="submit" class="btn btn-outline-custom w-100">Approve & Send Price</button></form></section>
    <section class="admin-panel"><h2>Confirm Order (advance received offline)</h2><p class="small text-muted">Only if the customer paid the advance outside the website (e.g. bank transfer or cash). Enter the agreed amounts below. The advance must be at least {{ \App\Models\CustomCakeRequest::ADVANCE_PERCENT }}% of the final price.</p><form method="POST" action="{{ route('admin.custom-cake-requests.confirm', $customRequest->request_id) }}">@csrf<label class="form-label">Agreed Final Price (Rs.)</label><input type="number" name="final_price" class="form-control mb-3" min="1" step="0.01" required value="{{ old('final_price', $customRequest->final_price) }}"><label class="form-label">Advance Received (Rs.) <small class="text-muted">at least {{ \App\Models\CustomCakeRequest::ADVANCE_PERCENT }}% of the final price</small></label><input type="number" name="advance_amount" class="form-control mb-3" min="0" step="0.01" required value="{{ old('advance_amount', $customRequest->advance_amount ?? $customRequest->advanceDue()) }}"><div class="form-check mb-3"><input type="checkbox" class="form-check-input" id="advance_received" name="advance_received" value="1" required><label class="form-check-label" for="advance_received">I confirm that the agreed advance payment has actually been received.</label></div><button type="submit" class="btn btn-primary-custom w-100" onclick="return confirm('Create an order in the existing Orders system? Only continue after receiving the advance.')">Confirm & Create Order</button></form></section>
    @elseif($customRequest->order_id)
    <section class="admin-panel">
        <h2>Order Information</h2>
        <div class="alert alert-success mb-0">
            <p class="mb-2">
                <strong>Order:</strong>
                <a href="{{ route('admin.order-details', $customRequest->order_id) }}">
                    #{{ $customRequest->order_id }}
                </a>
            </p>
            <p class="mb-2">
                <strong>Request Status:</strong>
                {{ $customRequest->status }}
            </p>
            <p class="mb-2">
                <strong>Actual Order Status:</strong>
                {{ $orderStatus ?? 'Status unavailable' }}
            </p>
            <p class="mb-2">
                <strong>Final Price:</strong>
                Rs. {{ number_format((float)$customRequest->final_price, 2) }}
            </p>
            <p class="mb-0">
                <strong>Advance Received:</strong>
                Rs. {{ number_format((float)$customRequest->advance_amount, 2) }}
            </p>
        </div>
    </section>
    @endif
    </div>
</div>
@endsection
