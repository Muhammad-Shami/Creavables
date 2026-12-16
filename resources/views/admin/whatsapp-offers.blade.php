@extends('layouts.admin')
@section('content')
<div class="admin-heading"><div><span class="eyebrow">MARKETING</span><h1>WhatsApp Offers</h1><p>Sent only to customers who asked for offers. Birthday and anniversary greetings go out automatically.</p></div></div>
<section class="admin-panel mb-3">
    <h2>Send a Message</h2>
    <form method="POST" action="{{ route('admin.whatsapp-offers.send') }}" onsubmit="return confirm('Send this message to all subscribers? Each message may be charged.')">
        @csrf
        <label class="form-label" for="type">Type</label>
        <select name="type" id="type" class="form-select mb-3">@foreach($types as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach</select>
        <label class="form-label" for="message">Message</label>
        <textarea name="message" id="message" class="form-control mb-3" rows="3" maxlength="500" required>{{ old('message') }}</textarea>
        <button type="submit" class="btn btn-primary-custom">Send to Subscribers</button>
    </form>
</section>
<section class="admin-panel">
    <h2>Subscribers ({{ $subscribers->total() }})</h2>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Name</th><th>Phone</th><th>Birthday</th><th>Anniversary</th><th></th></tr></thead>
        <tbody>
        @forelse($subscribers as $subscriber)
            <tr><td>{{ $subscriber->name }}</td><td>{{ $subscriber->phone }}</td><td>{{ $subscriber->birthday?->format('d M') ?? '-' }}</td><td>{{ $subscriber->anniversary?->format('d M') ?? '-' }}</td>
                <td><form method="POST" action="{{ route('admin.whatsapp-offers.destroy', $subscriber->subscriber_id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr>
        @empty
            <tr><td colspan="5" class="text-muted">No subscribers yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $subscribers->links() }}
</section>
@endsection
