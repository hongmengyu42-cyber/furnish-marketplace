@php
  $pendingCount = $navPendingOrdersCount ?? 0;
  $trashedCount = $navTrashedProductsCount ?? 0;
  $unreadMessages = $navUnreadMessagesCount ?? 0;
  $lowStock = $navLowStockCount ?? 0;
@endphp

@if($workspace === 'shop')
  <div class="workspace-nav-group">
    <span class="workspace-nav-heading">Operations</span>
    <a href="{{ route('shop.dashboard') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.dashboard') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.dashboard')) aria-current="page" @endif>
      <span>Store Overview</span>
    </a>
    <a href="{{ route('shop.orders.index') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.orders.*') || request()->routeIs('orders.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.orders.*') || request()->routeIs('orders.*')) aria-current="page" @endif>
      <span>Orders</span>
      @if($pendingCount > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $pendingCount }}</span>
      @endif
    </a>
    <a href="{{ route('shop.returns.index') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.returns.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.returns.*')) aria-current="page" @endif>
      <span>Returns</span>
      @if(($navPendingReturnsCount ?? 0) > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $navPendingReturnsCount }}</span>
      @endif
    </a>
    <a href="{{ route('shop.payouts.index') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.payouts.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.payouts.*')) aria-current="page" @endif>
      <span>Payouts &amp; Ledger</span>
      @if(($navReadyPayoutCount ?? 0) > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $navReadyPayoutCount }}</span>
      @endif
    </a>
    <a href="{{ route('shop.products.index') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.products.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.products.*')) aria-current="page" @endif>
      <span>Catalog &amp; Stock</span>
      @if($lowStock > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $lowStock }}</span>
      @endif
    </a>
    <a href="{{ route('products.create', ['portal' => 'shop']) }}"
       class="workspace-nav-link {{ request()->routeIs('products.create') ? 'is-active' : '' }}"
       @if(request()->routeIs('products.create')) aria-current="page" @endif>
      <span>Add Product</span>
    </a>
    <a href="{{ route('shop.profile.edit') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.profile.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.profile.*')) aria-current="page" @endif>
      <span>Shop &amp; Location</span>
    </a>
  </div>

  <div class="workspace-nav-group">
    <span class="workspace-nav-heading">Merchandising</span>
    <a href="{{ route('shop.categories.index') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.categories.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.categories.*')) aria-current="page" @endif>
      <span>Categories</span>
    </a>
    <a href="{{ route('shop.coupons.index') }}"
       class="workspace-nav-link {{ request()->routeIs('shop.coupons.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('shop.coupons.*')) aria-current="page" @endif>
      <span>Coupons &amp; Promos</span>
    </a>
  </div>

  <div class="workspace-nav-footer">
    <a href="{{ route('home') }}" class="workspace-nav-link">
      <span>View Storefront</span>
    </a>
    @if(auth()->user()?->isAdmin())
      <a href="{{ route('admin.dashboard') }}" class="workspace-nav-link">
        <span>Admin Console</span>
      </a>
    @endif
  </div>
@else
  <div class="workspace-nav-group">
    <span class="workspace-nav-heading">Governance</span>
    <a href="{{ route('admin.dashboard') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
      <span>Platform Overview</span>
    </a>
    <a href="{{ route('admin.users.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
      <span>Users &amp; Roles</span>
    </a>
    <a href="{{ route('admin.shops.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.shops.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.shops.*')) aria-current="page" @endif>
      <span>Partner Shops</span>
      @if(($navPendingShopsCount ?? 0) > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $navPendingShopsCount }}</span>
      @endif
    </a>
    <a href="{{ route('admin.applications.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.applications.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.applications.*')) aria-current="page" @endif>
      <span>Merchant Apps</span>
      @if(($navPendingApplicationsCount ?? 0) > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $navPendingApplicationsCount }}</span>
      @endif
    </a>
    <a href="{{ route('admin.customers.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.customers.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.customers.*')) aria-current="page" @endif>
      <span>Customers</span>
    </a>
    <a href="{{ route('admin.subscribers.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.subscribers.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.subscribers.*')) aria-current="page" @endif>
      <span>Subscribers</span>
    </a>
    <a href="{{ route('admin.settings.edit') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>
      <span>Storefront Content</span>
    </a>
  </div>

  <div class="workspace-nav-group">
    <span class="workspace-nav-heading">Moderation</span>
    <a href="{{ route('admin.dashboard') }}#inquiries" class="workspace-nav-link">
      <span>Inquiries</span>
      @if($unreadMessages > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $unreadMessages }}</span>
      @endif
    </a>
    <a href="{{ route('admin.products.trashed') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.products.trashed') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.products.trashed')) aria-current="page" @endif>
      <span>Product Trash</span>
      @if($trashedCount > 0)
        <span class="workspace-nav-pill">{{ $trashedCount }}</span>
      @endif
    </a>
  </div>

  <div class="workspace-nav-group">
    <span class="workspace-nav-heading">Store Oversight</span>
    <a href="{{ route('admin.orders.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.orders.*') || request()->routeIs('orders.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.orders.*') || request()->routeIs('orders.*')) aria-current="page" @endif>
      <span>All Orders</span>
      @if($pendingCount > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $pendingCount }}</span>
      @endif
    </a>
    <a href="{{ route('admin.returns.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.returns.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.returns.*')) aria-current="page" @endif>
      <span>Returns &amp; Disputes</span>
      @if(($navPendingReturnsCount ?? 0) > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $navPendingReturnsCount }}</span>
      @endif
    </a>
    <a href="{{ route('admin.payouts.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.payouts.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.payouts.*')) aria-current="page" @endif>
      <span>Partner Payouts</span>
      @if(($navReadyPayoutCount ?? 0) > 0)
        <span class="workspace-nav-pill workspace-nav-pill-warn">{{ $navReadyPayoutCount }}</span>
      @endif
    </a>
    <a href="{{ route('admin.categories.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif>
      <span>Categories</span>
    </a>
    <a href="{{ route('admin.coupons.index') }}"
       class="workspace-nav-link {{ request()->routeIs('admin.coupons.*') ? 'is-active' : '' }}"
       @if(request()->routeIs('admin.coupons.*')) aria-current="page" @endif>
      <span>Coupons</span>
    </a>
  </div>

  <div class="workspace-nav-footer">
    <a href="{{ route('shop.dashboard') }}" class="workspace-nav-link">
      <span>Open Shop Studio</span>
    </a>
    <a href="{{ route('home') }}" class="workspace-nav-link">
      <span>View Storefront</span>
    </a>
  </div>
@endif
