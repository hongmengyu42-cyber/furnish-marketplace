@extends('layouts.app')

@section('title', 'My Wishlist - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <h1 class="display-5 mb-2">My Wishlist</h1>
      <p class="text-muted lead">Your saved furniture pieces ready for your home.</p>
    </div>
  </section>

  <section class="pb-lg-8 pb-5">
    <div class="container">
      @if($products->isEmpty())
        <div class="card border-0 shadow-sm rounded-0">
          <div class="card-body p-5 text-center">
            <i class="bi bi-heart display-4 text-muted mb-3 d-block"></i>
            <h2 class="h5 mb-2">Your wishlist is empty</h2>
            <p class="text-muted mb-4">Save items you love while browsing our collection.</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary">Explore Catalog</a>
          </div>
        </div>
      @else
        <div class="row g-4">
          @foreach($products as $product)
            <div class="col-sm-6 col-md-4 col-lg-3">
              <div class="card product-card h-100">
                <a href="{{ route('products.show', $product) }}">
                  <img src="{{ $product->image_url ?: asset('assets/images/product-img-1.jpg') }}" class="card-img-top" alt="{{ $product->name }}">
                </a>
                <div class="card-body d-flex flex-column">
                  <span class="text-muted text-uppercase text-xs mb-1">{{ $product->category?->name ?? 'Furniture' }}</span>
                  <h2 class="h5 mb-1"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h2>
                  <p class="fw-semibold mb-3">${{ number_format($product->price, 2) }}</p>
                  <div class="mt-auto d-flex gap-2">
                    <form action="{{ route('cart.add', $product) }}" method="POST" class="m-0 flex-grow-1">
                      @csrf
                      <button type="submit" class="btn btn-dark btn-sm w-100" {{ !$product->isInStock() ? 'disabled' : '' }}>
                        {{ $product->isInStock() ? 'Add to Cart' : 'Sold Out' }}
                      </button>
                    </form>
                    <form action="{{ route('wishlist.toggle', $product) }}" method="POST" class="m-0">
                      @csrf
                      <button type="submit" class="btn btn-outline-danger btn-sm" title="Remove from wishlist">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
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
