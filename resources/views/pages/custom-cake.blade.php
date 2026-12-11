@extends('layouts.app')

@section('content')
@include('components.page-hero', [
    'eyebrow' => 'MADE JUST FOR YOU',
    'heading' => 'Customize Your Cake',
    'subheading' => 'A little imagination, a lot of sweetness. Tell us what you have in mind and we’ll help bring your dream cake to life.',
    'class' => 'custom-cake-hero'
])

<main class="section-pad custom-cake-page">
    <div class="container custom-cake-container">
        <div class="custom-cake-intro">
            <span class="custom-cake-icon"><i class="bi bi-stars"></i></span>
            <div>
                <span class="eyebrow">YOUR IDEA, OUR CRAFT</span>
                <h2>Let’s create something <em>beautiful</em></h2>
                <p>Share a few details below. Our team will review your request and get in touch to discuss the design, price and advance payment.</p>
                <p class="mb-0">Prefer to see it first? <a href="{{ route('cake-designer.create') }}">Try the Live Cake Designer</a> and order instantly.</p>
            </div>
            <div class="custom-cake-note"><i class="bi bi-heart-fill"></i><span>Baked with love,<br>made for your moment.</span></div>
        </div>

        <div class="custom-cake-form-card">
            <div class="custom-cake-form-heading">
                <div><span class="eyebrow">PERSONALIZE YOUR ORDER</span><h2>Cake customization request</h2></div>
                <span class="required-hint"><span>*</span> Required fields</span>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger custom-cake-alert"><strong>Please check these details:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('custom-cake.store') }}" enctype="multipart/form-data">
                @csrf
                <section class="cake-form-section">
                    <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-person-heart"></i></span><div><h3>Your contact details</h3><p>How can we reach you about your cake?</p></div></div>
                    <div class="row g-4">
                        <div class="col-md-6"><label class="form-label" for="customer_name">Full Name <span>*</span></label><input id="customer_name" class="form-control" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" maxlength="120" placeholder="Enter your full name" required></div>
                        <div class="col-md-6"><label class="form-label" for="phone">Phone / WhatsApp <span>*</span></label><input id="phone" class="form-control" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" maxlength="30" placeholder="03XX XXXXXXX" required></div>
                        <div class="col-md-6"><label class="form-label" for="email">Email <small>(optional)</small></label><input id="email" type="email" class="form-control" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="150" placeholder="you@example.com"></div>
                        <div class="col-md-6"><label class="form-label" for="city">City</label><input id="city" class="form-control" name="city" value="{{ old('city') }}" maxlength="100" placeholder="Your city"></div>
                        <div class="col-12"><label class="form-label" for="delivery_address">Delivery Address <span>*</span></label><textarea id="delivery_address" class="form-control" name="delivery_address" rows="3" placeholder="Enter your complete delivery address" required>{{ old('delivery_address') }}</textarea></div>
                    </div>
                </section>

                <section class="cake-form-section">
                    <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-cake2-heart"></i></span><div><h3>Your dream cake</h3><p>Choose the details that will make it special.</p></div></div>
                    <div class="row g-4">
                        <div class="col-md-6"><label class="form-label" for="flavour">Flavour <span>*</span></label><select id="flavour" class="form-select" name="flavour" required><option value="">Choose your flavour</option>@foreach(['Chocolate','Vanilla','Red Velvet','Coffee','Butterscotch','Fruit','Other / Discuss with team'] as $flavour)<option value="{{ $flavour }}" @selected(old('flavour') === $flavour)>{{ $flavour }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label" for="size">Cake Size <span>*</span></label><select id="size" class="form-select" name="size" required><option value="">Choose cake size</option>@foreach(['1 LB','2 LB','3 LB','4 LB','Other / Discuss with team'] as $size)<option value="{{ $size }}" @selected(old('size') === $size)>{{ $size }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label" for="design_description">Design / Shape Details <span>*</span></label><textarea id="design_description" class="form-control" name="design_description" rows="4" maxlength="3000" placeholder="Describe the cake design, shape, colours and decorations you have in mind..." required>{{ old('design_description') }}</textarea><div class="form-help">Tell us as much as you can so we can understand your vision.</div></div>
                        <div class="col-md-6"><label class="form-label" for="cake_message">Message on Cake <small>(optional)</small></label><input id="cake_message" class="form-control" name="cake_message" value="{{ old('cake_message') }}" maxlength="150" placeholder="e.g. Happy Birthday!"></div>
                        <div class="col-md-6"><label class="form-label" for="preferred_date">Required Date <small>(optional)</small></label><input id="preferred_date" type="date" class="form-control" name="preferred_date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}"></div>
                        <div class="col-12"><label class="form-label" for="reference_image">Reference Image <small>(optional)</small></label><input id="reference_image" type="file" class="form-control cake-file-input" name="reference_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-help"><i class="bi bi-image me-1"></i> Upload an inspiration photo if you have one. Maximum 5 MB · JPG, PNG or WEBP.</div></div>
                        <div class="col-12"><label class="form-label" for="special_instructions">Special Instructions <small>(optional)</small></label><textarea id="special_instructions" class="form-control" name="special_instructions" rows="3" maxlength="2000" placeholder="Any allergies, delivery notes or extra details?">{{ old('special_instructions') }}</textarea></div>
                    </div>
                </section>

                <div class="custom-cake-info"><span><i class="bi bi-info-circle-fill"></i></span><div><strong>What happens next?</strong><p>Submitting this form is only a request. Our team will contact you to confirm the design, price and advance payment. Your order is confirmed after the advance is verified.</p></div></div>
                <div class="custom-cake-actions"><button type="submit" class="btn btn-primary-custom"><i class="bi bi-send me-2"></i>Send Customization Request</button><a href="{{ route('shop') }}" class="btn btn-outline-custom">Explore Our Shop</a></div>
            </form>
        </div>
        <p class="custom-cake-footer-note"><i class="bi bi-heart-fill"></i> Every celebration deserves a cake as special as the moment.</p>
    </div>
</main>
@endsection
