@extends('layouts.app')
@section('content')
@include('components.page-hero', [
    'eyebrow' => 'WE WOULD LOVE TO HEAR FROM YOU',
    'heading' => 'Say hello',
    'subheading' => 'Questions, feedback, or a sweet idea? Send us a message.'
])

<main class="section-pad">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-5">
                <span class="eyebrow">GET IN TOUCH</span>
                <h2 class="display-heading">Let's talk about <em>something sweet.</em></h2>
                <p>Have a question about an upcoming celebration, need a custom dessert arrangement, or want to share feedback? Fill out the form and our team will get back to you promptly.</p>
                
                <div class="contact-detail mt-4">
                    <i class="bi bi-envelope"></i>
                    <div>
                        <strong>Email Us</strong>
                        <span>hello@craveables.example</span>
                    </div>
                </div>
                <div class="contact-detail">
                    <i class="bi bi-telephone"></i>
                    <div>
                        <strong>Call or WhatsApp</strong>
                        <span>+92 300 0000000</span>
                    </div>
                </div>
                <div class="contact-detail">
                    <i class="bi bi-geo-alt"></i>
                    <div>
                        <strong>Bakery Studio</strong>
                        <span>Lahore & Islamabad, Pakistan</span>
                    </div>
                </div>
                <div class="contact-detail">
                    <i class="bi bi-clock"></i>
                    <div>
                        <strong>Opening Hours</strong>
                        <span>Monday – Sunday: 10:00 AM – 11:00 PM</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="form-panel">
                    <h2>Send a Message</h2>
                    <p class="text-muted mb-4">Leave your details and message below. We will review it directly in our management dashboard.</p>

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> Please fix the errors highlighted below.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('contact.submit') }}" method="POST" novalidate>
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="contact_name">Your Name <span class="text-danger">*</span></label>
                                <input id="contact_name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Full Name" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contact_email">Email Address <span class="text-danger">*</span></label>
                                <input id="contact_email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="you@example.com" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contact_phone">Phone Number <small class="text-muted">(Optional)</small></label>
                                <input id="contact_phone" name="phone" type="text" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="+92 3XX XXXXXXX">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="contact_subject">Subject <span class="text-danger">*</span></label>
                                <input id="contact_subject" name="subject" type="text" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" placeholder="e.g. Birthday Cake Inquiry" required>
                                @error('subject')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="contact_message">Your Message <span class="text-danger">*</span></label>
                                <textarea id="contact_message" name="message" class="form-control @error('message') is-invalid @enderror" rows="5" placeholder="Write your inquiry or feedback here..." required>{{ old('message') }}</textarea>
                                @error('message')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 mt-4">
                                <button class="btn btn-primary-custom" type="submit">
                                    <i class="bi bi-send me-2"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
