@extends('layouts.shop')

@section('title', 'Shop Profile & Location - Shop Studio - Furnish')
@section('workspace_section', 'Shop & Location')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Showroom Identity</span>
      <h1 class="h3 fw-semibold mb-1">Shop Profile &amp; Location</h1>
      <p class="text-muted mb-0">Configure your showroom address, map coordinates, hours, and local pickup availability.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      @if($shop)
        <span class="badge {{ $shop->is_verified ? 'bg-success' : 'admin-badge-warn' }}">
          {{ $shop->is_verified ? 'Verified Partner' : 'Pending Admin Approval' }}
        </span>
        <a href="{{ route('shops.show', $shop) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-2">Preview Shop</a>
      @else
        <span class="badge admin-badge-warn">Setup Required</span>
      @endif
    </div>
  </div>

  @if(auth()->user()->isAdmin() && $allShops->isNotEmpty())
    <div class="card rounded-3 mb-4">
      <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <span class="small fw-semibold text-muted">Editing Shop Profile:</span>
        <form method="GET" action="{{ route('shop.profile.edit') }}" class="d-flex align-items-center gap-2 m-0">
          <select name="shop" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Select shop to edit">
            @foreach($allShops as $entry)
              <option value="{{ $entry->slug }}" {{ $shop && $shop->id === $entry->id ? 'selected' : '' }}>
                {{ $entry->name }} ({{ $entry->city }})
              </option>
            @endforeach
          </select>
        </form>
      </div>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger mb-4">
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('shop.profile.update', auth()->user()->isAdmin() && $shop ? ['shop' => $shop->slug] : []) }}">
    @csrf
    @method('PATCH')

    <div class="row g-4">
      <div class="col-xl-7">
        <div class="card rounded-3 mb-4">
          <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-3">Shop Details</h2>
            <div class="row g-3">
              <div class="col-md-7">
                <label for="shop-name" class="form-label">Shop Name</label>
                <input type="text" id="shop-name" name="name" value="{{ old('name', $shop?->name) }}" class="form-control" placeholder="Furnish Phnom Penh Atelier" required>
              </div>
              <div class="col-md-5">
                <label for="shop-slug" class="form-label">URL Slug <span class="text-muted small">(optional)</span></label>
                <input type="text" id="shop-slug" name="slug" value="{{ old('slug', $shop?->slug) }}" class="form-control" placeholder="furnish-phnom-penh-atelier">
              </div>
              <div class="col-12">
                <label for="shop-description" class="form-label">Description</label>
                <textarea id="shop-description" name="description" rows="3" class="form-control" placeholder="Tell customers about your workshop craft and collections...">{{ old('description', $shop?->description) }}</textarea>
              </div>
              <div class="col-md-6">
                <label for="shop-email" class="form-label">Shop Contact Email</label>
                <input type="email" id="shop-email" name="email" value="{{ old('email', $shop?->email ?? auth()->user()->email) }}" class="form-control">
              </div>
              <div class="col-md-6">
                <label for="shop-phone" class="form-label">Shop Phone</label>
                <input type="text" id="shop-phone" name="phone" value="{{ old('phone', $shop?->phone) }}" class="form-control" placeholder="+855 23 880 1200">
              </div>
            </div>
          </div>
        </div>

        <div class="card rounded-3">
          <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-3">Fulfillment &amp; Pickup</h2>
            <div class="form-check form-switch mb-3">
              <input class="form-check-input"
                     type="checkbox"
                     role="switch"
                     id="shop-pickup-enabled"
                     name="pickup_enabled"
                     value="1"
                     {{ old('pickup_enabled', $shop ? $shop->pickup_enabled : true) ? 'checked' : '' }}>
              <label class="form-check-label fw-medium" for="shop-pickup-enabled">
                Allow local showroom pickup at checkout
              </label>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label for="shop-hours" class="form-label">Opening Hours</label>
                <input type="text" id="shop-hours" name="opening_hours" value="{{ old('opening_hours', $shop?->opening_hours) }}" class="form-control" placeholder="Mon-Sat, 9:00 AM - 7:00 PM">
              </div>
              <div class="col-md-6">
                <label for="shop-zones" class="form-label">Delivery Zones</label>
                <input type="text" id="shop-zones" name="delivery_zones" value="{{ old('delivery_zones', $shop?->delivery_zones) }}" class="form-control" placeholder="Phnom Penh Metro & Nationwide Cambodia">
              </div>
              <div class="col-md-3 col-sm-6">
                <label for="shop-std-fee" class="form-label">Standard Fee ($)</label>
                <input type="number" step="0.01" min="0" id="shop-std-fee" name="standard_shipping_fee" value="{{ old('standard_shipping_fee', $shop?->standard_shipping_fee ?? '10.00') }}" class="form-control">
              </div>
              <div class="col-md-3 col-sm-6">
                <label for="shop-free-threshold" class="form-label">Free Over ($)</label>
                <input type="number" step="0.01" min="0" id="shop-free-threshold" name="free_shipping_threshold" value="{{ old('free_shipping_threshold', $shop?->free_shipping_threshold ?? '150.00') }}" class="form-control">
              </div>
              <div class="col-md-3 col-sm-6">
                <label for="shop-express-fee" class="form-label">Express Fee ($)</label>
                <input type="number" step="0.01" min="0" id="shop-express-fee" name="express_shipping_fee" value="{{ old('express_shipping_fee', $shop?->express_shipping_fee ?? '25.00') }}" class="form-control">
              </div>
              <div class="col-md-3 col-sm-6">
                <label for="shop-surcharge" class="form-label">Inter-Province Surcharge ($)</label>
                <input type="number" step="0.01" min="0" id="shop-surcharge" name="interprovince_surcharge" value="{{ old('interprovince_surcharge', $shop?->interprovince_surcharge ?? '0.00') }}" class="form-control">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-5">
        <div class="card rounded-3">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h5 fw-semibold mb-0">Showroom Address &amp; Map Pin</h2>
              <button type="button" id="shop-gps-fill-btn" class="btn btn-outline-secondary btn-sm rounded-2">
                Use My Coordinates
              </button>
            </div>

            <div class="mb-3">
              <label for="shop-address" class="form-label">Street Address</label>
              <input type="text" id="shop-address" name="address_line" value="{{ old('address_line', $shop?->address_line) }}" class="form-control" placeholder="No. 142 Street 51 (Pasteur), Boeung Keng Kang 1" required>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label for="shop-city" class="form-label">City</label>
                <input type="text" id="shop-city" name="city" value="{{ old('city', $shop?->city) }}" class="form-control" placeholder="Phnom Penh" required>
              </div>
              <div class="col-sm-6">
                <label for="shop-state" class="form-label">State / Region</label>
                <input type="text" id="shop-state" name="state" value="{{ old('state', $shop?->state) }}" class="form-control" placeholder="Phnom Penh">
              </div>
              <div class="col-sm-6">
                <label for="shop-postal" class="form-label">Postal / ZIP</label>
                <input type="text" id="shop-postal" name="postal_code" value="{{ old('postal_code', $shop?->postal_code) }}" class="form-control" placeholder="120102">
              </div>
              <div class="col-sm-6">
                <label for="shop-country" class="form-label">Country</label>
                <input type="text" id="shop-country" name="country" value="{{ old('country', $shop?->country ?? 'Cambodia') }}" class="form-control" required>
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-sm-6">
                <label for="shop-lat" class="form-label">Latitude <span class="text-muted small">(optional)</span></label>
                <input type="number" id="shop-lat" name="latitude" step="0.0000001" min="-90" max="90" value="{{ old('latitude', $shop?->latitude) }}" class="form-control" placeholder="19.0022">
              </div>
              <div class="col-sm-6">
                <label for="shop-lng" class="form-label">Longitude <span class="text-muted small">(optional)</span></label>
                <input type="number" id="shop-lng" name="longitude" step="0.0000001" min="-180" max="180" value="{{ old('longitude', $shop?->longitude) }}" class="form-control" placeholder="72.8286">
              </div>
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-primary rounded-2">Save Shop Location</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>
@endsection
