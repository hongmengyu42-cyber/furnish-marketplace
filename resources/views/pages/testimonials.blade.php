@extends('layouts.app')

@section('title', 'Testimonials - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center border-bottom">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-7">
          <span class="text-uppercase text-muted small fw-semibold d-block mb-2" style="letter-spacing: 0.1em;">Verified Buyer Feedback</span>
          <h1 class="display-5 mb-3">What Our Customers Say</h1>
          <p class="text-muted mb-0 lead">Honest notes from homeowners, architects, and studio buyers living with Furnish pieces every day.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-8 py-5">
    <div class="container">
      @if($reviews->isNotEmpty())
        <div class="row g-4 mb-5">
          @foreach($reviews as $review)
            <div class="col-lg-4 col-md-6">
              <div class="card rounded-3 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                  <div>
                    <div class="small text-warning mb-2" aria-label="Rated {{ $review->rating }} out of 5">
                      @for($s = 1; $s <= 5; $s++)
                        <i class="bi {{ $s <= $review->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>
                      @endfor
                    </div>
                    @if($review->title)
                      <h2 class="h6 fw-semibold mb-2">{{ $review->title }}</h2>
                    @endif
                    <p class="fst-italic text-muted mb-0">"{{ $review->comment }}"</p>
                  </div>
                  <div class="pt-3 border-top">
                    <div class="fw-semibold">{{ $review->user?->name ?? 'Furnish Buyer' }}</div>
                    <small class="text-muted d-block">
                      {{ $review->is_verified_purchase ? 'Verified Purchase' : 'Customer Review' }}
                      @if($review->product)
                        &middot;
                        <a href="{{ route('products.show', $review->product) }}" class="text-reset">{{ $review->product->name }}</a>
                      @endif
                      @if($review->product?->shop)
                        &middot; {{ $review->product->shop->city }}
                      @endif
                    </small>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        @if($reviews->hasPages())
          <div class="mb-5 d-flex justify-content-center">
            {{ $reviews->links() }}
          </div>
        @endif
      @endif

      <div class="row g-4">
        @foreach($curatedTestimonials as $story)
          <div class="col-lg-4 col-md-6">
            <div class="card rounded-3 h-100">
              <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                <div>
                  <div class="small text-warning mb-2" aria-label="Rated {{ $story['rating'] }} out of 5">
                    @for($s = 1; $s <= $story['rating']; $s++)
                      <i class="bi bi-star-fill" aria-hidden="true"></i>
                    @endfor
                  </div>
                  <p class="fst-italic text-muted mb-0">"{{ $story['quote'] }}"</p>
                </div>
                <div class="pt-3 border-top">
                  <div class="fw-semibold">{{ $story['author'] }}</div>
                  <small class="text-muted">{{ $story['meta'] }}</small>
                </div>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="text-center mt-5 pt-3">
        <div class="d-flex flex-wrap justify-content-center gap-2">
          <a href="{{ route('products.index') }}" class="btn btn-primary rounded-2">Browse Collection</a>
          <a href="{{ route('shops.index') }}" class="btn btn-outline-secondary rounded-2">Explore Partner Showrooms</a>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
