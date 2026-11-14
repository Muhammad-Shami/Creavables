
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

                <h2 class="display-heading">
                    Let's talk about <em>something sweet.</em>
                </h2>

                <p>Send us a note and our team will get back to you about your order or custom dessert idea.</p>

                <div class="contact-detail">
                    <i class="bi bi-envelope"></i>
                    <div>
                        <strong>Email</strong>
                        <span>Use the secure contact form and we will reply by email.</span>
                    </div>
                </div>

                <div class="contact-detail">
                    <i class="bi bi-telephone"></i>
                    <div>
                        <strong>Custom cake requests</strong>
                        <span>Share your design and delivery details in our custom cake form.</span>
                    </div>
                </div>

                <div class="contact-detail">
                    <i class="bi bi-geo-alt"></i>
                    <div>
                        <strong>Location</strong>
                        <span>Delivery options are confirmed when we contact you about your order.</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">

                <form class="form-panel needs-validation"
                      action="{{ route('contact.send') }}"
                      method="POST">

                    @csrf

                    <h2>Send a Message</h2>

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input
                                type="text"
                                name="name"
                                class="form-control"
                                value="{{ old('name') }}"
                                required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                value="{{ old('email') }}"
                                required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Subject</label>
                            <input
                                type="text"
                                name="subject"
                                class="form-control"
                                value="{{ old('subject') }}"
                                required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea
                                name="message"
                                class="form-control"
                                rows="5"
                                required>{{ old('message') }}</textarea>
                        </div>

                        <div class="col-12">
                            <button class="btn btn-primary-custom" type="submit">
                                Send Message
                            </button>
                        </div>

                    </div>
                </form>

            </div>
        </div>
    </div>
</main>

@endsection
