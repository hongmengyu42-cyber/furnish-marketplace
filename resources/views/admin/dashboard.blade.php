@extends('layouts.admin')

@section('title', 'Admin Console - Furnish')
@section('workspace_section', 'Platform Overview')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">System Governance</span>
      <h1 class="h3 fw-semibold mb-1">Platform Overview</h1>
      <p class="text-muted mb-0">Accounts &amp; roles, store oversight, catalog moderation, and support inquiries.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Manage Roles</a>
      <a href="{{ route('shop.dashboard') }}" class="btn btn-primary btn-sm rounded-2">Open Shop Studio</a>
    </div>
  </div>

  <div class="admin-kpi-grid mb-4">
    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Platform Accounts</span>
          <span class="fs-3 fw-bold lh-1">{{ $totalUsers }}</span>
        </div>
        <div class="small text-muted border-top pt-2">
          <strong class="text-body-emphasis">{{ $verifiedShopsCount }}/{{ $totalShopsCount }}</strong> shops verified
          &middot;
          <strong class="text-body-emphasis">{{ $totalCustomers }}</strong> customers
        </div>
      </div>
    </div>

    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Gross Store Revenue</span>
          <span class="fs-3 fw-bold lh-1">${{ number_format($totalRevenue, 2) }}</span>
        </div>
        <div class="small text-muted border-top pt-2">
          Paid: <strong class="text-body-emphasis">${{ number_format($paidRevenue, 2) }}</strong>
          &middot;
          Orders: <strong class="text-body-emphasis">{{ $totalOrders }}</strong>
        </div>
      </div>
    </div>

    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Catalog &amp; Archive</span>
          <span class="fs-3 fw-bold lh-1">{{ $totalProducts }}</span>
        </div>
        <div class="small text-muted border-top pt-2 d-flex justify-content-between align-items-center">
          <span><strong class="{{ $outOfStockCount > 0 ? 'text-danger' : 'text-body-emphasis' }}">{{ $outOfStockCount }}</strong> out of stock &middot; {{ $trashedProductsCount }} trashed</span>
          <a href="{{ route('admin.products.trashed') }}" class="fw-semibold text-decoration-none">Trash &rarr;</a>
        </div>
      </div>
    </div>

    <div class="card rounded-3 h-100">
      <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
        <div>
          <span class="text-muted text-uppercase small fw-semibold d-block mb-1">Communications</span>
          <span class="fs-3 fw-bold lh-1">{{ $unreadMessagesCount }}</span>
        </div>
        <div class="small text-muted border-top pt-2">
          Unread inquiries &middot;
          <strong class="text-body-emphasis">{{ $subscriberCount }}</strong> subscribers
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card rounded-3 mb-4">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 id="recent-orders-heading" class="h5 fw-semibold mb-0">Recent Platform Orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="small fw-semibold text-decoration-none">View All Orders &rarr;</a>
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
              <p class="fw-semibold mb-1">No orders placed yet</p>
              <p class="text-muted small mb-0">Customer orders and fulfillment updates will appear here.</p>
            </div>
          @else
            <div tabindex="0" role="region" aria-labelledby="recent-orders-heading" class="table-responsive">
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
                        <span class="badge text-uppercase {{ $order->status === \App\Models\Order::STATUS_DELIVERED ? 'bg-success' : ($order->status === \App\Models\Order::STATUS_CANCELLED ? 'bg-danger' : ($order->status === \App\Models\Order::STATUS_PENDING ? 'admin-badge-warn' : 'bg-secondary')) }}">
                          {{ $order->status }}
                        </span>
                      </td>
                      <td class="text-end fw-semibold">${{ number_format($order->total, 2) }}</td>
                      <td class="text-end">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm rounded-2">Inspect</a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>

      <div class="card rounded-3" id="inquiries">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-semibold mb-0">Customer Inquiries</h2>
            @if($unreadMessagesCount > 0)
              <span class="badge bg-danger">{{ $unreadMessagesCount }} Unread</span>
            @else
              <span class="badge bg-body-secondary text-body border">Inbox clear</span>
            @endif
          </div>
          @if($recentMessages->isEmpty())
            <div class="text-center py-4 border-top">
              <p class="text-muted small mb-0">No contact inquiries received yet.</p>
            </div>
          @else
            <div class="list-group list-group-flush">
              @foreach($recentMessages as $msg)
                <div class="list-group-item px-0 py-3">
                  <div class="d-flex justify-content-between align-items-start gap-3">
                    <div>
                      <div class="d-flex flex-wrap align-items-center gap-2">
                        <strong>{{ $msg->name }}</strong>
                        <span class="text-muted small">{{ $msg->email }}</span>
                        <span class="text-muted small">&middot; {{ $msg->created_at?->diffForHumans() }}</span>
                        @if(!$msg->is_read)
                          <span class="badge bg-primary">New</span>
                        @endif
                      </div>
                      @if($msg->subject)
                        <div class="fw-semibold small mt-1">{{ $msg->subject }}</div>
                      @endif
                      <p class="text-muted small mb-0 mt-1">{{ \Illuminate\Support\Str::limit($msg->message, 150) }}</p>
                    </div>
                    @if(!$msg->is_read)
                      <form action="{{ route('admin.messages.read', $msg) }}" method="POST" class="m-0 flex-shrink-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline-secondary btn-sm rounded-2">Mark Read</button>
                      </form>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card rounded-3 mb-4">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-semibold mb-0">Low Stock Escalations</h2>
            <span class="badge {{ $lowStockProducts->isNotEmpty() ? 'admin-badge-warn' : 'bg-body-secondary text-body border' }}">
              &le; 5 units ({{ $lowStockProducts->count() }})
            </span>
          </div>
          @if($lowStockProducts->isEmpty())
            <div class="text-center py-4 border-top">
              <p class="text-muted small mb-0">All catalog items are above the low-stock threshold.</p>
            </div>
          @else
            <ul class="list-group list-group-flush">
              @foreach($lowStockProducts as $lowProduct)
                @php($minStock = $lowProduct->hasActiveVariants() ? (int) $lowProduct->activeVariants->min('stock') : $lowProduct->stock)
                <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                  <div class="text-truncate">
                    <a href="{{ route('products.edit', [$lowProduct, 'portal' => 'admin']) }}" class="fw-semibold text-body-emphasis text-decoration-none d-block text-truncate">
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
                      {{ $minStock }} left{{ $lowProduct->hasActiveVariants() ? ' (min)' : '' }}
                    </span>
                    <a href="{{ route('products.edit', [$lowProduct, 'portal' => 'admin']) }}" class="btn btn-outline-secondary btn-sm rounded-2">Edit</a>
                  </div>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>

      <div class="card rounded-3">
        <div class="card-body p-4">
          <h2 class="h5 fw-semibold mb-3">Governance Shortcuts</h2>
          <div class="list-group list-group-flush">
            <a href="{{ route('admin.shops.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Partner Shops &amp; Locations</span>
                <small class="text-muted">{{ $verifiedShopsCount }} verified &middot; {{ $pendingShopsCount }} pending review</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Users &amp; Role Assignment</span>
                <small class="text-muted">{{ $adminCount }} admin &middot; {{ $shopOwnerCount }} shop owners &middot; {{ $totalCustomers }} customers</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('admin.customers.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Customer Directory</span>
                <small class="text-muted">{{ $totalCustomers }} registered shoppers</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('admin.products.trashed') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Deleted Products Trash</span>
                <small class="text-muted">{{ $trashedProductsCount }} archived {{ \Illuminate\Support\Str::plural('item', $trashedProductsCount) }}</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('admin.categories.index') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Catalog Categories</span>
                <small class="text-muted">{{ $categoriesCount }} active collections</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold d-block text-body-emphasis">Footer &amp; Store Contact</span>
                <small class="text-muted">Manage headline, email, socials, and copyright</small>
              </div>
              <span class="text-muted" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
