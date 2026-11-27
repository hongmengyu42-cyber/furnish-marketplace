@php
  $activePortal = $portal ?? 'admin';
  $layoutName = $activePortal === 'shop' ? 'layouts.shop' : 'layouts.admin';
@endphp

@extends($layoutName)

@section('title', 'Manage Coupons - Furnish')
@section('workspace_section', 'Coupons')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">{{ $activePortal === 'shop' ? 'Promotions' : 'Store Discounts' }}</span>
      <h1 class="h3 fw-semibold mb-1">Promotional Coupons</h1>
      <p class="text-muted mb-0">Create discount codes, minimum spend rules, and usage limits.</p>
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
          <h2 class="h5 fw-semibold mb-3">Create Coupon</h2>
          <form action="{{ route($activePortal . '.coupons.store') }}" method="POST">
            @csrf
            <div class="mb-3">
              <label for="coupon-code" class="form-label">Code</label>
              <input type="text" id="coupon-code" name="code" value="{{ old('code') }}" class="form-control text-uppercase" placeholder="SPRING15" required>
            </div>
            <div class="mb-3">
              <label for="coupon-type" class="form-label">Discount Type</label>
              <select id="coupon-type" name="type" class="form-select">
                <option value="percent" {{ old('type') === 'percent' ? 'selected' : '' }}>Percentage (%)</option>
                <option value="fixed" {{ old('type') === 'fixed' ? 'selected' : '' }}>Fixed Amount ($)</option>
              </select>
            </div>
            <div class="mb-3">
              <label for="coupon-value" class="form-label">Value</label>
              <input type="number" id="coupon-value" name="value" value="{{ old('value') }}" step="0.01" min="0.01" class="form-control" required>
            </div>
            <div class="mb-3">
              <label for="coupon-min" class="form-label">Minimum Order Amount (Optional)</label>
              <input type="number" id="coupon-min" name="min_order_amount" value="{{ old('min_order_amount') }}" step="0.01" min="0" class="form-control">
            </div>
            <div class="mb-3">
              <label for="coupon-max" class="form-label">Max Uses (Optional)</label>
              <input type="number" id="coupon-max" name="max_uses" value="{{ old('max_uses') }}" min="1" class="form-control">
            </div>
            <div class="mb-4">
              <label for="coupon-expires" class="form-label">Expires At (Optional)</label>
              <input type="date" id="coupon-expires" name="expires_at" value="{{ old('expires_at') }}" class="form-control">
            </div>
            @if($activePortal === 'admin' && isset($shops) && $shops->isNotEmpty())
              <div class="mb-4">
                <label for="coupon-shop" class="form-label">Coupon Scope</label>
                <select id="coupon-shop" name="shop_id" class="form-select">
                  <option value="">All Studios (Marketplace)</option>
                  @foreach($shops as $shopOption)
                    <option value="{{ $shopOption->id }}" {{ (string) old('shop_id') === (string) $shopOption->id ? 'selected' : '' }}>
                      {{ $shopOption->name }} ({{ $shopOption->city }})
                    </option>
                  @endforeach
                </select>
              </div>
            @elseif($activePortal === 'shop')
              <p class="small text-muted mb-3">Applies exclusively to items sold by your studio.</p>
            @endif
            <div class="d-grid">
              <button type="submit" class="btn btn-primary rounded-2">Create Coupon</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card rounded-3">
        <div class="card-body p-4">
          <h2 id="coupons-table-heading" class="h5 fw-semibold mb-3">Active &amp; Past Coupons</h2>
          <div tabindex="0" role="region" aria-labelledby="coupons-table-heading" class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">Code</th>
                  <th scope="col">Scope</th>
                  <th scope="col">Discount</th>
                  <th scope="col">Min Order</th>
                  <th scope="col">Usage</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($coupons as $coupon)
                  <tr>
                    <td class="fw-bold">{{ $coupon->code }}</td>
                    <td>
                      <span class="badge bg-body-secondary text-body border">
                        {{ $coupon->shop ? $coupon->shop->name : 'Marketplace' }}
                      </span>
                    </td>
                    <td>
                      {{ $coupon->type === \App\Models\Coupon::TYPE_PERCENT ? rtrim(rtrim((string) $coupon->value, '0'), '.') . '%' : '$' . number_format($coupon->value, 2) }}
                    </td>
                    <td>{{ $coupon->min_order_amount ? '$' . number_format($coupon->min_order_amount, 2) : 'None' }}</td>
                    <td>{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / ' . $coupon->max_uses : '' }}</td>
                    <td>
                      <span class="badge {{ $coupon->is_active ? 'bg-success' : 'bg-secondary' }}">
                        {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                      </span>
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-2">
                        <form action="{{ route($activePortal . '.coupons.toggle', $coupon) }}" method="POST" class="m-0">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn btn-outline-secondary btn-sm rounded-2">
                            {{ $coupon->is_active ? 'Disable' : 'Enable' }}
                          </button>
                        </form>
                        <form action="{{ route($activePortal . '.coupons.destroy', $coupon) }}" method="POST" class="m-0">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-outline-danger btn-sm rounded-2">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-muted text-center py-4">No coupons created yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="mt-3 d-flex justify-content-center">
        {{ $coupons->links() }}
      </div>
    </div>
  </div>
@endsection
