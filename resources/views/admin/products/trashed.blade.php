@extends('layouts.admin')

@section('title', 'Product Trash - Admin Console - Furnish')
@section('workspace_section', 'Product Trash')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Catalog Moderation</span>
      <h1 class="h3 fw-semibold mb-1">Soft-Deleted Products</h1>
      <p class="text-muted mb-0">Restore archived catalog items or permanently purge them and their uploaded assets.</p>
    </div>
    <a href="{{ route('shop.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Open Catalog &amp; Stock</a>
  </div>

  <div class="card rounded-3">
    <div class="card-body p-4">
      <h2 id="trash-table-heading" class="visually-hidden">Trashed products list</h2>
      @if($trashedProducts->isEmpty())
        <div class="text-center py-5">
          <p class="fw-semibold mb-1">Trash is empty</p>
          <p class="text-muted small mb-0">Soft-deleted catalog products will appear here for recovery.</p>
        </div>
      @else
        <div tabindex="0" role="region" aria-labelledby="trash-table-heading" class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">Product</th>
                <th scope="col">Category</th>
                <th scope="col">Price</th>
                <th scope="col">Deleted</th>
                <th scope="col" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              @foreach($trashedProducts as $product)
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="{{ $product->image_url ?: asset('assets/images/product-img-1.jpg') }}"
                           alt="{{ $product->name }}"
                           class="rounded"
                           style="width: 48px; height: 48px; object-fit: cover;">
                      <div>
                        <div class="fw-semibold">{{ $product->name }}</div>
                        @if($product->sku)
                          <small class="text-muted">SKU: {{ $product->sku }}</small>
                        @endif
                      </div>
                    </div>
                  </td>
                  <td>{{ $product->category?->name ?? 'Uncategorized' }}</td>
                  <td>${{ number_format($product->price, 2) }}</td>
                  <td>
                    <span class="text-muted small" title="{{ $product->deleted_at }}">
                      {{ $product->deleted_at?->diffForHumans() }}
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-2">
                      <form action="{{ route('admin.products.restore', $product) }}" method="POST" class="m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline-success btn-sm rounded-2">Restore</button>
                      </form>
                      <form action="{{ route('admin.products.force-delete', $product) }}"
                            method="POST"
                            class="m-0"
                            onsubmit="return confirm('Permanently delete this product and its uploaded images? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-2">Delete Forever</button>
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
    {{ $trashedProducts->links() }}
  </div>
@endsection
