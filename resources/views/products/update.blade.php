@php
  $activePortal = $portal ?? 'shop';
@endphp

@extends($activePortal === 'admin' ? 'layouts.admin' : 'layouts.shop')

@section('title', 'Edit ' . $product->name . ' - Furnish')
@section('body_class', 'font-sans text-gray-800')
@section('workspace_section', 'Edit Product')

@section('content')
	<div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
		<div>
			<span class="workspace-eyebrow d-block mb-1">Catalog Authoring</span>
			<h1 class="h3 fw-semibold mb-1">Update Product</h1>
			<p class="text-muted mb-0">Edit pricing, gallery photos, stock, and options for {{ $product->name }}.</p>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="{{ route('products.show', $product) }}" class="btn btn-outline-secondary btn-sm rounded-2">Storefront Preview</a>
			<a href="{{ $activePortal === 'shop' ? route('shop.products.index') : route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm rounded-2">Back to Workspace</a>
		</div>
	</div>

	<div class="row justify-content-center">
		<div class="col-xl-10">
			<div class="card rounded-3">
				<div class="card-body p-4 p-lg-5">
					<h2 class="h5 fw-semibold mb-4">Product Details</h2>
					<form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
						@csrf
						@method('PUT')
						@if($activePortal === 'shop')
							<input type="hidden" name="redirect_to" value="shop">
						@endif
								@if($errors->any())
									<div class="alert alert-danger">
										<ul class="mb-0">
											@foreach($errors->all() as $error)
												<li>{{ $error }}</li>
											@endforeach
										</ul>
									</div>
								@endif
								<div class="row g-3">
									<div class="col-md-8">
										<label for="update-name" class="form-label">Product Name</label>
										<input type="text" class="form-control" id="update-name" name="name" value="{{ old('name', $product->name) }}" required>
									</div>
									<div class="col-md-4">
										<label for="update-sku" class="form-label">SKU</label>
										<input type="text" class="form-control" id="update-sku" name="sku" value="{{ old('sku', $product->sku) }}">
									</div>
									<div class="col-md-6">
										<label for="update-category" class="form-label">Category</label>
										<select class="form-select" id="update-category" name="category_id">
											<option value="">Select category...</option>
											@foreach($categories as $category)
												<option value="{{ $category->id }}" {{ (string) old('category_id', $product->category_id) === (string) $category->id ? 'selected' : '' }}>
													{{ $category->name }}
												</option>
											@endforeach
										</select>
									</div>
									@if(isset($shops) && $shops->isNotEmpty())
									<div class="col-md-6">
										<label for="update-shop" class="form-label">Partner Shop Location</label>
										<select class="form-select" id="update-shop" name="shop_id">
											<option value="">Platform House Catalog</option>
											@foreach($shops as $shopOption)
												<option value="{{ $shopOption->id }}" {{ (string) old('shop_id', $product->shop_id) === (string) $shopOption->id ? 'selected' : '' }}>
													{{ $shopOption->name }} ({{ $shopOption->city }})
												</option>
											@endforeach
										</select>
									</div>
									@endif
									<div class="col-md-6">
										<label for="update-color" class="form-label">Color</label>
										<select class="form-select" id="update-color" name="color">
											<option value="">Select color...</option>
											@foreach($colorsList as $colorOption)
												<option value="{{ $colorOption }}" {{ old('color', $product->color) === $colorOption ? 'selected' : '' }}>
													{{ $colorOption }}
												</option>
											@endforeach
										</select>
									</div>
									<div class="col-12">
										<label for="update-description" class="form-label">Description</label>
										<textarea class="form-control" id="update-description" name="description" rows="4" required>{{ old('description', $product->description) }}</textarea>
									</div>
									<div class="col-md-4">
										<label for="update-price" class="form-label">Price</label>
										<input type="number" class="form-control" id="update-price" name="price" step="0.01" min="0" value="{{ old('price', $product->price) }}" required>
									</div>
									<div class="col-md-4">
										<label for="update-compare-price" class="form-label">Compare-at Price</label>
										<input type="number" class="form-control" id="update-compare-price" name="compare_at_price" step="0.01" min="0" value="{{ old('compare_at_price', $product->compare_at_price) }}">
									</div>
									<div class="col-md-4">
										<label for="update-stock" class="form-label">Stock Quantity</label>
										<input type="number" class="form-control" id="update-stock" name="stock" min="0" value="{{ old('stock', $product->stock) }}" required>
									</div>
									<div class="col-md-6">
										<label for="update-material" class="form-label">Material</label>
										<input type="text" class="form-control" id="update-material" name="material" value="{{ old('material', $product->material) }}">
									</div>
									<div class="col-md-6">
										<label for="update-dimensions" class="form-label">Dimensions</label>
										<input type="text" class="form-control" id="update-dimensions" name="dimensions" value="{{ old('dimensions', $product->dimensions) }}">
									</div>
									<div class="col-md-6">
										<label for="update-image-file" class="form-label">Primary Image Upload</label>
										<input type="file" class="form-control" id="update-image-file" name="image_file" accept="image/*">
									</div>
									<div class="col-md-6">
										<label for="update-gallery-files" class="form-label">Add Gallery Images</label>
										<input type="file" class="form-control" id="update-gallery-files" name="gallery_files[]" accept="image/*" multiple>
									</div>
									<div class="col-12">
										<label for="update-image-url" class="form-label">Image URL</label>
										<input type="text" class="form-control" id="update-image-url" name="image_url" value="{{ old('image_url', $product->image_url) }}">
									</div>
									@if($product->images->isNotEmpty())
										<div class="col-12">
											<label class="form-label d-block">Existing Gallery Images (check to remove)</label>
											<div class="d-flex flex-wrap gap-3">
												@foreach($product->images as $galleryImage)
													<div class="border p-2 text-center">
														<img src="{{ $galleryImage->image_url }}" alt="Gallery" class="d-block mb-2" style="width: 72px; height: 72px; object-fit: cover;">
														<div class="form-check form-check-inline m-0">
															<input class="form-check-input" type="checkbox" name="remove_gallery_ids[]" value="{{ $galleryImage->id }}" id="rm_img_{{ $galleryImage->id }}">
															<label class="form-check-label small" for="rm_img_{{ $galleryImage->id }}">Remove</label>
														</div>
													</div>
												@endforeach
											</div>
										</div>
									@endif
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" id="update-featured" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
											<label class="form-check-label" for="update-featured">Feature on Homepage Collection</label>
										</div>
									</div>
									@include('products.partials.variant-builder', ['variants' => $product->variants])
								</div>
								<div class="d-flex justify-content-end gap-2 mt-4">
									<a href="{{ ($portal ?? 'shop') === 'shop' ? route('shop.products.index') : route('admin.dashboard') }}" class="btn btn-outline-secondary rounded-2">Cancel</a>
									<button type="submit" class="btn btn-primary rounded-2">Update Product</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
@endsection
