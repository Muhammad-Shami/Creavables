@extends('layouts.app')

@section('content')
@include('components.page-hero', [
    'eyebrow' => 'MADE JUST FOR YOU',
    'heading' => 'Customize Your Cake',
    'subheading' => 'Design your cake with a live preview and order it instantly, or tell us your own idea and we’ll bring it to life.',
    'class' => 'custom-cake-hero'
])

@php
    $selectedToppings = old('toppings', []);
@endphp

<main class="section-pad custom-cake-page">
    <div class="container">
        @if ($errors->any())
            <div class="alert alert-danger custom-cake-alert"><strong>Please check these details:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        {{-- One form: "Add to Cart" uses the designer route, "Send Request" uses the request route. --}}
        <form method="POST" action="{{ route('custom-cake.store') }}" enctype="multipart/form-data" id="cakeDesignerForm">
            @csrf
            <div class="row g-4">

                {{-- Live preview --}}
                <div class="col-lg-5">
                    <div class="custom-cake-form-card designer-preview-card">
                        <span class="eyebrow">LIVE PREVIEW</span>
                        <div class="designer-preview">
                            <svg id="cakeTop" viewBox="0 0 320 370" role="img" aria-label="Preview of your cake"></svg>
                            <div class="designer-slice">
                                <span class="eyebrow">INSIDE YOUR CAKE</span>
                                <svg id="cakeSide" viewBox="0 0 300 130" role="img" aria-label="A slice showing your sponge flavour"></svg>
                            </div>
                        </div>
                        <div class="designer-price">
                            <span>Your price</span>
                            <strong id="designerPrice">Rs. 0</strong>
                        </div>
                        <p class="small text-muted" id="designerSummary"></p>
                        <button type="submit" class="btn btn-primary-custom w-100" id="addDesignToCart" formaction="{{ route('cake-designer.store') }}" formnovalidate><i class="bi bi-bag-plus me-2"></i>Add to Cart</button>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="custom-cake-form-card">

                        <section class="cake-form-section">
                            <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-bounding-box"></i></span><div><h3>Shape, size & tiers</h3><p>Choose the base of your cake.</p></div></div>
                            <label class="form-label d-block">Shape</label>
                            <div class="designer-options mb-3">
                                @foreach($options['shapes'] as $key => $shape)
                                    <input type="radio" class="btn-check" name="shape" id="shape-{{ $key }}" value="{{ $key }}" @checked(old('shape', 'round') === $key)>
                                    <label class="designer-chip" for="shape-{{ $key }}">{{ $shape['label'] }}{{ $shape['price'] ? ' +Rs. '.number_format($shape['price']) : '' }}</label>
                                @endforeach
                            </div>
                            <label class="form-label d-block">Size</label>
                            <div class="designer-options mb-3">
                                @foreach($options['sizes'] as $key => $size)
                                    <input type="radio" class="btn-check" name="size" id="size-{{ $key }}" value="{{ $key }}" @checked(old('size', '2lb') === $key)>
                                    <label class="designer-chip" for="size-{{ $key }}">{{ $size['label'] }}</label>
                                @endforeach
                            </div>
                            <label class="form-label d-block">Tiers</label>
                            <div class="designer-options">
                                @foreach($options['tiers'] as $key => $tier)
                                    <input type="radio" class="btn-check" name="tiers" id="tiers-{{ $key }}" value="{{ $key }}" @checked((string) old('tiers', '1') === (string) $key)>
                                    <label class="designer-chip" for="tiers-{{ $key }}">{{ $tier['label'] }}{{ $tier['price'] ? ' +Rs. '.number_format($tier['price']) : '' }}</label>
                                @endforeach
                            </div>
                        </section>

                        <section class="cake-form-section">
                            <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-palette"></i></span><div><h3>Flavour & colour</h3><p>What's inside and how it looks outside.</p></div></div>
                            <label class="form-label d-block">Flavour</label>
                            <div class="designer-options mb-3">
                                @foreach($options['sponges'] as $key => $sponge)
                                    <input type="radio" class="btn-check" name="sponge" id="sponge-{{ $key }}" value="{{ $key }}" @checked(old('sponge', 'vanilla') === $key)>
                                    <label class="designer-chip" for="sponge-{{ $key }}"><span class="designer-swatch" style="background: {{ $sponge['color'] }}"></span>{{ $sponge['label'] }}{{ $sponge['price'] ? ' +Rs. '.number_format($sponge['price']) : '' }}</label>
                                @endforeach
                            </div>
                            <label class="form-label d-block">Frosting colour</label>
                            <div class="designer-options">
                                @foreach($options['frostings'] as $key => $frosting)
                                    <input type="radio" class="btn-check" name="frosting" id="frosting-{{ $key }}" value="{{ $key }}" @checked(old('frosting', 'blush-pink') === $key)>
                                    <label class="designer-chip" for="frosting-{{ $key }}"><span class="designer-swatch" style="background: {{ $frosting['color'] }}"></span>{{ $frosting['label'] }}</label>
                                @endforeach
                            </div>
                        </section>

                        <section class="cake-form-section">
                            <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-stars"></i></span><div><h3>Toppings & message</h3><p>Add the finishing touches.</p></div></div>
                            <label class="form-label d-block">Toppings</label>
                            <div class="designer-options mb-3">
                                @foreach($options['toppings'] as $key => $topping)
                                    <input type="checkbox" class="btn-check" name="toppings[]" id="topping-{{ $key }}" value="{{ $key }}" @checked(in_array($key, $selectedToppings, true))>
                                    <label class="designer-chip" for="topping-{{ $key }}">{{ $topping['label'] }} +Rs. {{ number_format($topping['price']) }}</label>
                                @endforeach
                            </div>
                            <label class="form-label" for="message">Message on cake <small>(optional, up to 40 characters)</small></label>
                            <input id="message" name="message" class="form-control" maxlength="40" value="{{ old('message') }}" placeholder="e.g. Happy Birthday!">
                        </section>

                        <div id="customRequest">
                            <div class="custom-cake-info"><span><i class="bi bi-info-circle-fill"></i></span><div><strong>Want your own design or a photo copied?</strong><p>Fill in the details below and press Send Customization Request. Your choices above are sent with it, and our team will contact you about the price and advance payment. To order only the design above, just press Add to Cart.</p></div></div>

                            <section class="cake-form-section">
                                <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-cake2-heart"></i></span><div><h3>Your idea</h3><p>Tell us what the preview can't show.</p></div></div>
                                <div class="row g-4">
                                    <div class="col-12"><label class="form-label" for="design_description">Design Details <span>*</span></label><textarea id="design_description" class="form-control" name="design_description" rows="4" maxlength="2500" placeholder="Describe the theme, decorations and anything else you have in mind..." required>{{ old('design_description') }}</textarea></div>
                                    <div class="col-md-6"><label class="form-label" for="preferred_date">Required Date <small>(optional)</small></label><input id="preferred_date" type="date" class="form-control" name="preferred_date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}"></div>
                                    <div class="col-md-6"><label class="form-label" for="reference_image">Reference Image <small>(optional)</small></label><input id="reference_image" type="file" class="form-control cake-file-input" name="reference_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-help">Maximum 2 MB · JPG, PNG or WEBP.</div></div>
                                    <div class="col-12"><label class="form-label" for="special_instructions">Special Instructions <small>(optional)</small></label><textarea id="special_instructions" class="form-control" name="special_instructions" rows="3" maxlength="2000" placeholder="Any allergies, delivery notes or extra details?">{{ old('special_instructions') }}</textarea></div>
                                </div>
                            </section>

                            <section class="cake-form-section">
                                <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-person-heart"></i></span><div><h3>Your contact details</h3><p>How can we reach you about your cake?</p></div></div>
                                <div class="row g-4">
                                    <div class="col-md-6"><label class="form-label" for="customer_name">Full Name <span>*</span></label><input id="customer_name" class="form-control" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" maxlength="120" placeholder="Enter your full name" required></div>
                                    <div class="col-md-6"><label class="form-label" for="phone">Phone / WhatsApp <span>*</span></label><input id="phone" class="form-control" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" type="tel" pattern="(\+92|0)[ \-]?3[0-9]{2}[ \-]?[0-9]{7}" title="Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567)." maxlength="30" placeholder="+92 3XX XXXXXXX" required><div class="invalid-feedback">Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567).</div></div>
                                    <div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="150" placeholder="you@example.com" required><small class="text-muted d-block">We email your cake price and the advance payment link here.</small>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                    <div class="col-md-6"><label class="form-label" for="city">City</label><input id="city" class="form-control" name="city" value="{{ old('city') }}" maxlength="100" placeholder="Your city"></div>
                                    <div class="col-12"><label class="form-label" for="delivery_address">Delivery Address <span>*</span></label><textarea id="delivery_address" class="form-control" name="delivery_address" rows="3" placeholder="Enter your complete delivery address" required>{{ old('delivery_address') }}</textarea></div>
                                </div>
                            </section>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="whatsapp_opt_in" id="whatsapp_opt_in" value="1" @checked(old('whatsapp_opt_in'))>
                                    <label class="form-check-label" for="whatsapp_opt_in">Send me updates about this cake request on WhatsApp</label>
                                </div>
                                @include('components.whatsapp-offers')
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="advance_agreed" id="advance_agreed" value="1" @checked(old('advance_agreed')) required>
                                <label class="form-check-label" for="advance_agreed">I agree to pay <strong>{{ \App\Models\CustomCakeRequest::ADVANCE_PERCENT }}% of the final price in advance</strong>. My order is confirmed only after this payment is received. <span class="text-muted" id="advanceEstimate" data-percent="{{ \App\Models\CustomCakeRequest::ADVANCE_PERCENT }}"></span></label>
                            </div>

                            <div class="custom-cake-actions"><button type="submit" class="btn btn-primary-custom" id="sendCakeRequest"><i class="bi bi-send me-2"></i>Send Customization Request</button></div>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </div>
</main>

<script type="application/json" id="cakeDesignerOptions">@json($options)</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/cake-designer.js') }}"></script>
@endpush
