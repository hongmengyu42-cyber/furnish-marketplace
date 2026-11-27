@extends('layouts.app')

@section('title', 'Sell on Furnish - Partner With Us')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center bg-body-tertiary border-bottom">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-7">
          <span class="badge bg-body-secondary text-body border text-uppercase mb-2">Partner Onboarding</span>
          <h1 class="display-5 mb-3">Sell on Furnish</h1>
          <p class="lead text-muted mb-0">Bring your woodworking workshop or furniture showroom across Phnom Penh, Kampong Cham, Siem Reap, and beyond directly to design-conscious buyers.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-7 py-5">
    <div class="container">
      <div class="row g-5">
        <div class="col-lg-5">
          <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-4 p-lg-5">
              <h2 class="h4 mb-3">Why Partner With Furnish</h2>
              <ul class="list-unstyled d-grid gap-3 text-muted mb-4">
                <li class="d-flex gap-2">
                  <i class="bi bi-check2-circle text-success mt-1"></i>
                  <span><strong>Dedicated Shop Studio:</strong> Manage listings, finish variants, stock counts, and courier tracking from your own workspace.</span>
                </li>
                <li class="d-flex gap-2">
                  <i class="bi bi-geo-alt text-primary mt-1"></i>
                  <span><strong>Local Showroom Discovery:</strong> Appear in city filters, the interactive Showrooms map, and proximity search.</span>
                </li>
                <li class="d-flex gap-2">
                  <i class="bi bi-box-seam text-warning mt-1"></i>
                  <span><strong>Flexible Pickup or Freight:</strong> Enable walk-in showroom collection with hours or operate dispatch-only workshops.</span>
                </li>
              </ul>
              <a href="{{ route('shops.index') }}" class="btn btn-outline-dark btn-sm rounded-2">Explore Existing Showrooms</a>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          @if($errors->any())
            <div class="alert alert-danger mb-4">
              <ul class="mb-0">
                @foreach($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          @guest
            <div class="card border-0 shadow-sm rounded-3">
              <div class="card-body p-4 p-lg-5 text-center">
                <h2 class="h4 mb-2">Sign in to Apply</h2>
                <p class="text-muted mb-4">Create or sign into your verified Furnish account to submit your showroom details for Admin approval.</p>
                <div class="d-flex justify-content-center gap-2">
                  <a href="{{ route('login') }}" class="btn btn-dark">Login</a>
                  <a href="{{ route('register') }}" class="btn btn-outline-dark">Create Account</a>
                </div>
              </div>
            </div>
          @else
            @if(auth()->user()->canManageShop())
              <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-body p-4 p-lg-5">
                  <h2 class="h4 mb-2">Studio Access Active</h2>
                  <p class="text-muted mb-4">Your account already operates on Furnish ({{ auth()->user()->roleLabel() }}).</p>
                  <a href="{{ route('shop.dashboard') }}" class="btn btn-dark">Open Shop Studio</a>
                </div>
              </div>
            @else
              @if($applications->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                  <div class="card-body p-4">
                    <h2 class="h5 mb-3">Your Application History</h2>
                    <div class="d-grid gap-3">
                      @foreach($applications as $app)
                        <div class="border rounded-2 p-3 bg-body-tertiary">
                          <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong>{{ $app->shop_name }}</strong>
                            <span class="badge text-uppercase {{ $app->status === \App\Models\MerchantApplication::STATUS_APPROVED ? 'bg-success' : ($app->status === \App\Models\MerchantApplication::STATUS_REJECTED ? 'bg-danger' : 'admin-badge-warn') }}">
                              {{ $app->status }}
                            </span>
                          </div>
                          <small class="text-muted d-block">{{ $app->formattedAddress() }}</small>
                          <small class="text-muted d-block">Submitted {{ $app->created_at->format('M d, Y') }}</small>
                          @if(filled($app->reviewer_notes))
                            <p class="small mb-0 mt-2"><strong>Review Note:</strong> {{ $app->reviewer_notes }}</p>
                          @endif
                        </div>
                      @endforeach
                    </div>
                  </div>
                </div>
              @endif

              @if(!$hasPending)
                <div class="card border-0 shadow-sm rounded-3">
                  <div class="card-body p-4 p-lg-5">
                    <h2 class="h4 mb-1">Submit Partner Showroom Application</h2>
                    <p class="text-muted small mb-4">Verified email required upon submission. Once approved by an Admin, your showroom will go live immediately.</p>

                    <form method="POST" action="{{ route('sell.store') }}">
                      @csrf
                      <div class="row g-3">
                        <div class="col-md-7">
                          <label for="shop_name" class="form-label">Studio / Showroom Name</label>
                          <input type="text" id="shop_name" name="shop_name" value="{{ old('shop_name') }}" class="form-control" placeholder="Mekong Craft Phnom Penh" required>
                        </div>
                        <div class="col-md-5">
                          <label for="phone" class="form-label">Business Phone</label>
                          <input type="text" id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="form-control" placeholder="+855 23 880 1200" required>
                        </div>
                        <div class="col-12">
                          <label for="address_line" class="form-label">Street Address</label>
                          <input type="text" id="address_line" name="address_line" value="{{ old('address_line') }}" class="form-control" placeholder="No. 142 Street 51, Boeung Keng Kang 1" required>
                        </div>
                        <div class="col-md-5">
                          <label for="city" class="form-label">City</label>
                          <input type="text" id="city" name="city" value="{{ old('city') }}" class="form-control" placeholder="Phnom Penh" required>
                        </div>
                        <div class="col-md-4">
                          <label for="state" class="form-label">Province / State</label>
                          <input type="text" id="state" name="state" value="{{ old('state') }}" class="form-control" placeholder="Phnom Penh">
                        </div>
                        <div class="col-md-3">
                          <label for="postal_code" class="form-label">Postal Code</label>
                          <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code') }}" class="form-control" placeholder="120102">
                        </div>
                        <div class="col-md-6">
                          <label for="country" class="form-label">Country</label>
                          <input type="text" id="country" name="country" value="{{ old('country', 'Cambodia') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                          <label for="opening_hours" class="form-label">Opening Hours</label>
                          <input type="text" id="opening_hours" name="opening_hours" value="{{ old('opening_hours') }}" class="form-control" placeholder="Mon-Sat, 9:00 AM - 7:00 PM">
                        </div>
                        <div class="col-12">
                          <label for="delivery_zones" class="form-label">Delivery Coverage Zones</label>
                          <input type="text" id="delivery_zones" name="delivery_zones" value="{{ old('delivery_zones') }}" class="form-control" placeholder="Phnom Penh Metro, Kampong Cham & Siem Reap">
                        </div>
                        <div class="col-12">
                          <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="pickup_enabled" name="pickup_enabled" value="1" {{ old('pickup_enabled', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="pickup_enabled">Offer walk-in local showroom pickup</label>
                          </div>
                        </div>
                        <div class="col-12">
                          <label for="pitch" class="form-label">Craft &amp; Catalog Description</label>
                          <textarea id="pitch" name="pitch" rows="4" class="form-control" minlength="20" placeholder="Tell us about your materials, workshop location, and signature pieces..." required>{{ old('pitch') }}</textarea>
                        </div>
                        <div class="col-12 text-end">
                          <button type="submit" class="btn btn-dark px-4">Submit Application</button>
                        </div>
                      </div>
                    </form>
                  </div>
                </div>
              @else
                <div class="alert alert-info mb-0">
                  <strong>Pending Review:</strong> Your application is queued for Admin review. We will email you at <strong>{{ auth()->user()->email }}</strong> once reviewed.
                </div>
              @endif
            @endif
          @endguest
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
