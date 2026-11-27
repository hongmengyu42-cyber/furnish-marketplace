@extends('layouts.app')

@section('title', 'About Us - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center border-bottom">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-7">
          <span class="text-uppercase text-muted small fw-semibold d-block mb-2" style="letter-spacing: 0.1em;">Our Story</span>
          <h1 class="display-5 mb-3">{{ $aboutSettings['about_hero_title'] ?? 'About Furnish' }}</h1>
          <p class="text-muted lead mb-4">
            {{ $aboutSettings['about_hero_subtitle'] ?? 'Discover the ateliers behind Furnish — connecting independent furniture makers and showrooms directly with thoughtful spaces.' }}
          </p>
          <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('shops.index') }}" class="btn btn-primary rounded-2">Explore Partner Showrooms</a>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary rounded-2">Browse Catalog</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-6 py-4 bg-body-tertiary border-bottom">
    <div class="container">
      <div class="row g-3 text-center">
        <div class="col-6 col-md-3">
          <div class="fs-3 fw-bold">{{ $verifiedShopsCount }}</div>
          <div class="small text-muted text-uppercase">Verified Showrooms</div>
        </div>
        <div class="col-6 col-md-3">
          <div class="fs-3 fw-bold">{{ $cityCount }}</div>
          <div class="small text-muted text-uppercase">Partner Cities</div>
        </div>
        <div class="col-6 col-md-3">
          <div class="fs-3 fw-bold">{{ $productCount }}</div>
          <div class="small text-muted text-uppercase">Curated Pieces</div>
        </div>
        <div class="col-6 col-md-3">
          <div class="fs-3 fw-bold">{{ $collectionsCount }}</div>
          <div class="small text-muted text-uppercase">Collections</div>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-md-6">
          <img src="{{ asset('assets/images/about.jpg') }}" alt="Furnish handcrafted living room showroom" class="img-fluid rounded-3">
        </div>
        <div class="col-md-6">
          <div class="ps-lg-5">
            <h2 class="mb-3">{{ $aboutSettings['about_mission_heading'] ?? 'Built to Live With' }}</h2>
            <p class="text-muted">
              {{ $aboutSettings['about_mission_body_1'] ?? 'At Furnish, our mission is to bring enduring timber craft, honest upholstery, and calm proportions into everyday homes and studios.' }}
            </p>
            <p class="text-muted mb-0">
              {{ $aboutSettings['about_mission_body_2'] ?? 'Every partner workshop selects kiln-dried hardwoods, natural linen, and low-VOC finishes designed for decades of daily use.' }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-8 py-5 bg-body-tertiary">
    <div class="container text-center">
      <h2 class="mb-5">Our Craft Standards</h2>
      <div class="row g-4">
        <div class="col-md-4">
          <div class="card rounded-3 h-100 p-4">
            <div class="card-body">
              <div class="small text-uppercase text-muted fw-semibold mb-2" style="letter-spacing: 0.08em;">01 &middot; Materials</div>
              <h3 class="h5">Responsible Timber</h3>
              <p class="text-muted mb-0">Partner ateliers source sustainably harvested oak, walnut, and teak paired with durable woven textiles.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card rounded-3 h-100 p-4">
            <div class="card-body">
              <div class="small text-uppercase text-muted fw-semibold mb-2" style="letter-spacing: 0.08em;">02 &middot; Joinery</div>
              <h3 class="h5">Built for Longevity</h3>
              <p class="text-muted mb-0">Every frame is inspected for structural stability, reinforced joinery, and repairable upholstery finishes.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card rounded-3 h-100 p-4">
            <div class="card-body">
              <div class="small text-uppercase text-muted fw-semibold mb-2" style="letter-spacing: 0.08em;">03 &middot; Fulfillment</div>
              <h3 class="h5">Local Atelier Network</h3>
              <p class="text-muted mb-0">Verified city showrooms let customers inspect pieces in person, choose local pickup, or order direct delivery.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-8 py-5">
    <div class="container text-center">
      <h2 class="mb-5">Studio &amp; Curation Team</h2>
      <div class="row g-4">
        <div class="col-6 col-md-3">
          <div class="mx-md-4 mb-3">
            <img src="{{ asset('assets/images/avatar-1.jpg') }}" class="rounded-circle img-fluid" alt="Ananya Rao, Head of Craft and Sourcing">
          </div>
          <h3 class="h5 mb-1">Ananya Rao</h3>
          <p class="text-muted small mb-0">Head of Craft &amp; Sourcing</p>
        </div>
        <div class="col-6 col-md-3">
          <div class="mx-md-4 mb-3">
            <img src="{{ asset('assets/images/avatar-2.jpg') }}" class="rounded-circle img-fluid" alt="Arjun Menon, Lead Product Designer">
          </div>
          <h3 class="h5 mb-1">Arjun Menon</h3>
          <p class="text-muted small mb-0">Lead Product Designer</p>
        </div>
        <div class="col-6 col-md-3">
          <div class="mx-md-4 mb-3">
            <img src="{{ asset('assets/images/avatar-3.jpg') }}" class="rounded-circle img-fluid" alt="Meera Kapoor, Partner Showroom Lead">
          </div>
          <h3 class="h5 mb-1">Meera Kapoor</h3>
          <p class="text-muted small mb-0">Partner Showroom Lead</p>
        </div>
        <div class="col-6 col-md-3">
          <div class="mx-md-4 mb-3">
            <img src="{{ asset('assets/images/avatar-4.jpg') }}" class="rounded-circle img-fluid" alt="Kabir Malhotra, Operations Lead">
          </div>
          <h3 class="h5 mb-1">Kabir Malhotra</h3>
          <p class="text-muted small mb-0">Operations &amp; Logistics Lead</p>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
