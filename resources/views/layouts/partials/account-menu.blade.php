@php
  $portalContext = $portalContext ?? 'storefront';
  $navUser = auth()->user();
  $nameParts = preg_split('/\s+/u', trim((string) $navUser->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
  $firstChar = isset($nameParts[0]) ? mb_strtoupper(mb_substr($nameParts[0], 0, 1)) : '';
  $lastChar = count($nameParts) > 1 ? mb_strtoupper(mb_substr($nameParts[count($nameParts) - 1], 0, 1)) : '';
  $userInitials = $lastChar !== ''
      ? $firstChar.$lastChar
      : ($firstChar !== '' ? mb_strtoupper(mb_substr($nameParts[0], 0, 2)) : 'U');
@endphp

<div class="navbar-account-wrap">
  <button type="button"
          id="account-menu-trigger"
          class="btn btn-outline-primary navbar-action-btn navbar-account-trigger rounded-2 border d-inline-flex align-items-center gap-2"
          aria-haspopup="menu"
          aria-expanded="false"
          aria-label="Account menu for {{ $navUser->name }}"
          commandfor="account-menu"
          command="toggle-popover">
    <span class="navbar-account-avatar" aria-hidden="true">{{ $userInitials }}</span>
    <span class="navbar-account-name d-none d-sm-inline">{{ $navUser->name }}</span>
    @if($navUser->isAdmin() || $navUser->isShopOwner())
      <span class="navbar-role-chip navbar-role-chip-{{ $navUser->isAdmin() ? 'admin' : 'owner' }} d-none d-md-inline-flex">
        {{ $navUser->roleLabel() }}
      </span>
    @endif
    <svg class="navbar-account-caret" width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M4 6l4 4 4-4"/>
    </svg>
  </button>
  <div id="account-menu" popover="auto" class="account-menu-popover">
    <div class="account-menu-header">
      <div class="account-menu-header-top">
        <span class="account-menu-user-name">{{ $navUser->name }}</span>
        @if($navUser->isAdmin() || $navUser->isShopOwner())
          <span class="navbar-role-chip navbar-role-chip-{{ $navUser->isAdmin() ? 'admin' : 'owner' }}">
            {{ $navUser->roleLabel() }}
          </span>
        @endif
      </div>
      <div class="account-menu-user-email">{{ $navUser->email }}</div>
    </div>
    <hr class="account-menu-divider">
    <div focusgroup="menu nomemory" aria-labelledby="account-menu-trigger" class="account-menu-list">
      @if($navUser->isAdmin() && $portalContext !== 'admin')
        <a href="{{ route('admin.dashboard') }}" class="account-menu-item {{ request()->routeIs('admin.*') ? 'is-current' : '' }}">
          <span>Admin Console</span>
          <span class="account-menu-hint" aria-hidden="true">Platform</span>
        </a>
      @endif
      @if($navUser->canManageShop() && $portalContext !== 'shop')
        <a href="{{ route('shop.dashboard') }}" class="account-menu-item {{ request()->routeIs('shop.*') ? 'is-current' : '' }}">
          <span>Shop Studio</span>
          <span class="account-menu-hint" aria-hidden="true">Store</span>
        </a>
      @endif
      @if($portalContext !== 'storefront')
        <a href="{{ route('home') }}" class="account-menu-item">
          <span>View Storefront</span>
        </a>
      @endif
      @if($navUser->isCustomer() || $portalContext === 'storefront')
        <a href="{{ route('orders.index') }}" class="account-menu-item {{ request()->routeIs('orders.*') ? 'is-current' : '' }}">
          <span>{{ $navUser->canManageShop() ? 'Orders Queue' : 'My Orders' }}</span>
        </a>
        @if($navUser->isCustomer())
          <a href="{{ route('wishlist.index') }}" class="account-menu-item {{ request()->routeIs('wishlist.*') ? 'is-current' : '' }}">
            <span>Wishlist</span>
          </a>
          <a href="{{ route('sell.index') }}" class="account-menu-item {{ request()->routeIs('sell.*') ? 'is-current' : '' }}">
            <span>Sell on Furnish</span>
          </a>
        @endif
      @endif
      <a href="{{ route('account.edit') }}" class="account-menu-item {{ request()->routeIs('account.*') ? 'is-current' : '' }}">
        <span>Account Settings</span>
      </a>
      <hr class="account-menu-divider">
      <form action="{{ route('logout') }}" method="POST" role="none" class="account-menu-logout-form">
        @csrf
        <button type="submit" class="account-menu-item account-menu-item-danger">
          <span>Log out</span>
        </button>
      </form>
    </div>
  </div>
</div>
