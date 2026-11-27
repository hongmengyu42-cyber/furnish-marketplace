@php
  $activePortal = $portal ?? 'admin';
  $layoutName = $activePortal === 'shop' ? 'layouts.shop' : 'layouts.admin';
@endphp

@extends($layoutName)

@section('title', 'Manage Categories - Furnish')
@section('workspace_section', 'Categories')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">{{ $activePortal === 'shop' ? 'Merchandising' : 'Catalog Structure' }}</span>
      <h1 class="h3 fw-semibold mb-1">Product Categories</h1>
      <p class="text-muted mb-0">Organize catalog collections and clean up unused categories.</p>
    </div>
  </div>

  @if($errors->any())
    <div class="alert alert-danger mb-4">
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card rounded-3">
        <div class="card-body p-4">
          <h2 class="h5 fw-semibold mb-3">Create Category</h2>
          <form action="{{ route($activePortal . '.categories.store') }}" method="POST">
            @csrf
            <div class="mb-3">
              <label for="cat-name" class="form-label">Name</label>
              <input type="text" id="cat-name" name="name" value="{{ old('name') }}" class="form-control" placeholder="Dining Room" required>
            </div>
            <div class="mb-3">
              <label for="cat-slug" class="form-label">Slug <span class="text-muted small">(optional)</span></label>
              <input type="text" id="cat-slug" name="slug" value="{{ old('slug') }}" class="form-control" placeholder="dining-room">
              <div class="form-text">Leave blank to auto-generate from name.</div>
            </div>
            <div class="mb-4">
              <label for="cat-description" class="form-label">Description</label>
              <textarea id="cat-description" name="description" rows="3" class="form-control" placeholder="Tables, sideboards, and dining chairs.">{{ old('description') }}</textarea>
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary rounded-2">Create Category</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card rounded-3">
        <div class="card-body p-4">
          <h2 id="categories-table-heading" class="h5 fw-semibold mb-3">All Categories</h2>
          <div tabindex="0" role="region" aria-labelledby="categories-table-heading" class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">Name &amp; Description</th>
                  <th scope="col">Slug</th>
                  <th scope="col">Products</th>
                  <th scope="col" class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($categories as $category)
                  @php($totalAssigned = $category->products_count + $category->trashed_products_count)
                  <tr>
                    <td>
                      <div class="fw-semibold">{{ $category->name }}</div>
                      @if($category->description)
                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($category->description, 80) }}</small>
                      @endif
                    </td>
                    <td><code>{{ $category->slug }}</code></td>
                    <td>
                      <span class="badge bg-body-secondary text-body border">{{ $category->products_count }} active</span>
                      @if($category->trashed_products_count > 0)
                        <span class="badge bg-secondary">{{ $category->trashed_products_count }} trashed</span>
                      @endif
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-2">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm rounded-2"
                                data-bs-toggle="collapse"
                                data-bs-target="#edit-cat-{{ $category->id }}">
                          Edit
                        </button>
                        <form action="{{ route($activePortal . '.categories.destroy', $category) }}" method="POST" class="m-0">
                          @csrf
                          @method('DELETE')
                          <button type="submit"
                                  class="btn btn-outline-danger btn-sm rounded-2"
                                  title="{{ $totalAssigned > 0 ? 'Reassign or remove products before deleting' : 'Delete category' }}">
                            Delete
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                  <tr class="collapse" id="edit-cat-{{ $category->id }}">
                    <td colspan="4" class="bg-body-tertiary">
                      <form action="{{ route($activePortal . '.categories.update', $category) }}" method="POST" class="row g-2 align-items-end p-2">
                        @csrf
                        @method('PATCH')
                        <div class="col-md-3">
                          <label class="form-label small mb-1">Name</label>
                          <input type="text" name="name" value="{{ $category->name }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                          <label class="form-label small mb-1">Slug</label>
                          <input type="text" name="slug" value="{{ $category->slug }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                          <label class="form-label small mb-1">Description</label>
                          <input type="text" name="description" value="{{ $category->description }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2 d-grid">
                          <button type="submit" class="btn btn-primary btn-sm rounded-2">Save</button>
                        </div>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-muted text-center py-4">No categories created yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="mt-3 d-flex justify-content-center">
        {{ $categories->links() }}
      </div>
    </div>
  </div>
@endsection
