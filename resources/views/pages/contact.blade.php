@extends('layouts.app')

@section('title', 'Contact - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>

    <!-- Hero Section -->
    <section class="py-lg-8 py-5 text-center">
      <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
        <h1 class="display-5 mb-3">Contact Us</h1>
        <p class="text-muted lead">
          We’d love to hear from you! Get in touch with our team for any questions or feedback.
        </p>
        </div>
        </div>
      </div>
    </section>

    <!-- Contact Section -->
    <section class="py-5">
      <div class="container">
        <div class="row g-5 align-items-start">
          <!-- Contact Info -->
          <div class="col-md-4">
            <h4 class=" mb-4">Get in Touch</h4>
            <p class="text-muted mb-4">Whether you have a question about our products, need assistance, or just want to talk furniture — we’re here for you.</p>

            @php
              $contactSettings = $storeSettings ?? app(\App\Services\StoreSettingsService::class)->all();
            @endphp

            @if(($contactSettings['store_address'] ?? '') !== '')
              <div class=" d-flex align-items-start mb-3">
                <i class="bi bi-geo-alt-fill me-3 text-secondary" aria-hidden="true"></i>
                <div>
                  <h5 class="fw-semibold mb-1 text-uppercase text-xs">Address</h5>
                  <p class="text-muted mb-0">{{ $contactSettings['store_address'] }}</p>
                </div>
              </div>
            @endif

            <div class=" d-flex align-items-start mb-3">
              <i class="bi bi-envelope-fill me-3 text-secondary" aria-hidden="true"></i>
              <div>
                <h5 class="fw-semibold mb-1 text-uppercase text-xs">Email</h5>
                <p class="text-muted mb-0">
                  <a href="mailto:{{ $contactSettings['store_email'] }}" class="text-reset text-decoration-none">{{ $contactSettings['store_email'] }}</a>
                </p>
              </div>
            </div>

            @if(($contactSettings['store_phone'] ?? '') !== '')
              <div class=" d-flex align-items-start mb-3">
                <i class="bi bi-telephone-fill me-3 text-secondary" aria-hidden="true"></i>
                <div>
                  <h5 class="fw-semibold mb-1 text-uppercase text-xs">Phone</h5>
                  <p class="text-muted mb-0">{{ $contactSettings['store_phone'] }}</p>
                </div>
              </div>
            @endif
          </div>

          <!-- Contact Form -->
          <div class="col-md-8">
            <div class="card ">
              <div class="card-body p-lg-5">
                <h4 class=" mb-4">Send a Message</h4>
                @if($errors->any())
                  <div class="alert alert-danger">
                    <ul class="mb-0">
                      @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif
                <form method="POST" action="{{ route('contact.store') }}">
                  @csrf
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label for="contact-name" class="form-label">Full Name</label>
                      <input type="text" id="contact-name" name="name" value="{{ old('name', auth()->user()?->name) }}" class="form-control" placeholder="Your name" required />
                    </div>
                    <div class="col-md-6">
                      <label for="contact-email" class="form-label">Email</label>
                      <input type="email" id="contact-email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="form-control" placeholder="you@example.com" required />
                    </div>
                    <div class="col-12">
                      <label for="contact-subject" class="form-label">Subject</label>
                      <input type="text" id="contact-subject" name="subject" value="{{ old('subject') }}" class="form-control" placeholder="Subject" />
                    </div>
                    <div class="col-12">
                      <label for="contact-message" class="form-label">Message</label>
                      <textarea id="contact-message" name="message" class="form-control" rows="5" placeholder="Write your message here..." required>{{ old('message') }}</textarea>
                    </div>
                    <div class="col-12 text-end">
                      <button type="submit" class="btn btn-dark px-4">Send Message</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>

        <!-- Partner Showrooms Directory Preview -->
        <div class="mt-5 pt-4 border-top">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
              <h2 class="h4 mb-1">Partner Showrooms &amp; Pickup Studios</h2>
              <p class="text-muted small mb-0">Looking for a local showroom or pickup location? Explore verified partner studios across cities.</p>
            </div>
            <a href="{{ route('shops.index') }}" class="btn btn-outline-dark btn-sm rounded-2">All Showrooms &amp; Map &rarr;</a>
          </div>

          @if(isset($partnerShowrooms) && $partnerShowrooms->isNotEmpty())
            <div class="row g-3">
              @foreach($partnerShowrooms as $showroom)
                <div class="col-md-4">
                  <div class="card h-100 rounded-3">
                    <div class="card-body p-4 d-flex flex-column justify-content-between gap-2">
                      <div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                          <span class="fw-semibold">{{ $showroom->name }}</span>
                          <span class="badge bg-body-secondary text-body border">{{ $showroom->city }}</span>
                        </div>
                        <p class="text-muted small mb-2">{{ $showroom->formattedAddress() }}</p>
                      </div>
                      <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <a href="{{ route('shops.show', $showroom) }}" class="btn btn-outline-primary btn-sm rounded-2">Visit Shop</a>
                        <a href="{{ $showroom->directionsUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-2">Directions</a>
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <div class="card rounded-3">
              <div class="card-body p-4 text-center">
                <p class="text-muted mb-0">Explore verified partner studios in the <a href="{{ route('shops.index') }}">Showrooms Directory</a>.</p>
              </div>
            </div>
          @endif
        </div>
      </div>
    </section>


</main>
@endsection
