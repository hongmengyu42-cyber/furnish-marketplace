@extends('layouts.app')

@section('title', $product->name . ' - Furnish')
@section('meta_description', \Illuminate\Support\Str::limit($product->description, 155))
@section('og_type', 'product')
@section('og_image', url($product->image_url ?: asset('assets/images/product-img-1.jpg')))
@section('body_class', 'font-sans text-gray-800')

@push('head')
@php
  $activeVariants = $product->activeVariants;
  $defaultVariant = $activeVariants->firstWhere('stock', '>', 0) ?? $activeVariants->first();
  $initialPrice = $defaultVariant ? $defaultVariant->effectivePrice($product) : (float) $product->price;
  $initialStock = $defaultVariant ? $defaultVariant->stock : $product->stock;
  $productSchema = [
    '@context' => 'https://schema.org/',
    '@type' => 'Product',
    'name' => $product->name,
    'description' => $product->description,
    'sku' => $defaultVariant?->sku ?: $product->sku,
    'image' => url($product->image_url ?: asset('assets/images/product-img-1.jpg')),
    'offers' => [
      '@type' => 'Offer',
      'priceCurrency' => 'USD',
      'price' => $initialPrice,
      'availability' => $product->isInStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    ],
  ];
@endphp
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
  $activeVariants = $product->activeVariants;
  $defaultVariant = $activeVariants->firstWhere('stock', '>', 0) ?? $activeVariants->first();
  $initialPrice = $defaultVariant ? $defaultVariant->effectivePrice($product) : (float) $product->price;
  $initialStock = $defaultVariant ? $defaultVariant->stock : $product->stock;
@endphp
<main>
	<section class="py-lg-8 py-5">
		<div class="container">
			<div class="row g-5 align-items-start">
				<div class="col-lg-6">
					@php($primaryImage = $product->image_url ?: asset('assets/images/product-img-1.jpg'))
					<img id="main-product-image" src="{{ $primaryImage }}" alt="{{ $product->name }}" class="img-fluid w-100 border mb-3" style="max-height: 500px; object-fit: cover;">
					@if($product->images->isNotEmpty())
						<div class="d-flex flex-wrap gap-2">
							<button type="button" class="btn p-0 border gallery-thumb" data-src="{{ $primaryImage }}">
								<img src="{{ $primaryImage }}" alt="{{ $product->name }}" style="width: 72px; height: 72px; object-fit: cover;">
							</button>
							@foreach($product->images as $galleryImage)
								<button type="button" class="btn p-0 border gallery-thumb" data-src="{{ $galleryImage->image_url }}">
									<img src="{{ $galleryImage->image_url }}" alt="{{ $product->name }}" style="width: 72px; height: 72px; object-fit: cover;">
								</button>
							@endforeach
						</div>
					@endif
				</div>
				<div class="col-lg-6">
					<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
						<span class="text-muted text-uppercase small">{{ $product->category?->name ?? 'Furniture' }}</span>
						@if($defaultVariant?->sku || $product->sku)
							<span class="text-muted small" id="variant-sku-display">&bull; SKU: {{ $defaultVariant?->sku ?: $product->sku }}</span>
						@else
							<span class="text-muted small d-none" id="variant-sku-display"></span>
						@endif
					</div>
					<h1 class="display-6 mb-2">{{ $product->name }}</h1>
					@if(($product->reviews_count ?? 0) > 0)
						<div class="d-flex align-items-center gap-2 mb-3">
							<span class="text-warning"><i class="bi bi-star-fill"></i></span>
							<span class="fw-semibold">{{ number_format((float) $product->reviews_avg_rating, 1) }} / 5</span>
							<span class="text-muted small">({{ $product->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $product->reviews_count) }})</span>
						</div>
					@endif
					<div class="d-flex align-items-center gap-3 mb-3">
						<span class="h4 mb-0" id="variant-price-display">${{ number_format($initialPrice, 2) }}</span>
						@if($product->compare_at_price && $product->compare_at_price > $initialPrice)
							<span class="text-muted text-decoration-line-through h5 mb-0">${{ number_format($product->compare_at_price, 2) }}</span>
						@endif
						<span id="variant-stock-badge" class="badge {{ $initialStock > 0 ? 'bg-success' : 'bg-danger' }}">
							{{ $initialStock > 0 ? "In Stock ({$initialStock} available)" : 'Out of Stock' }}
						</span>
					</div>
					<p class="text-muted mb-4">{{ $product->description }}</p>

					@if($product->shop)
						<div class="border rounded-3 p-3 mb-4 bg-body-tertiary">
							<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
								<div>
									<span class="small text-uppercase text-muted d-block">Fulfilled By</span>
									<a href="{{ route('shops.show', $product->shop) }}" class="fw-semibold text-body-emphasis text-decoration-none">
										{{ $product->shop->name }}
									</a>
									<span class="small text-muted d-block">
										{{ $product->shop->city }}, {{ $product->shop->country }}
										&middot;
										{{ $product->shop->pickup_enabled ? 'Showroom pickup available' : 'Delivery only' }}
									</span>
								</div>
								<a href="{{ route('shops.show', $product->shop) }}" class="btn btn-outline-secondary btn-sm rounded-2">Showroom</a>
							</div>
						</div>
					@endif

					@if($activeVariants->isNotEmpty())
						<div class="mb-4">
							<label class="form-label fw-semibold small text-uppercase d-block mb-2">Select Option</label>
							<div class="d-flex flex-wrap gap-2" id="variant-selector">
								@foreach($activeVariants as $variant)
									@php($vPrice = $variant->effectivePrice($product))
									<input type="radio"
									       class="btn-check variant-radio"
									       name="variant_choice"
									       id="variant-opt-{{ $variant->id }}"
									       value="{{ $variant->id }}"
									       data-price="{{ number_format($vPrice, 2, '.', '') }}"
									       data-stock="{{ $variant->stock }}"
									       data-sku="{{ $variant->sku ?: ($product->sku ?? '') }}"
									       {{ $defaultVariant && $defaultVariant->id === $variant->id ? 'checked' : '' }}>
									<label class="btn btn-outline-dark btn-sm" for="variant-opt-{{ $variant->id }}">
										{{ $variant->label() }}
										@if((float) $variant->price_adjustment != 0.0)
											<span class="text-muted small ms-1">
												({{ (float) $variant->price_adjustment > 0 ? '+' : '-' }}${{ number_format(abs((float) $variant->price_adjustment), 2) }})
											</span>
										@endif
										@if($variant->stock <= 0)
											<span class="badge bg-danger ms-1">Sold Out</span>
										@endif
									</label>
								@endforeach
							</div>
						</div>
					@endif

					@if($product->color || $product->material || $product->dimensions)
						<ul class="list-unstyled border-top border-bottom py-3 mb-4 small">
							@if($product->color)
								<li class="mb-1"><strong>Color:</strong> {{ $product->color }}</li>
							@endif
							@if($product->material)
								<li class="mb-1"><strong>Material:</strong> {{ $product->material }}</li>
							@endif
							@if($product->dimensions)
								<li class="mb-0"><strong>Dimensions:</strong> {{ $product->dimensions }}</li>
							@endif
						</ul>
					@endif

					<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
						<form action="{{ route('cart.add', $product) }}" method="POST" class="d-flex flex-wrap align-items-center gap-2 m-0">
							@csrf
							@if($defaultVariant)
								<input type="hidden" name="variant_id" id="selected-variant-id" value="{{ $defaultVariant->id }}">
							@endif
							<label for="product-qty" class="visually-hidden">Quantity</label>
							<input type="number" id="product-qty" name="quantity" value="1" min="1" max="{{ max(1, $initialStock) }}" class="form-control" style="width: 90px;" {{ $initialStock <= 0 ? 'disabled' : '' }}>
							<button type="submit" id="add-to-cart-btn" class="btn btn-dark" {{ $initialStock <= 0 ? 'disabled' : '' }}>
								{{ $initialStock > 0 ? 'Add to Cart' : 'Out of Stock' }}
							</button>
						</form>
						@auth
							<form action="{{ route('wishlist.toggle', $product) }}" method="POST" class="m-0">
								@csrf
								<button type="submit" class="btn {{ ($isWishlisted ?? false) ? 'btn-danger' : 'btn-outline-secondary' }}">
									<i class="bi {{ ($isWishlisted ?? false) ? 'bi-heart-fill' : 'bi-heart' }} me-1"></i>
									{{ ($isWishlisted ?? false) ? 'Saved in Wishlist' : 'Save to Wishlist' }}
								</button>
							</form>
						@endauth
					</div>
					<div class="d-flex flex-wrap gap-2 mb-4">
						@can('update', $product)
							<a href="{{ route('products.edit', [$product, 'portal' => 'shop']) }}" class="btn btn-outline-primary rounded-2">Edit in Shop Studio</a>
						@endcan
						<a href="{{ route('products.index') }}" class="btn btn-outline-secondary rounded-2">Back to Products</a>
					</div>
				</div>
			</div>

			<div class="mt-6 pt-5 border-top">
				<div class="row g-5">
					<div class="col-lg-7">
						<h2 class="h4 mb-4">Customer Reviews ({{ $product->reviews_count ?? $product->reviews->count() }})</h2>
						@forelse($product->reviews as $review)
							<div class="card border-0 shadow-sm rounded-0 mb-3">
								<div class="card-body p-4">
									<div class="d-flex justify-content-between align-items-start mb-2">
										<div>
											<strong class="d-block">{{ $review->user?->name ?? 'Customer' }}</strong>
											<div class="text-warning small">
												@for($i = 1; $i <= 5; $i++)
													<i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
												@endfor
												@if($review->is_verified_purchase)
													<span class="badge bg-success ms-2">Verified Purchase</span>
												@endif
											</div>
										</div>
										<div class="d-flex align-items-center gap-2">
											<small class="text-muted">{{ $review->created_at->format('M d, Y') }}</small>
											@if(auth()->check() && (auth()->user()->isAdmin() || auth()->id() === $review->user_id))
												<form action="{{ route('reviews.destroy', $review) }}" method="POST" class="m-0">
													@csrf
													@method('DELETE')
													<button type="submit" class="btn btn-link text-danger p-0 small">Delete</button>
												</form>
											@endif
										</div>
									</div>
									@if($review->title)
										<h3 class="h6 mb-1">{{ $review->title }}</h3>
									@endif
									<p class="text-muted mb-0">{{ $review->comment }}</p>
								</div>
							</div>
						@empty
							<p class="text-muted">No reviews yet. Be the first to review this product!</p>
						@endforelse
					</div>

					<div class="col-lg-5">
						<div class="card border-0 shadow-sm rounded-0">
							<div class="card-body p-4">
								<h3 class="h5 mb-3">Write a Review</h3>
								@auth
									<form action="{{ route('reviews.store', $product) }}" method="POST">
										@csrf
										<div class="mb-3">
											<label for="review-rating" class="form-label">Rating</label>
											<select name="rating" id="review-rating" class="form-select" required>
												@for($r = 5; $r >= 1; $r--)
													<option value="{{ $r }}" {{ (int) old('rating', 5) === $r ? 'selected' : '' }}>{{ $r }} {{ \Illuminate\Support\Str::plural('Star', $r) }}</option>
												@endfor
											</select>
										</div>
										<div class="mb-3">
											<label for="review-title" class="form-label">Title (Optional)</label>
											<input type="text" id="review-title" name="title" value="{{ old('title') }}" class="form-control" placeholder="Great craftsmanship">
										</div>
										<div class="mb-3">
											<label for="review-comment" class="form-label">Your Review</label>
											<textarea id="review-comment" name="comment" rows="3" class="form-control" required placeholder="Share your experience with this piece...">{{ old('comment') }}</textarea>
										</div>
										<div class="d-grid">
											<button type="submit" class="btn btn-dark">Submit Review</button>
										</div>
									</form>
								@else
									<p class="text-muted mb-3">Please sign in to leave a review.</p>
									<a href="{{ route('login') }}" class="btn btn-outline-dark">Login to Review</a>
								@endauth
							</div>
						</div>
					</div>
				</div>
			</div>

			@if($relatedProducts->isNotEmpty())
				<div class="mt-6 pt-5 border-top">
					<h2 class="h4 mb-4">Related Products</h2>
					<div class="row g-4">
						@foreach($relatedProducts as $related)
							<div class="col-6 col-md-3">
								<div class="card product-card h-100">
									<a href="{{ route('products.show', $related) }}">
										<img src="{{ $related->image_url ?: asset('assets/images/product-img-1.jpg') }}" class="card-img-top" alt="{{ $related->name }}">
									</a>
									<div class="card-body">
										<h3 class="h6 mb-1"><a href="{{ route('products.show', $related) }}">{{ $related->name }}</a></h3>
										<span class="fw-semibold small">${{ number_format($related->price, 2) }}</span>
									</div>
								</div>
							</div>
						@endforeach
					</div>
				</div>
			@endif
		</div>
	</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const mainImg = document.getElementById('main-product-image');
  document.querySelectorAll('.gallery-thumb').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (mainImg && this.dataset.src) {
        mainImg.src = this.dataset.src;
      }
    });
  });

  const variantInput = document.getElementById('selected-variant-id');
  const priceEl = document.getElementById('variant-price-display');
  const stockBadge = document.getElementById('variant-stock-badge');
  const skuEl = document.getElementById('variant-sku-display');
  const qtyInput = document.getElementById('product-qty');
  const addBtn = document.getElementById('add-to-cart-btn');

  document.querySelectorAll('.variant-radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
      const stock = parseInt(this.dataset.stock || '0', 10);
      const price = parseFloat(this.dataset.price || '0');
      const sku = this.dataset.sku || '';

      if (variantInput) variantInput.value = this.value;
      if (priceEl) priceEl.textContent = '$' + price.toFixed(2);
      if (skuEl) {
        if (sku) {
          skuEl.textContent = '\u2022 SKU: ' + sku;
          skuEl.classList.remove('d-none');
        } else {
          skuEl.classList.add('d-none');
        }
      }
      if (stockBadge) {
        stockBadge.className = 'badge ' + (stock > 0 ? 'bg-success' : 'bg-danger');
        stockBadge.textContent = stock > 0 ? 'In Stock (' + stock + ' available)' : 'Out of Stock';
      }
      if (qtyInput) {
        qtyInput.max = String(Math.max(1, stock));
        if (parseInt(qtyInput.value, 10) > stock && stock > 0) {
          qtyInput.value = String(stock);
        }
        qtyInput.disabled = stock <= 0;
      }
      if (addBtn) {
        addBtn.disabled = stock <= 0;
        addBtn.textContent = stock > 0 ? 'Add to Cart' : 'Out of Stock';
      }
    });
  });
});
</script>
</main>
@endsection
