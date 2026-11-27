@extends('layouts.admin')

@section('title', 'Footer & Storefront Settings - Admin Console - Furnish')
@section('workspace_section', 'Footer & Contact')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Brand &amp; Storefront</span>
      <h1 class="h3 fw-semibold mb-1">Footer &amp; Contact Settings</h1>
      <p class="text-muted mb-0">Customize the storefront footer, newsletter signup, social links, copyright, and shared store contact info.</p>
    </div>
    <a href="{{ route('home') }}#site-footer" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-2">
      Preview Live Footer
    </a>
  </div>

  @include('admin.settings.partials.tabs')

  @if($errors->any())
    <div class="alert alert-danger mb-4">
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PATCH')

    <div class="row g-4">
      <div class="col-xl-7">
        <div class="card rounded-3 mb-4">
          <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-3">Footer Copy &amp; Newsletter</h2>

            <div class="mb-3">
              <label for="footer-headline" class="form-label">Footer Headline</label>
              <input type="text"
                     id="footer-headline"
                     name="footer_headline"
                     value="{{ old('footer_headline', $settings['footer_headline']) }}"
                     class="form-control"
                     maxlength="120"
                     required>
              <div class="form-text">Displayed prominently at the left of the dark storefront footer.</div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-5">
                <label for="footer-email-label" class="form-label">Email Section Label</label>
                <input type="text"
                       id="footer-email-label"
                       name="footer_email_label"
                       value="{{ old('footer_email_label', $settings['footer_email_label']) }}"
                       class="form-control"
                       maxlength="40"
                       required>
              </div>
              <div class="col-md-7">
                <label for="footer-copyright" class="form-label">Copyright Notice</label>
                <div class="input-group">
                  <span class="input-group-text">&copy; {{ now()->year }}</span>
                  <input type="text"
                         id="footer-copyright"
                         name="footer_copyright"
                         value="{{ old('footer_copyright', $settings['footer_copyright']) }}"
                         class="form-control"
                         maxlength="160"
                         required>
                </div>
              </div>
            </div>

            <div class="form-check form-switch pt-1">
              <input class="form-check-input"
                     type="checkbox"
                     role="switch"
                     id="footer-show-newsletter"
                     name="footer_show_newsletter"
                     value="1"
                     {{ old('footer_show_newsletter', $settings['footer_show_newsletter']) ? 'checked' : '' }}>
              <label class="form-check-label fw-medium" for="footer-show-newsletter">
                Show newsletter signup form in storefront footer
              </label>
            </div>
          </div>
        </div>

        <div class="card rounded-3">
          <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-1">Social Profiles</h2>
            <p class="text-muted small mb-3">Only platforms with a valid `https://` or `http://` URL appear on the storefront. Leave blank to hide.</p>

            <div class="row g-3">
              <div class="col-md-6">
                <label for="social-facebook" class="form-label">Facebook URL</label>
                <input type="url"
                       id="social-facebook"
                       name="social_facebook_url"
                       value="{{ old('social_facebook_url', $settings['social_facebook_url']) }}"
                       class="form-control"
                       placeholder="https://facebook.com/furnish">
              </div>
              <div class="col-md-6">
                <label for="social-twitter" class="form-label">X / Twitter URL</label>
                <input type="url"
                       id="social-twitter"
                       name="social_twitter_url"
                       value="{{ old('social_twitter_url', $settings['social_twitter_url']) }}"
                       class="form-control"
                       placeholder="https://x.com/furnish">
              </div>
              <div class="col-md-6">
                <label for="social-instagram" class="form-label">Instagram URL</label>
                <input type="url"
                       id="social-instagram"
                       name="social_instagram_url"
                       value="{{ old('social_instagram_url', $settings['social_instagram_url']) }}"
                       class="form-control"
                       placeholder="https://instagram.com/furnish">
              </div>
              <div class="col-md-6">
                <label for="social-linkedin" class="form-label">LinkedIn URL</label>
                <input type="url"
                       id="social-linkedin"
                       name="social_linkedin_url"
                       value="{{ old('social_linkedin_url', $settings['social_linkedin_url']) }}"
                       class="form-control"
                       placeholder="https://linkedin.com/company/furnish">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-5">
        <div class="card rounded-3 mb-4">
          <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-1">Shared Business Contact</h2>
            <p class="text-muted small mb-3">Synced automatically across Storefront Footer, Contact Page, and Printable Invoices.</p>

            <div class="mb-3">
              <label for="store-email" class="form-label">Support Email</label>
              <input type="email"
                     id="store-email"
                     name="store_email"
                     value="{{ old('store_email', $settings['store_email']) }}"
                     class="form-control"
                     required>
            </div>

            <div class="mb-3">
              <label for="store-phone" class="form-label">Phone Number</label>
              <input type="text"
                     id="store-phone"
                     name="store_phone"
                     value="{{ old('store_phone', $settings['store_phone']) }}"
                     class="form-control"
                     maxlength="50">
            </div>

            <div class="mb-4">
              <label for="store-address" class="form-label">Showroom / Store Address</label>
              <input type="text"
                     id="store-address"
                     name="store_address"
                     value="{{ old('store_address', $settings['store_address']) }}"
                     class="form-control"
                     maxlength="255">
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-primary rounded-2">Save Settings</button>
            </div>
          </div>
        </div>

        <div class="card rounded-3 overflow-hidden">
          <div class="card-body p-4 footer text-white" style="border-top: 0;">
            <span class="text-uppercase small fw-semibold d-block mb-2" style="letter-spacing: 0.08em; color: #b6afa4;">Current Footer Preview</span>
            <p class="h4 text-white fw-semibold mb-3">{{ $settings['footer_headline'] }}</p>
            <div class="small mb-2" style="color: #b6afa4;">{{ $settings['footer_email_label'] }}</div>
            <div class="h5 fw-light text-white mb-3">{{ $settings['store_email'] }}</div>
            <div class="d-flex flex-wrap gap-2 mb-3">
              @forelse($socialLinks as $social)
                <span class="badge bg-dark border border-secondary text-light">{{ str_replace('Furnish on ', '', $social['label']) }}</span>
              @empty
                <span class="small" style="color: #b6afa4;">No social URLs configured (icons hidden)</span>
              @endforelse
            </div>
            <div class="pt-3 border-top border-secondary small" style="color: #b6afa4;">
              &copy; {{ now()->year }} {{ $settings['footer_copyright'] }}
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>
@endsection
