@extends('layouts.admin')

@section('title', 'About Us Content - Admin Console - Furnish')
@section('workspace_section', 'About Us Page')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Brand &amp; Storefront</span>
      <h1 class="h3 fw-semibold mb-1">About Us Page Content</h1>
      <p class="text-muted mb-0">Edit the story headline and mission statement displayed on the public About Us page.</p>
    </div>
    <a href="{{ route('about') }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-2">
      Preview About Page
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

  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card rounded-3">
        <div class="card-body p-4">
          <form method="POST" action="{{ route('admin.settings.about.update') }}">
            @csrf
            @method('PATCH')

            <div class="mb-3">
              <label for="about-hero-title" class="form-label">Hero Title</label>
              <input type="text"
                     id="about-hero-title"
                     name="about_hero_title"
                     value="{{ old('about_hero_title', $settings['about_hero_title']) }}"
                     class="form-control"
                     maxlength="120"
                     required>
            </div>

            <div class="mb-4">
              <label for="about-hero-subtitle" class="form-label">Hero Subtitle</label>
              <textarea id="about-hero-subtitle"
                        name="about_hero_subtitle"
                        rows="2"
                        class="form-control"
                        maxlength="400"
                        required>{{ old('about_hero_subtitle', $settings['about_hero_subtitle']) }}</textarea>
            </div>

            <hr class="my-4">

            <div class="mb-3">
              <label for="about-mission-heading" class="form-label">Mission Heading</label>
              <input type="text"
                     id="about-mission-heading"
                     name="about_mission_heading"
                     value="{{ old('about_mission_heading', $settings['about_mission_heading']) }}"
                     class="form-control"
                     maxlength="120"
                     required>
            </div>

            <div class="mb-3">
              <label for="about-mission-body-1" class="form-label">Mission Paragraph 1</label>
              <textarea id="about-mission-body-1"
                        name="about_mission_body_1"
                        rows="3"
                        class="form-control"
                        maxlength="1000"
                        required>{{ old('about_mission_body_1', $settings['about_mission_body_1']) }}</textarea>
            </div>

            <div class="mb-4">
              <label for="about-mission-body-2" class="form-label">Mission Paragraph 2</label>
              <textarea id="about-mission-body-2"
                        name="about_mission_body_2"
                        rows="3"
                        class="form-control"
                        maxlength="1000"
                        required>{{ old('about_mission_body_2', $settings['about_mission_body_2']) }}</textarea>
            </div>

            <div class="d-flex justify-content-end">
              <button type="submit" class="btn btn-primary rounded-2">Save About Us</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card rounded-3">
        <div class="card-body p-4">
          <h2 class="h5 fw-semibold mb-2">Live Storefront Sync</h2>
          <p class="text-muted small mb-3">
            Partner showroom counts, cities covered, and curated collections on the About Us page automatically stay synchronized with your live database.
          </p>
          <a href="{{ route('admin.shops.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Manage Partner Shops</a>
        </div>
      </div>
    </div>
  </div>
@endsection
