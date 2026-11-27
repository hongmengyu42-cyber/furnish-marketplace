@extends('layouts.app')

@section('title', 'Home - Furnish')
@section('body_class', '')

@section('content')
<main>
  <div class="py-lg-8 pt-6">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-xxl-8 col-12">
          <div class="swiper-container swiper swiper-pagination-light" id="swiper-6"
               data-pagination-type="" data-speed="800" data-space-between="100" data-pagination="true"
               data-navigation="true" data-autoplay="true" data-effect="slide" data-autoplay-delay="3000"
               data-breakpoints='{"480": {"slidesPerView": 2}, "768": {"slidesPerView": 1}, "1024": {"slidesPerView": 1}}'>
            <div class="swiper-wrapper">
              <div class="swiper-slide px-md-8">
                <div class="position-relative text-center">
                  <img src="{{ asset('assets/images/slider-img-2.png') }}" alt="Ergonomic home office sofa" class="img-fluid my-5 my-lg-0">
                  <div class="text-center position-absolute top-0 start-0 px-lg-11">
                    <h1 class="fs-1 fst-italic text-secondary">20% Off Seasonal</h1>
                    <h2 class="display-4 lh-1">Comfy Sofa Home-Office</h2>
                  </div>
                  <div class="position-absolute top-md-65 top-75 start-50 translate-middle-x mt-lg-9">
                    <p class="d-none d-lg-block">Comfortable and supportive sofa crafted for home workspaces.</p>
                    <div class="fw-bold mb-4 d-none d-lg-block">From $50</div>
                    <a href="{{ route('products.index', ['category' => 'office']) }}" class="btn btn-primary">Shop Office</a>
                  </div>
                </div>
              </div>

              <div class="swiper-slide px-md-8">
                <div class="position-relative text-center">
                  <img src="{{ asset('assets/images/slider-img-1.png') }}" alt="Minimalist solid oak accent furniture" class="img-fluid my-5 my-lg-0">
                  <div class="text-center position-absolute top-0 start-0 px-lg-11">
                    <h2 class="fs-1 fst-italic text-secondary">Studio Verified</h2>
                    <h2 class="display-4 lh-1">Curated Local Craft</h2>
                  </div>
                  <div class="position-absolute top-md-65 top-75 start-50 translate-middle-x mt-lg-9">
                    <p class="d-none d-lg-block">Shop across verified partner ateliers with local showroom pickup.</p>
                    <div class="fw-bold mb-4 d-none d-lg-block">Multi-City Showrooms</div>
                    <a href="{{ route('shops.index') }}" class="btn btn-primary">Explore Showrooms</a>
                  </div>
                </div>
              </div>

              <div class="swiper-slide px-md-8">
                <div class="position-relative text-center">
                  <img src="{{ asset('assets/images/slider-img-3.png') }}" alt="Upholstered living room comfort lounge" class="img-fluid my-5 my-lg-0">
                  <div class="text-center position-absolute top-0 start-0 px-lg-11">
                    <h2 class="fs-1 fst-italic text-secondary">25% Off Living</h2>
                    <h2 class="display-4 lh-1">Royal Comfort Lounge</h2>
                  </div>
                  <div class="position-absolute top-md-65 top-75 start-50 translate-middle-x mt-lg-9">
                    <p class="d-none d-lg-block">Timeless proportions tailored in hardwood oak and bouclé.</p>
                    <div class="fw-bold mb-4 d-none d-lg-block">From $89</div>
                    <a href="{{ route('products.index', ['category' => 'living-room']) }}" class="btn btn-primary">Shop Living Room</a>
                  </div>
                </div>
              </div>
            </div>

            <div class="swiper-navigation mb-4">
              <div class="swiper-button-prev"></div>
              <div class="swiper-button-next"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <section class="py-lg-10 mx-3 mx-lg-0 bg-body">
    <div class="container">
      <div class="row mb-md-8 mb-4">
        <div class="col-lg-12 mb-8">
          <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-md-between gap-4">
            <div class="col-sm-6">
              <h2 class="display-4">Our Favourite Collection</h2>
              <p class="mb-0 lead">We are inspired by modern living, where personal comfort and focused workspaces blend effortlessly.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              @foreach($categories as $category)
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="btn btn-outline-dark btn-sm">
                  {{ $category->name }} ({{ $category->products_count }})
                </a>
              @endforeach
            </div>
          </div>
        </div>

        <div class="col-lg-12">
          <div class="swiper-container swiper" id="swiper-3" data-pagination-type="bullets" data-speed="400"
               data-space-between="30" data-pagination="true" data-navigation="false" data-autoplay="false" data-effect="slides"
               data-autoplay-delay="3000"
               data-breakpoints='{"480": {"slidesPerView": 2}, "768": {"slidesPerView": 3}, "1024": {"slidesPerView": 3}}'>
            <div class="swiper-wrapper pb-10">
              @foreach($featuredProducts as $featured)
                <div class="swiper-slide">
                  <div>
                    <a href="{{ route('products.show', $featured) }}">
                      <img src="{{ $featured->image_url ?: asset('assets/images/product-img-1.jpg') }}" alt="{{ $featured->name }}" class="img-fluid" loading="lazy" decoding="async">
                    </a>
                    <div class="text-center">
                      <h3 class="mt-3 h5">
                        <a href="{{ route('products.show', $featured) }}">{{ $featured->name }}</a>
                      </h3>
                      @if($featured->shop)
                        <div class="small text-muted mb-1">{{ $featured->shop->name }} &middot; {{ $featured->shop->city }}</div>
                      @endif
                      <div>
                        @if($featured->compare_at_price && $featured->compare_at_price > $featured->price)
                          <span class="fw-semibold text-decoration-line-through text-muted me-1">${{ number_format($featured->compare_at_price, 2) }}</span>
                        @endif
                        <span class="fw-semibold">${{ number_format($featured->price, 2) }}</span>
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
            <div class="swiper-pagination mb-3"></div>
            <div class="swiper-navigation position-absolute start-50 translate-middle-x bottom-0 mb-4 d-none d-lg-block">
              <div class="swiper-button-prev" id="slide1"></div>
              <div class="swiper-button-next" id="slide2"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section style="background: linear-gradient(rgba(28, 26, 23, 0.42), rgba(28, 26, 23, 0.42)), url('{{ asset('assets/images/couch-with-cushions-glass-table.jpg') }}') no-repeat center / cover;" class="py-lg-11 py-6">
    <div class="container">
      <div class="row justify-content-center align-items-center">
        <div class="col-lg-8">
          <div class="card border-0 shadow-lg rounded-3">
            <div class="card-body p-5 p-lg-6">
              <div class="text-center">
                <p class="fst-italic lead mb-4">
                  "{{ $spotlightTestimonial['quote'] }}"
                </p>
                <div class="lh-sm">
                  <h4 class="fs-5 mb-1">{{ $spotlightTestimonial['author'] }}</h4>
                  <small class="text-muted">{{ $spotlightTestimonial['context'] }}</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-10 py-5">
    <div class="container">
      <div class="row justify-content-center mx-lg-10">
        <div class="col-lg-8 text-center">
          <h2 class="mb-4">Subscribe to our Newsletter</h2>
          <p class="text-muted mb-5">Receive seasonal collection previews, atelier openings, and curated home styling notes.</p>

          <form method="POST" action="{{ route('newsletter.store') }}" class="d-flex justify-content-center gap-2 flex-column flex-sm-row">
            @csrf
            <label for="home-newsletter-email" class="visually-hidden">Email address</label>
            <input type="email"
                   id="home-newsletter-email"
                   name="email"
                   value="{{ old('email') }}"
                   autocomplete="email"
                   class="form-control w-lg-50 w-100 {{ $errors->newsletter->has('email') ? 'is-invalid' : '' }}"
                   placeholder="Enter your email"
                   required>
            <button type="submit" class="btn btn-primary">Subscribe</button>
          </form>
          @if($errors->newsletter->has('email'))
            <div class="text-danger small mt-2">{{ $errors->newsletter->first('email') }}</div>
          @endif
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
