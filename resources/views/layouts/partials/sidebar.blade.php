<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasExample" aria-labelledby="offcanvasExampleLabel">
  <div class="offcanvas-header px-4">
    <span id="offcanvasExampleLabel">@include('layouts.partials.brand')</span>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body px-4">
    <div class="navbar-custom border-0 bg-transparent">
      <div class="small text-uppercase text-muted fw-semibold mb-2" style="letter-spacing: 0.08em;">Storefront</div>
      <ul class="navbar-nav mb-4">
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" aria-current="page" href="{{ route('home') }}">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">Products</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('shops.*') ? 'active' : '' }}" href="{{ route('shops.index') }}">Showrooms</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('orders.track*') ? 'active' : '' }}" href="{{ route('orders.track') }}">Track Order</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('sell.*') ? 'active' : '' }}" href="{{ route('sell.index') }}">Sell on Furnish</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About us</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('testimonials') ? 'active' : '' }}" href="{{ route('testimonials') }}">Testimonials</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('cart.*') ? 'active' : '' }}" href="{{ route('cart.index') }}">Cart ({{ $cartCount ?? 0 }})</a>
        </li>
      </ul>

      @auth
        <div class="small text-uppercase text-muted fw-semibold mb-2" style="letter-spacing: 0.08em;">Account</div>
        <ul class="navbar-nav mb-4">
          <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">My Orders</a>
          </li>
          @if(auth()->user()->isCustomer())
            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('wishlist.*') ? 'active' : '' }}" href="{{ route('wishlist.index') }}">Wishlist</a>
            </li>
          @endif
          <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('account.*') ? 'active' : '' }}" href="{{ route('account.edit') }}">Account Settings</a>
          </li>
        </ul>

        @if(auth()->user()->canManageShop())
          <div class="small text-uppercase text-muted fw-semibold mb-2" style="letter-spacing: 0.08em;">Workspaces</div>
          <ul class="navbar-nav mb-0">
            <li class="nav-item">
              <a class="nav-link" href="{{ route('shop.dashboard') }}">Shop Studio</a>
            </li>
            @if(auth()->user()->isAdmin())
              <li class="nav-item">
                <a class="nav-link" href="{{ route('admin.dashboard') }}">Admin Console</a>
              </li>
            @endif
          </ul>
        @endif
      @endauth
    </div>
  </div>
</div>
