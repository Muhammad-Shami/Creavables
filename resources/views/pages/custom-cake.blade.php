@extends('layouts.app')

@section('content')
@include('components.page-hero', [
    'eyebrow' => 'MADE JUST FOR YOU',
    'heading' => 'Customize Your Cake',
    'subheading' => 'Share your idea with us. Our team will contact you to discuss the design, price and advance payment.'
])

<main class="section-pad">
    <div class="container" style="max-width: 900px;">
        <div class="admin-panel bg-white">
            <div class="mb-4">
                <h2 class="h3">Cake Customization Request</h2>
                <p class="text-muted mb-0">There is no instant price calculation. Our team will review your requirements and contact you.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger"><strong>Please check these details:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('custom-cake.store') }}" enctype="multipart/form-data">
                @csrf
                <h3 class="h5 mb-3">Your Contact Details</h3>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full Name *</label><input class="form-control" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" maxlength="120" required></div>
                    <div class="col-md-6"><label class="form-label">Phone / WhatsApp *</label><input class="form-control" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" maxlength="30" required></div>
                    <div class="col-md-6"><label class="form-label">Email (optional)</label><input type="email" class="form-control" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" value="{{ old('city') }}" maxlength="100"></div>
                    <div class="col-12"><label class="form-label">Delivery Address *</label><textarea class="form-control" name="delivery_address" rows="2" required>{{ old('delivery_address') }}</textarea></div>
                </div>

                <hr class="my-4">
                <h3 class="h5 mb-3">Cake Requirements</h3>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Flavour *</label><select class="form-select" name="flavour" required><option value="">Choose flavour</option>@foreach(['Chocolate','Vanilla','Red Velvet','Coffee','Butterscotch','Fruit','Other / Discuss with team'] as $flavour)<option value="{{ $flavour }}" @selected(old('flavour') === $flavour)>{{ $flavour }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Cake Size *</label><select class="form-select" name="size" required><option value="">Choose size</option>@foreach(['1 LB','2 LB','3 LB','4 LB','Other / Discuss with team'] as $size)<option value="{{ $size }}" @selected(old('size') === $size)>{{ $size }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label">Design / Shape Details *</label><textarea class="form-control" name="design_description" rows="3" maxlength="3000" placeholder="Describe the cake design, shape, colours and decoration you want." required>{{ old('design_description') }}</textarea></div>
                    <div class="col-md-6"><label class="form-label">Message on Cake (optional)</label><input class="form-control" name="cake_message" value="{{ old('cake_message') }}" maxlength="150" placeholder="Happy Birthday... "></div>
                    <div class="col-md-6"><label class="form-label">Required Date (optional)</label><input type="date" class="form-control" name="preferred_date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}"></div>
                    <div class="col-12"><label class="form-label">Reference Image (optional)</label><input type="file" class="form-control" name="reference_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small class="text-muted">Maximum 5 MB. JPG, PNG or WEBP.</small></div>
                    <div class="col-12"><label class="form-label">Special Instructions (optional)</label><textarea class="form-control" name="special_instructions" rows="2" maxlength="2000">{{ old('special_instructions') }}</textarea></div>
                </div>

                <div class="alert alert-info mt-4 mb-3">Submitting this form is only a request. Your order will be confirmed after our team discusses the price and advance payment with you and verifies the advance.</div>
                <button type="submit" class="btn btn-primary-custom">Submit Customization Request</button>
                <a href="{{ route('shop') }}" class="btn btn-outline-custom ms-2">Back to Shop</a>
            </form>
        </div>
    </div>
</main>
@endsection
