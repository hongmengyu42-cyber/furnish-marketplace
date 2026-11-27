@extends('layouts.app')

@section('title', $shop->name . ' (' . $shop->city . ') - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-7 py-5 border-bottom">
    <div class="container">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-body-secondary text-body border">Verified Partner Studio</span>
            <span class="badge {{ $shop->pickup_enabled ? 'bg-success' : 'bg-secondary' }}">
              {{ $shop->pickup_enabled ? 'Showroom Pickup Available' : 'Direct Delivery Only' }}
            </span>
          </div>
          <h1 class="display-6 mb-2">{{ $shop->name }}</h1>
          <p class="text-muted lead mb-3">{{ $shop->description ?: 'Authorized Furnish furniture partner atelier.' }}</p>
          <div class="d-flex flex-wrap gap-3 small text-muted">
            <span><strong class="text-body-emphasis">Address:</strong> {{ $shop->formattedAddress() }}</span>
            @if($shop->opening_hours)
              <span><strong class="text-body-emphasis">Hours:</strong> {{ $shop->opening_hours }}</span>
            @endif
            @if($shop->phone)
              <span><strong class="text-body-emphasis">Phone:</strong> {{ $shop->phone }}</span>
            @endif
          </div>
        </div>
        <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
          <a href="{{ $shop->directionsUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-2">Open Directions</a>
          <a href="{{ route('shops.index') }}" class="btn btn-outline-secondary rounded-2">All Showrooms</a>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-7 py-5">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h4 mb-0">Catalog from {{ $shop->name }} ({{ $products->total() }})</h2>
        <a href="{{ route('products.index', ['city' => $shop->city]) }}" class="small text-decoration-none">Filter all {{ $shop->city }} items &rarr;</a>
      </div>

      @if($products->isEmpty())
        <div class="card rounded-3">
          <div class="card-body p-5 text-center">
            <p class="fw-semibold mb-1">No products listed in this showroom yet</p>
            <p class="text-muted small mb-3">Explore items from other verified locations across Furnish.</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm rounded-2">Browse Full Catalog</a>
          </div>
        </div>
      @else
        <div class="row g-4">
          @foreach($products as $product)
            <div class="col-sm-6 col-lg-3">
              <div class="card product-card h-100">
                <a href="{{ route('products.show', $product) }}">
                  <img src="{{ $product->image_url ?: asset('assets/images/product-img-1.jpg') }}" class="card-img-top" alt="{{ $product->name }}">
                </a>
                <div class="card-body d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted text-uppercase text-xs">{{ $product->category?->name ?? 'Furniture' }}</span>
                    @php($totalStock = $product->availableStock())
                    @if(!$product->isInStock())
                      <span class="badge bg-danger">Out of Stock</span>
                    @elseif($totalStock <= 5)
                      <span class="badge bg-warning text-dark">Only {{ $totalStock }} left</span>
                    @endif
                  </div>
                  <h3 class="h5 mb-1"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
                  <p class="text-muted small mb-2 flex-grow-1">{{ \Illuminate\Support\Str::limit($product->description, 60) }}</p>
                  <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="fw-semibold">${{ number_format($product->price, 2) }}</span>
                    @if($product->compare_at_price && $product->compare_at_price > $product->price)
                      <span class="text-muted text-decoration-line-through small">${{ number_format($product->compare_at_price, 2) }}</span>
                    @endif
                  </div>
                  <div class="d-flex gap-2 align-items-center">
                    @if($product->hasActiveVariants())
                      <a href="{{ route('products.show', $product) }}" class="btn {{ $product->isInStock() ? 'btn-dark' : 'btn-outline-secondary' }} btn-sm">
                        {{ $product->isInStock() ? 'Select Options' : 'Sold Out' }}
                      </a>
                    @else
                      <form action="{{ route('cart.add', $product) }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-dark btn-sm" {{ !$product->isInStock() ? 'disabled' : '' }}>
                          {{ $product->isInStock() ? 'Add to Cart' : 'Sold Out' }}
                        </button>
                      </form>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="mt-4 d-flex justify-content-center">
          {{ $products->links() }}
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
