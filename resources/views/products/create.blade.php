@php
  $activePortal = $portal ?? 'shop';
@endphp

@extends($activePortal === 'admin' ? 'layouts.admin' : 'layouts.shop')

@section('title', 'Add Product - Furnish')
@section('body_class', 'font-sans text-gray-800')
@section('workspace_section', 'Add Product')

@section('content')
	<div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
		<div>
			<span class="workspace-eyebrow d-block mb-1">Catalog Authoring</span>
			<h1 class="h3 fw-semibold mb-1">Create New Product</h1>
			<p class="text-muted mb-0">Add a product to your catalog with SKU, variants, pricing, and images.</p>
		</div>
		<a href="{{ $activePortal === 'shop' ? route('shop.products.index') : route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm rounded-2">Back to Workspace</a>
	</div>

	<div class="row justify-content-center">
		<div class="col-xl-10">
			<div class="card rounded-3">
				<div class="card-body p-4 p-lg-5">
					<h2 class="h5 fw-semibold mb-4">Product Details</h2>
					<form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data">
						@csrf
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
										<label for="create-name" class="form-label">Product Name</label>
										<input type="text" class="form-control" id="create-name" name="name" value="{{ old('name') }}" placeholder="Modern Sofa" required>
									</div>
									<div class="col-md-4">
										<label for="create-sku" class="form-label">SKU</label>
										<input type="text" class="form-control" id="create-sku" name="sku" value="{{ old('sku') }}" placeholder="FRN-SOF-010">
									</div>
									<div class="col-md-6">
										<label for="create-category" class="form-label">Category</label>
										<select class="form-select" id="create-category" name="category_id">
											<option value="">Select category...</option>
											@foreach($categories as $category)
												<option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
													{{ $category->name }}
												</option>
											@endforeach
										</select>
									</div>
									@if(isset($shops) && $shops->isNotEmpty())
									<div class="col-md-6">
										<label for="create-shop" class="form-label">Partner Shop Location</label>
										<select class="form-select" id="create-shop" name="shop_id">
											<option value="">Platform House Catalog</option>
											@foreach($shops as $shopOption)
												<option value="{{ $shopOption->id }}" {{ (string) old('shop_id') === (string) $shopOption->id ? 'selected' : '' }}>
													{{ $shopOption->name }} ({{ $shopOption->city }})
												</option>
											@endforeach
										</select>
									</div>
									@endif
									<div class="col-md-6">
										<label for="create-color" class="form-label">Color</label>
										<select class="form-select" id="create-color" name="color">
											<option value="">Select color...</option>
											@foreach($colorsList as $colorOption)
												<option value="{{ $colorOption }}" {{ old('color') === $colorOption ? 'selected' : '' }}>
													{{ $colorOption }}
												</option>
											@endforeach
										</select>
									</div>
									<div class="col-12">
										<label for="create-description" class="form-label">Description</label>
										<textarea class="form-control" id="create-description" name="description" rows="4" placeholder="Write product details" required>{{ old('description') }}</textarea>
									</div>
									<div class="col-md-4">
										<label for="create-price" class="form-label">Price</label>
										<input type="number" class="form-control" id="create-price" name="price" step="0.01" min="0" value="{{ old('price') }}" placeholder="29.00" required>
									</div>
									<div class="col-md-4">
										<label for="create-compare-price" class="form-label">Compare-at Price</label>
										<input type="number" class="form-control" id="create-compare-price" name="compare_at_price" step="0.01" min="0" value="{{ old('compare_at_price') }}" placeholder="59.00">
									</div>
									<div class="col-md-4">
										<label for="create-stock" class="form-label">Stock Quantity</label>
										<input type="number" class="form-control" id="create-stock" name="stock" min="0" value="{{ old('stock', 10) }}" required>
									</div>
									<div class="col-md-6">
										<label for="create-material" class="form-label">Material</label>
										<input type="text" class="form-control" id="create-material" name="material" value="{{ old('material') }}" placeholder="Solid Oak & Linen">
									</div>
									<div class="col-md-6">
										<label for="create-dimensions" class="form-label">Dimensions</label>
										<input type="text" class="form-control" id="create-dimensions" name="dimensions" value="{{ old('dimensions') }}" placeholder="80 × 75 × 82 cm">
									</div>
									<div class="col-md-6">
										<label for="create-image-file" class="form-label">Primary Image Upload</label>
										<input type="file" class="form-control" id="create-image-file" name="image_file" accept="image/*">
									</div>
									<div class="col-md-6">
										<label for="create-gallery-files" class="form-label">Gallery Images (optional, up to 6)</label>
										<input type="file" class="form-control" id="create-gallery-files" name="gallery_files[]" accept="image/*" multiple>
									</div>
									<div class="col-12">
										<label for="create-image-url" class="form-label">Image URL</label>
										<input type="text" class="form-control" id="create-image-url" name="image_url" value="{{ old('image_url') }}" placeholder="https://example.com/image.jpg">
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" id="create-featured" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}>
											<label class="form-check-label" for="create-featured">Feature on Homepage Collection</label>
										</div>
									</div>
									@include('products.partials.variant-builder', ['variants' => collect()])
								</div>
								<div class="d-flex justify-content-end gap-2 mt-4">
									<a href="{{ ($portal ?? 'shop') === 'shop' ? route('shop.products.index') : route('admin.dashboard') }}" class="btn btn-outline-secondary rounded-2">Cancel</a>
									<button type="submit" class="btn btn-primary rounded-2">Save Product</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			</div>
@endsection
