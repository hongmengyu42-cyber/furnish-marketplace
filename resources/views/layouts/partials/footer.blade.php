@php
  $settings = $storeSettings ?? app(\App\Services\StoreSettingsService::class)->all();
  $socials = $footerSocialLinks ?? app(\App\Services\StoreSettingsService::class)->socialLinks();
@endphp

<footer id="site-footer" class="bg-dark pt-7 pb-5 footer">
  <div class="container">
    <div class="row align-items-center gy-4 pb-5 border-bottom border-secondary-subtle">
      <div class="col-md-4 col-12">
        @include('layouts.partials.brand')
      </div>
      <div class="col-md-8 col-12 d-flex justify-content-start justify-content-md-end">
        <ul class="list-unstyled mb-0 d-flex flex-wrap gap-3 gap-md-4">
          <li><a href="{{ route('home') }}" class="ft-links text-decoration-none">Home</a></li>
          <li><a href="{{ route('products.index') }}" class="ft-links text-decoration-none">Products</a></li>
          <li><a href="{{ route('shops.index') }}" class="ft-links text-decoration-none">Showrooms</a></li>
          <li><a href="{{ route('orders.track') }}" class="ft-links text-decoration-none">Track Order</a></li>
          <li><a href="{{ route('sell.index') }}" class="ft-links text-decoration-none">Sell on Furnish</a></li>
          <li><a href="{{ route('testimonials') }}" class="ft-links text-decoration-none">Testimonials</a></li>
          <li><a href="{{ route('about') }}" class="ft-links text-decoration-none">About Us</a></li>
          <li><a href="{{ route('contact') }}" class="ft-links text-decoration-none">Contact</a></li>
        </ul>
      </div>
    </div>

    <div class="row justify-content-between align-items-center gy-4 py-6">
      <div class="col-lg-6">
        <h2 class="display-4 text-white mb-0">{{ $settings['footer_headline'] }}</h2>
      </div>

      <div class="col-lg-5">
        @if(($settings['footer_show_newsletter'] ?? '1') === '1')
          <form action="{{ route('newsletter.store') }}" method="POST" class="footer-newsletter-form mb-3">
            @csrf
            <label for="footer-newsletter-email" class="visually-hidden">Email address for newsletter</label>
            <div class="input-group">
              <input type="email"
                     id="footer-newsletter-email"
                     name="email"
                     value="{{ old('email') }}"
                     autocomplete="email"
                     class="form-control footer-newsletter-input {{ $errors->newsletter->has('email') ? 'is-invalid' : '' }}"
                     placeholder="Enter your email for design updates"
                     required>
              <button type="submit" class="btn btn-outline-light footer-newsletter-btn">Subscribe</button>
            </div>
            @if($errors->newsletter->has('email'))
              <div class="small text-danger mt-2">{{ $errors->newsletter->first('email') }}</div>
            @endif
          </form>
        @endif

        @if(!empty($socials))
          <div class="d-flex flex-wrap gap-2 justify-content-start justify-content-lg-end">
            @foreach($socials as $social)
              <a href="{{ $social['url'] }}"
                 target="_blank"
                 rel="noopener noreferrer"
                 aria-label="{{ $social['label'] }}"
                 class="btn btn-outline-light btn-icon">
                <i class="bi {{ $social['icon'] }}" aria-hidden="true"></i>
              </a>
            @endforeach
          </div>
        @endif
      </div>
    </div>

    <div class="row justify-content-between align-items-center gy-4 pb-5">
      <div class="col-md-6">
        <span class="d-block small text-uppercase mb-1" style="letter-spacing: 0.08em;">{{ $settings['footer_email_label'] }}</span>
        <a href="mailto:{{ $settings['store_email'] }}" class="h3 fw-light footer-email-link text-decoration-none">
          {{ $settings['store_email'] }}
        </a>
        @if(($settings['store_phone'] ?? '') !== '' || ($settings['store_address'] ?? '') !== '')
          <p class="small mb-0 mt-2 footer-meta-line">
            @if(($settings['store_address'] ?? '') !== '')
              <span>{{ $settings['store_address'] }}</span>
            @endif
            @if(($settings['store_address'] ?? '') !== '' && ($settings['store_phone'] ?? '') !== '')
              <span> &middot; </span>
            @endif
            @if(($settings['store_phone'] ?? '') !== '')
              <span>{{ $settings['store_phone'] }}</span>
            @endif
          </p>
        @endif
      </div>

      <div class="col-md-6 d-flex justify-content-start justify-content-md-end">
        <a href="{{ route('contact') }}" class="btn btn-outline-light">Contact us</a>
      </div>
    </div>

    <hr class="border-secondary opacity-50 my-0">

    <div class="row pt-4 align-items-center gy-2">
      <div class="col-md-6 text-center text-md-start">
        <p class="mb-0 small">&copy; {{ now()->year }} {{ $settings['footer_copyright'] }}</p>
      </div>
      <div class="col-md-6 text-center text-md-end small">
        <a href="{{ route('privacy') }}" class="ft-links text-decoration-none me-3">Privacy Policy</a>
        <a href="{{ route('terms') }}" class="ft-links text-decoration-none">Terms of Service</a>
      </div>
    </div>
  </div>
</footer>
