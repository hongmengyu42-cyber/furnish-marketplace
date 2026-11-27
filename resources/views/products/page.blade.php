@extends('layouts.app')

@section('title', 'Products - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <h1 class="display-5 mb-3">Product Catalog</h1>
          <p class="text-muted lead">Explore our curated collection of modern furniture and home decor.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row">
        <aside class="col-lg-3 mb-4">
          <form method="GET" action="{{ route('products.index') }}">
            @if(request('sort'))
              <input type="hidden" name="sort" value="{{ request('sort') }}">
            @endif
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h3 class="fw-semibold mb-0 h5">Filters</h3>
              @if(request()->hasAny(['search', 'category', 'city', 'pickup_only', 'price', 'color', 'in_stock', 'sort']))
                <a href="{{ route('products.index') }}" class="small text-decoration-none">Reset all</a>
              @endif
            </div>

            <div class="mb-4 bg-body-tertiary border p-4">
              <h6 class="fw-semibold mb-3 text-xs text-uppercase">Search</h6>
              <input type="text"
                     name="search"
                     value="{{ request('search') }}"
                     class="form-control form-control-sm"
                     placeholder="Name, SKU, material...">
            </div>

            <div class="mb-4 bg-body-tertiary border p-4">
              <h6 class="fw-semibold mb-3 text-xs text-uppercase">Category</h6>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="category" id="cat_all" value="" {{ !request('category') ? 'checked' : '' }}>
                <label class="form-check-label" for="cat_all">All Categories</label>
              </div>
              @foreach($categories as $category)
                <div class="form-check">
                  <input class="form-check-input"
                         type="radio"
                         name="category"
                         id="cat_{{ $category->slug }}"
                         value="{{ $category->slug }}"
                         {{ request('category') === $category->slug ? 'checked' : '' }}>
                  <label class="form-check-label d-flex justify-content-between" for="cat_{{ $category->slug }}">
                    <span>{{ $category->name }}</span>
                    <span class="text-muted small">({{ $category->products_count }})</span>
                  </label>
                </div>
              @endforeach
            </div>

            <div class="mb-4 bg-body-tertiary border p-4">
              <h6 class="fw-semibold mb-3 text-xs text-uppercase">Price</h6>
              @php($selectedPrices = (array) request('price', []))
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="price[]" value="under_100" id="price1" {{ in_array('under_100', $selectedPrices, true) ? 'checked' : '' }}>
                <label class="form-check-label" for="price1">Under $100</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="price[]" value="100_300" id="price2" {{ in_array('100_300', $selectedPrices, true) ? 'checked' : '' }}>
                <label class="form-check-label" for="price2">$100 - $300</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="price[]" value="above_300" id="price3" {{ in_array('above_300', $selectedPrices, true) ? 'checked' : '' }}>
                <label class="form-check-label" for="price3">Above $300</label>
              </div>
            </div>

            <div class="mb-4 bg-body-tertiary border p-4">
              <h6 class="fw-semibold mb-3 text-xs text-uppercase">Colour</h6>
              @php($selectedColors = (array) request('color', []))
              @foreach($colorsList as $colorOption)
                <div class="form-check">
                  <input class="form-check-input"
                         type="checkbox"
                         name="color[]"
                         value="{{ $colorOption }}"
                         id="col_{{ $loop->index }}"
                         {{ in_array($colorOption, $selectedColors, true) ? 'checked' : '' }}>
                  <label class="form-check-label" for="col_{{ $loop->index }}">{{ $colorOption }}</label>
                </div>
              @endforeach
            </div>

            <div class="mb-4 bg-body-tertiary border p-4">
              <h6 class="fw-semibold mb-3 text-xs text-uppercase">Availability</h6>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="in_stock" {{ request()->boolean('in_stock') ? 'checked' : '' }}>
                <label class="form-check-label" for="in_stock">In Stock Only</label>
              </div>
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="pickup_only" value="1" id="pickup_only" {{ request()->boolean('pickup_only') ? 'checked' : '' }}>
                <label class="form-check-label" for="pickup_only">Showroom Pickup Ready</label>
              </div>
            </div>

            @if(isset($cities) && $cities->isNotEmpty())
              <div class="mb-4 bg-body-tertiary border p-4">
                <h6 class="fw-semibold mb-3 text-xs text-uppercase">Shop Location</h6>
                <label for="filter-city" class="visually-hidden">Filter by city</label>
                <select name="city" id="filter-city" class="form-select form-select-sm mb-2">
                  <option value="">All Cities</option>
                  @foreach($cities as $cityOption)
                    <option value="{{ $cityOption }}" {{ request('city') === $cityOption ? 'selected' : '' }}>
                      {{ $cityOption }}
                    </option>
                  @endforeach
                </select>
                <a href="{{ route('shops.index') }}" class="small text-decoration-none">View Showrooms Map &rarr;</a>
              </div>
            @endif

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary">Apply Filters</button>
            </div>
          </form>
        </aside>

        <div class="col-lg-9">
          <div class="row g-4 mb-4">
            <div class="col-12">
              <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                  <h2 class="h4 mb-1">Products</h2>
                  <p class="text-muted mb-0">{{ $products->total() }} items found.</p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <form method="GET" action="{{ route('products.index') }}" class="d-flex align-items-center gap-2 m-0">
                    @foreach(request()->except(['sort', 'page']) as $key => $val)
                      @if(is_array($val))
                        @foreach($val as $item)
                          <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                      @else
                        <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                      @endif
                    @endforeach
                    <label for="sort-select" class="small text-muted text-nowrap mb-0">Sort by:</label>
                    <select name="sort" id="sort-select" class="form-select form-select-sm" onchange="this.form.submit()">
                      <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Newest</option>
                      <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                      <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                      <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Name: A to Z</option>
                    </select>
                  </form>
                  @can('create', \App\Models\Product::class)
                    <a href="{{ route('shop.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Manage in Studio</a>
                  @endcan
                </div>
              </div>
            </div>
          </div>

          <div class="row g-4">
            @forelse($products as $product)
              <div class="col-sm-6 col-md-4">
                <div class="card product-card h-100">
                  <a href="{{ route('products.show', $product) }}">
                    <img src="{{ $product->image_url ?: asset('assets/images/product-img-1.jpg') }}" class="card-img-top" alt="{{ $product->name }}" loading="lazy" decoding="async">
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
                    <div class="mb-3 flex-grow-1">
                      <h3 class="h5 mb-1"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
                      @if($product->shop)
                        <div class="small text-muted mb-1">
                          <a href="{{ route('shops.show', $product->shop) }}" class="text-reset text-decoration-none">
                            {{ $product->shop->name }} &middot; {{ $product->shop->city }}
                          </a>
                        </div>
                      @endif
                      @if(($product->reviews_count ?? 0) > 0)
                        <div class="small text-warning mb-1">
                          <i class="bi bi-star-fill"></i>
                          <span class="text-body-emphasis fw-semibold">{{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                          <span class="text-muted">({{ $product->reviews_count }})</span>
                        </div>
                      @endif
                      <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($product->description, 60) }}</p>
                      <div class="d-flex align-items-center gap-2">
                        <span class="fw-semibold">${{ number_format($product->price, 2) }}</span>
                        @if($product->compare_at_price && $product->compare_at_price > $product->price)
                          <span class="text-muted text-decoration-line-through small">${{ number_format($product->compare_at_price, 2) }}</span>
                        @endif
                      </div>
                      @if($product->hasActiveVariants())
                        <span class="badge bg-body-secondary text-body border mt-1">{{ $product->activeVariants->count() }} {{ \Illuminate\Support\Str::plural('option', $product->activeVariants->count()) }}</span>
                      @elseif($product->color)
                        <span class="text-muted small d-block mt-1">Color: {{ $product->color }}</span>
                      @endif
                    </div>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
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
                      @auth
                        @php($inWishlist = in_array($product->id, $wishlistProductIds ?? [], true))
                        <form action="{{ route('wishlist.toggle', $product) }}" method="POST" class="m-0">
                          @csrf
                          <button type="submit"
                                  class="btn {{ $inWishlist ? 'btn-danger' : 'btn-outline-secondary' }} btn-sm"
                                  title="{{ $inWishlist ? 'Remove from Wishlist' : 'Save to Wishlist' }}"
                                  aria-label="Toggle wishlist for {{ $product->name }}">
                            <i class="bi {{ $inWishlist ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                          </button>
                        </form>
                      @endauth
                    </div>
                  </div>
                </div>
              </div>
            @empty
              <div class="col-12">
                <div class="alert alert-secondary">
                  No products match your criteria.
                </div>
              </div>
            @endforelse
          </div>

          <div class="mt-4 d-flex justify-content-center">
            {{ $products->links() }}
          </div>

        </div>
      </div>
    </div>
  </section>
</main>
@endsection
