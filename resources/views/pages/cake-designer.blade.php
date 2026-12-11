@extends('layouts.app')

@section('content')
@include('components.page-hero', [
    'eyebrow' => 'DESIGN IT YOURSELF',
    'heading' => 'Live Cake Designer',
    'subheading' => 'Pick the shape, flavour, colours and toppings — watch your cake come to life and see the price instantly.',
    'class' => 'custom-cake-hero'
])

@php
    $old = fn ($field, $default) => old($field, $default);
    $selectedToppings = old('toppings', []);
@endphp

<main class="section-pad custom-cake-page">
    <div class="container">
        <form method="POST" action="{{ route('cake-designer.store') }}" id="cakeDesignerForm">
            @csrf
            <div class="row g-4">

                {{-- Live preview --}}
                <div class="col-lg-5">
                    <div class="custom-cake-form-card designer-preview-card">
                        <span class="eyebrow">LIVE PREVIEW</span>
                        <div class="designer-preview">
                            <svg id="cakeTop" viewBox="0 0 300 300" role="img" aria-label="Top view of your cake"></svg>
                            <svg id="cakeSide" viewBox="0 0 300 170" role="img" aria-label="Side view of your cake"></svg>
                        </div>
                        <div class="designer-price">
                            <span>Your price</span>
                            <strong id="designerPrice">Rs. 0</strong>
                        </div>
                        <p class="small text-muted mb-0" id="designerSummary"></p>
                    </div>
                </div>

                {{-- Options --}}
                <div class="col-lg-7">
                    <div class="custom-cake-form-card">

                        <section class="cake-form-section">
                            <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-bounding-box"></i></span><div><h3>Shape, size & tiers</h3><p>Choose the base of your cake.</p></div></div>
                            <label class="form-label d-block">Shape</label>
                            <div class="designer-options mb-3">
                                @foreach($options['shapes'] as $key => $shape)
                                    <input type="radio" class="btn-check" name="shape" id="shape-{{ $key }}" value="{{ $key }}" @checked($old('shape', 'round') === $key)>
                                    <label class="designer-chip" for="shape-{{ $key }}">{{ $shape['label'] }}{{ $shape['price'] ? ' +Rs. '.number_format($shape['price']) : '' }}</label>
                                @endforeach
                            </div>
                            <label class="form-label d-block">Size</label>
                            <div class="designer-options mb-3">
                                @foreach($options['sizes'] as $key => $size)
                                    <input type="radio" class="btn-check" name="size" id="size-{{ $key }}" value="{{ $key }}" @checked($old('size', '2lb') === $key)>
                                    <label class="designer-chip" for="size-{{ $key }}">{{ $size['label'] }}</label>
                                @endforeach
                            </div>
                            <label class="form-label d-block">Tiers</label>
                            <div class="designer-options">
                                @foreach($options['tiers'] as $key => $tier)
                                    <input type="radio" class="btn-check" name="tiers" id="tiers-{{ $key }}" value="{{ $key }}" @checked((string) $old('tiers', '1') === (string) $key)>
                                    <label class="designer-chip" for="tiers-{{ $key }}">{{ $tier['label'] }}{{ $tier['price'] ? ' +Rs. '.number_format($tier['price']) : '' }}</label>
                                @endforeach
                            </div>
                        </section>

                        <section class="cake-form-section">
                            <div class="cake-section-title"><span class="cake-section-icon"><i class="bi bi-palette"></i></span><div><h3>Flavour & colour</h3><p>What's inside and how it looks outside.</p></div></div>
                            <label class="form-label d-block">Sponge flavour</label>
                            <div class="designer-options mb-3">
                                @foreach($options['sponges'] as $key => $sponge)
                                    <input type="radio" class="btn-check" name="sponge" id="sponge-{{ $key }}" value="{{ $key }}" @checked($old('sponge', 'vanilla') === $key)>
                                    <label class="designer-chip" for="sponge-{{ $key }}"><span class="designer-swatch" style="background: {{ $sponge['color'] }}"></span>{{ $sponge['label'] }}{{ $sponge['price'] ? ' +Rs. '.number_format($sponge['price']) : '' }}</label>
                                @endforeach
                            </div>
                            <label class="form-label d-block">Frosting colour</label>
                            <div class="designer-options">
                                @foreach($options['frostings'] as $key => $frosting)
                                    <input type="radio" class="btn-check" name="frosting" id="frosting-{{ $key }}" value="{{ $key }}" @checked($old('frosting', 'blush-pink') === $key)>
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
                            <input id="message" name="message" class="form-control" maxlength="40" value="{{ old('message') }}" placeholder="e.g. Happy Birthday Sara!">
                        </section>

                        <div class="custom-cake-actions">
                            <button type="submit" class="btn btn-primary-custom"><i class="bi bi-bag-plus me-2"></i>Add Designed Cake to Cart</button>
                            <a href="{{ route('custom-cake.create') }}" class="btn btn-outline-custom">Need something different? Send a request</a>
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
