@extends('layouts.app')

@section('title', 'Showrooms & Partner Shops - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-7 py-5 text-center border-bottom">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-7">
          <span class="text-uppercase text-muted small fw-semibold d-block mb-2" style="letter-spacing: 0.1em;">Verified Partner Locations</span>
          <h1 class="display-5 mb-3">Showrooms &amp; Pickup Studios</h1>
          <p class="text-muted lead mb-0">Browse independent Furnish partner ateliers by city, check showroom pickup hours, or sort by distance from your location.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-7 py-5">
    <div class="container">
      <div class="card rounded-3 mb-4">
        <div class="card-body p-3 p-lg-4">
          <form method="GET" action="{{ route('shops.index') }}" id="showrooms-filter-form" class="row g-2 align-items-center">
            @if($hasUserCoords)
              <input type="hidden" name="lat" id="filter-lat" value="{{ $userLat }}">
              <input type="hidden" name="lng" id="filter-lng" value="{{ $userLng }}">
            @else
              <input type="hidden" name="lat" id="filter-lat" value="">
              <input type="hidden" name="lng" id="filter-lng" value="">
            @endif
            <div class="col-lg-4">
              <label for="showrooms-search" class="visually-hidden">Search showrooms</label>
              <input type="text"
                     id="showrooms-search"
                     name="search"
                     value="{{ $search }}"
                     class="form-control"
                     placeholder="Search studio name, city, or street...">
            </div>
            <div class="col-sm-6 col-lg-3">
              <label for="showrooms-city" class="visually-hidden">Filter by city</label>
              <select name="city" id="showrooms-city" class="form-select">
                <option value="">All Cities</option>
                @foreach($cities as $cityOption)
                  <option value="{{ $cityOption }}" {{ $city === $cityOption ? 'selected' : '' }}>{{ $cityOption }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-sm-6 col-lg-2">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="pickup_only" value="1" id="showrooms-pickup" {{ $pickupOnly ? 'checked' : '' }}>
                <label class="form-check-label" for="showrooms-pickup">Pickup Ready</label>
              </div>
            </div>
            <div class="col-lg-3 d-flex flex-wrap gap-2 justify-content-lg-end">
              <button type="button" id="locate-nearest-btn" class="btn btn-outline-secondary rounded-2">
                Near Me
              </button>
              <button type="submit" class="btn btn-primary rounded-2">Apply</button>
              @if($search !== '' || $city !== '' || $pickupOnly || $hasUserCoords)
                <a href="{{ route('shops.index') }}" class="btn btn-outline-secondary rounded-2">Reset</a>
              @endif
            </div>
          </form>
          @if($hasUserCoords)
            <div class="small text-muted mt-2">
              Sorted by distance from your coordinates ({{ number_format($userLat, 3) }}, {{ number_format($userLng, 3) }}).
            </div>
          @endif
        </div>
      </div>

      @if($shops->isEmpty())
        <div class="card rounded-3">
          <div class="card-body p-5 text-center">
            <h2 class="h4 mb-2">No verified showrooms match your filters</h2>
            <p class="text-muted mb-4">Clear your city filter or search query to inspect all partner locations.</p>
            <a href="{{ route('shops.index') }}" class="btn btn-primary rounded-2">Show All Showrooms</a>
          </div>
        </div>
      @else
        <div class="row g-4 align-items-start">
          <div class="col-lg-5 order-lg-2">
            <div class="card rounded-3 sticky-lg-top" style="top: 1.25rem;">
              <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <h2 class="h5 fw-semibold mb-0">Location Map</h2>
                    <small class="text-muted">{{ count($mapShops) }} pinned {{ \Illuminate\Support\Str::plural('showroom', count($mapShops)) }}</small>
                  </div>
                  @if($hasUserCoords)
                    <span class="badge bg-body-secondary text-body border">Distance Active</span>
                  @endif
                </div>

                <div id="showrooms-map-canvas"
                     class="showrooms-map-board mb-3"
                     data-shops='@json($mapShops)'
                     aria-label="Interactive partner showroom pin board">
                  <div class="showrooms-map-grid" aria-hidden="true"></div>
                  <div class="showrooms-map-pins" id="showrooms-map-pins"></div>
                </div>

                <div id="showrooms-spotlight" class="border rounded-3 p-3 bg-body-tertiary">
                  <p class="text-muted small mb-0">Select a pin on the map or click Focus Pin on any shop card to inspect its address and hours.</p>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-7 order-lg-1">
            <div class="d-flex flex-column gap-3">
              @foreach($shops as $shop)
                <article class="card rounded-3 showroom-card" data-shop-id="{{ $shop->id }}">
                  <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                      <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                          <h2 class="h5 fw-semibold mb-0">
                            <a href="{{ route('shops.show', $shop) }}" class="text-body-emphasis text-decoration-none">{{ $shop->name }}</a>
                          </h2>
                          <span class="badge bg-body-secondary text-body border">{{ $shop->city }}</span>
                        </div>
                        <p class="text-muted small mb-0">{{ $shop->formattedAddress() }}</p>
                      </div>
                      <div class="d-flex flex-wrap gap-2">
                        @if($shop->getAttribute('distance_km') !== null)
                          <span class="badge admin-badge-warn">{{ $shop->getAttribute('distance_km') }} km away</span>
                        @endif
                        <span class="badge {{ $shop->pickup_enabled ? 'bg-success' : 'bg-secondary' }}">
                          {{ $shop->pickup_enabled ? 'Pickup Ready' : 'Delivery Only' }}
                        </span>
                      </div>
                    </div>

                    @if($shop->description)
                      <p class="text-muted small mb-3">{{ $shop->description }}</p>
                    @endif

                    <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
                      @if($shop->opening_hours)
                        <span><strong class="text-body-emphasis">Hours:</strong> {{ $shop->opening_hours }}</span>
                      @endif
                      @if($shop->delivery_zones)
                        <span><strong class="text-body-emphasis">Delivery:</strong> {{ $shop->delivery_zones }}</span>
                      @endif
                      <span><strong class="text-body-emphasis">{{ $shop->products_count }}</strong> {{ \Illuminate\Support\Str::plural('piece', $shop->products_count) }}</span>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                      <a href="{{ route('shops.show', $shop) }}" class="btn btn-primary btn-sm rounded-2">Browse Shop Catalog</a>
                      <a href="{{ $shop->directionsUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-2">Directions</a>
                      @if($shop->hasCoordinates())
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-2 js-focus-pin" data-shop-id="{{ $shop->id }}">Focus Pin</button>
                      @endif
                    </div>
                  </div>
                </article>
              @endforeach
            </div>
          </div>
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
