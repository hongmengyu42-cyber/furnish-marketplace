@extends('layouts.shop')

@section('title', 'Catalog & Stock - Shop Studio - Furnish')
@section('workspace_section', 'Catalog & Stock')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">{{ $shop ? $shop->name . ' · ' . $shop->city : 'Merchant Inventory' }}</span>
      <h1 class="h3 fw-semibold mb-1">Catalog &amp; Stock Manager</h1>
      <p class="text-muted mb-0">Manage pricing, finish variants, stock quantities, and storefront visibility.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Storefront View</a>
      @if(!$scopeToShop || $shop)
        <a href="{{ route('products.create', ['portal' => 'shop']) }}" class="btn btn-primary btn-sm rounded-2">Add Product</a>
      @else
        <a href="{{ route('shop.profile.edit') }}" class="btn btn-primary btn-sm rounded-2">Set Up Shop First</a>
      @endif
    </div>
  </div>

  @if($scopeToShop && !$shop)
    <div class="alert alert-warning mb-4" role="alert">
      Set up your <a href="{{ route('shop.profile.edit') }}" class="alert-link">Shop Profile &amp; Showroom Location</a> before creating products.
    </div>
  @endif

  <div class="card rounded-3 mb-4">
    <div class="card-body p-3">
      <form method="GET" action="{{ route('shop.products.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5">
          <input type="text"
                 name="search"
                 value="{{ $search }}"
                 class="form-control form-control-sm"
                 placeholder="Search product name, SKU, or material...">
        </div>
        <div class="col-sm-6 col-md-3">
          <select name="category" class="form-select form-select-sm" aria-label="Filter by category">
            <option value="">All Categories</option>
            @foreach($categories as $category)
              <option value="{{ $category->slug }}" {{ $categorySlug === $category->slug ? 'selected' : '' }}>
                {{ $category->name }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-sm-6 col-md-2">
          <select name="stock" class="form-select form-select-sm" aria-label="Filter by stock status">
            <option value="">All Stock</option>
            <option value="low" {{ $stockFilter === 'low' ? 'selected' : '' }}>Low (&le; 5)</option>
            <option value="out" {{ $stockFilter === 'out' ? 'selected' : '' }}>Out of Stock</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm rounded-2 flex-grow-1">Filter</button>
          @if($search !== '' || $categorySlug !== '' || $stockFilter !== '')
            <a href="{{ route('shop.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Reset</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card rounded-3">
    <div class="card-body p-4">
      <h2 id="shop-catalog-heading" class="visually-hidden">Catalog inventory table</h2>
      @if($products->isEmpty())
        <div class="text-center py-5">
          <p class="fw-semibold mb-1">No products found</p>
          <p class="text-muted small mb-3">Try adjusting your filters or create a new catalog item.</p>
          <a href="{{ route('products.create', ['portal' => 'shop']) }}" class="btn btn-primary btn-sm rounded-2">Add Product</a>
        </div>
      @else
        <div tabindex="0" role="region" aria-labelledby="shop-catalog-heading" class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">Product</th>
                <th scope="col">Category</th>
                <th scope="col">Options</th>
                <th scope="col">Stock</th>
                <th scope="col" class="text-end">Price</th>
                <th scope="col" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              @foreach($products as $product)
                @php($stockCount = $product->availableStock())
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="{{ $product->image_url ?: asset('assets/images/product-img-1.jpg') }}"
                           alt="{{ $product->name }}"
                           class="rounded"
                           style="width: 48px; height: 48px; object-fit: cover;">
                      <div>
                        <div class="fw-semibold">{{ $product->name }}</div>
                        <small class="text-muted">
                          {{ $product->sku ?: 'No SKU' }}
                          @if($product->is_featured)
                            &middot; Featured
                          @endif
                        </small>
                      </div>
                    </div>
                  </td>
                  <td>{{ $product->category?->name ?? 'Uncategorized' }}</td>
                  <td>
                    @if($product->hasActiveVariants())
                      <span class="badge bg-body-secondary text-body border">
                        {{ $product->activeVariants->count() }} {{ \Illuminate\Support\Str::plural('variant', $product->activeVariants->count()) }}
                      </span>
                    @else
                      <span class="text-muted small">{{ $product->color ?: 'Single' }}</span>
                    @endif
                  </td>
                  <td>
                    @if($stockCount <= 0)
                      <span class="badge bg-danger">Out (0)</span>
                    @elseif($stockCount <= 5)
                      <span class="badge admin-badge-warn">Low ({{ $stockCount }})</span>
                    @else
                      <span class="badge bg-body-secondary text-body border">{{ $stockCount }} in stock</span>
                    @endif
                  </td>
                  <td class="text-end fw-semibold">
                    ${{ number_format($product->price, 2) }}
                    @if($product->compare_at_price && $product->compare_at_price > $product->price)
                      <small class="text-muted text-decoration-line-through d-block">${{ number_format($product->compare_at_price, 2) }}</small>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-2">
                      <a href="{{ route('products.show', $product) }}" class="btn btn-outline-secondary btn-sm rounded-2">Preview</a>
                      <a href="{{ route('products.edit', [$product, 'portal' => 'shop']) }}" class="btn btn-outline-primary btn-sm rounded-2">Edit</a>
                      <form action="{{ route('products.destroy', $product) }}" method="POST" class="m-0">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="redirect_to" value="shop">
                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-2">Archive</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <div class="mt-3 d-flex justify-content-center">
    {{ $products->links() }}
  </div>
@endsection
