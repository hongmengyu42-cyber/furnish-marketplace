@extends('layouts.shop')

@section('title', 'Shop Studio - Furnish')
@section('workspace_section', 'Store Overview')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">
        {{ $shop ? $shop->name . ' · ' . $shop->shortLocation() : 'Merchant Operations' }}
      </span>
      <h1 class="h3 fw-semibold mb-1">Store Overview</h1>
      <p class="text-muted mb-0">
        @if($shop)
          Track orders, inventory, and showroom status for {{ $shop->name }}.
        @else
          Track revenue, fulfill incoming orders, monitor inventory, and run catalog promotions.
        @endif
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('shop.profile.edit') }}" class="btn btn-outline-secondary btn-sm rounded-2">Shop &amp; Location</a>
      <a href="{{ route('shop.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Catalog &amp; Stock</a>
      <a href="{{ route('products.create', ['portal' => 'shop']) }}" class="btn btn-primary btn-sm rounded-2">New Product</a>
    </div>
  </div>

  @if($isScopedToOwnerShop && !$shop)
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4" role="alert">
      <div>
        <strong>Complete your Shop Profile &amp; Showroom Location</strong>
        <div class="small">Set your shop name, city, pickup availability, and map coordinates before publishing products to customers.</div>
      </div>
      <a href="{{ route('shop.profile.edit') }}" class="btn btn-primary btn-sm rounded-2">Set Up Shop Profile</a>
    </div>
  @elseif($shop && !$shop->is_verified)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4" role="alert">
      <div>
        <strong>Showroom Pending Admin Verification</strong>
        <div class="small">Your shop ({{ $shop->shortLocation() }}) and its catalog will appear publicly on Showrooms once verified by an Admin.</div>
      </div>
      <a href="{{ route('shop.profile.edit') }}" class="btn btn-outline-secondary btn-sm rounded-2">Review Details</a>
    </div>
  @endif

  <div class="admin-kpi-grid mb-4">
    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Net Store Revenue</span>
          <span class="fs-3 fw-bold lh-1">${{ number_format($totalRevenue, 2) }}</span>
        </div>
        <div class="small text-muted border-top pt-2">
          Paid: <strong class="text-body-emphasis">${{ number_format($paidRevenue, 2) }}</strong>
          &middot;
          Avg order: <strong class="text-body-emphasis">${{ number_format($avgOrderValue, 2) }}</strong>
        </div>
      </div>
    </div>

    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Order Pipeline</span>
          <div class="d-flex align-items-center gap-2">
            <span class="fs-3 fw-bold lh-1">{{ $totalOrders }}</span>
            @if($pendingOrders > 0)
              <span class="badge admin-badge-warn">{{ $pendingOrders }} pending</span>
            @else
              <span class="badge bg-body-secondary text-body border">All fulfilled</span>
            @endif
          </div>
        </div>
        <div class="small text-muted border-top pt-2">
          <strong class="text-body-emphasis">{{ $processingOrders }}</strong> processing
          &middot;
          <strong class="text-body-emphasis">{{ $deliveredOrders }}</strong> delivered
        </div>
      </div>
    </div>

    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Catalog Health</span>
          <span class="fs-3 fw-bold lh-1">{{ $totalProducts }}</span>
        </div>
        <div class="small text-muted border-top pt-2">
          <strong class="text-body-emphasis">{{ $categoriesCount }}</strong> categories
          &middot;
          <strong class="{{ $outOfStockCount > 0 ? 'text-danger' : 'text-body-emphasis' }}">{{ $outOfStockCount }}</strong> out of stock
        </div>
      </div>
    </div>

    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Active Promotions</span>
          <span class="fs-3 fw-bold lh-1">{{ $activeCouponsCount }}</span>
        </div>
        <div class="small text-muted border-top pt-2 d-flex justify-content-between align-items-center">
          <span><strong class="text-body-emphasis">{{ $totalCouponUses }}</strong> coupon redemptions</span>
          <a href="{{ route('shop.coupons.index') }}" class="fw-semibold text-decoration-none">Coupons &rarr;</a>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card rounded-3">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 id="shop-orders-heading" class="h5 fw-semibold mb-0">Fulfillment Queue</h2>
            <a href="{{ route('shop.orders.index') }}" class="small fw-semibold text-decoration-none">Manage All Orders &rarr;</a>
          </div>

          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="admin-pipeline-pill">
              <span class="text-muted">Pending</span>
              <strong class="text-body-emphasis">{{ $pendingOrders }}</strong>
            </span>
            <span class="admin-pipeline-pill">
              <span class="text-muted">Processing</span>
              <strong class="text-body-emphasis">{{ $processingOrders }}</strong>
            </span>
            <span class="admin-pipeline-pill">
              <span class="text-muted">Shipped</span>
              <strong class="text-body-emphasis">{{ $shippedOrders }}</strong>
            </span>
            <span class="admin-pipeline-pill">
              <span class="text-muted">Delivered</span>
              <strong class="text-body-emphasis">{{ $deliveredOrders }}</strong>
            </span>
          </div>

          @if($recentOrders->isEmpty())
            <div class="text-center py-5 border-top">
              <p class="fw-semibold mb-1">No incoming orders yet</p>
              <p class="text-muted small mb-3">Customer checkouts will show up here for shipping and payment confirmation.</p>
              <a href="{{ route('shop.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Review Catalog</a>
            </div>
          @else
            <div tabindex="0" role="region" aria-labelledby="shop-orders-heading" class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Order #</th>
                    <th scope="col">Customer</th>
                    <th scope="col" class="text-center">Items</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Total</th>
                    <th scope="col" class="text-end">Action</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($recentOrders as $order)
                    @php
                      $studioOrder = $isScopedToOwnerShop ? $order->shopOrders->first() : null;
                      $rowStatus = $studioOrder?->status ?? $order->status;
                      $rowAmount = $studioOrder ? ((float) $studioOrder->subtotal + (float) $studioOrder->shipping_cost) : (float) $order->total;
                    @endphp
                    <tr>
                      <td>
                        <span class="fw-semibold d-block">{{ $order->order_number }}</span>
                        <small class="text-muted">{{ $order->created_at?->format('M d, Y') }}</small>
                      </td>
                      <td>
                        <span class="d-block">{{ $order->customer_name }}</span>
                        <small class="text-muted">{{ $order->customer_email }}</small>
                      </td>
                      <td class="text-center">{{ $order->items_count }}</td>
                      <td>
                        <span class="badge text-uppercase {{ $rowStatus === \App\Models\Order::STATUS_DELIVERED ? 'bg-success' : ($rowStatus === \App\Models\Order::STATUS_CANCELLED ? 'bg-danger' : ($rowStatus === \App\Models\Order::STATUS_PENDING ? 'admin-badge-warn' : 'bg-secondary')) }}">
                          {{ $rowStatus }}
                        </span>
                      </td>
                      <td class="text-end fw-semibold">${{ number_format($rowAmount, 2) }}</td>
                      <td class="text-end">
                        <a href="{{ route('shop.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm rounded-2">Fulfill</a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card rounded-3 mb-4">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-semibold mb-0">Low Stock Alerts</h2>
            <span class="badge {{ $lowStockProducts->isNotEmpty() ? 'admin-badge-warn' : 'bg-body-secondary text-body border' }}">
              &le; 5 units ({{ $lowStockProducts->count() }})
            </span>
          </div>
          @if($lowStockProducts->isEmpty())
            <div class="text-center py-4 border-top">
              <p class="text-muted small mb-0">Inventory levels look healthy across all items.</p>
            </div>
          @else
            <ul class="list-group list-group-flush">
              @foreach($lowStockProducts as $lowProduct)
                @php($minStock = $lowProduct->hasActiveVariants() ? (int) $lowProduct->activeVariants->min('stock') : $lowProduct->stock)
                <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                  <div class="text-truncate">
                    <a href="{{ route('products.edit', [$lowProduct, 'portal' => 'shop']) }}" class="fw-semibold text-body-emphasis text-decoration-none d-block text-truncate">
                      {{ $lowProduct->name }}
                    </a>
                    <small class="text-muted">
                      {{ $lowProduct->category?->name ?? 'Uncategorized' }}
                      @if($lowProduct->sku)
                        &middot; {{ $lowProduct->sku }}
                      @endif
                    </small>
                  </div>
                  <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="badge {{ $minStock === 0 ? 'bg-danger' : 'admin-badge-warn' }}">
                      {{ $minStock }} left
                    </span>
                    <a href="{{ route('products.edit', [$lowProduct, 'portal' => 'shop']) }}" class="btn btn-outline-secondary btn-sm rounded-2">Restock</a>
                  </div>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>

      <div class="card rounded-3">
        <div class="card-body p-4">
          <h2 class="h5 fw-semibold mb-3">Store Shortcuts</h2>
          <div class="list-group list-group-flush">
            <a href="{{ route('shop.products.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Catalog &amp; Inventory</span>
                <small class="text-muted">{{ $totalProducts }} products &middot; {{ $outOfStockCount }} out of stock</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('shop.categories.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Collections &amp; Categories</span>
                <small class="text-muted">{{ $categoriesCount }} active collections</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('shop.coupons.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Discount Codes</span>
                <small class="text-muted">{{ $activeCouponsCount }} active codes</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
