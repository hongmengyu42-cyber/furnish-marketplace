<nav class="navbar navbar-expand-lg shadow-sm px-4 py-3 navbar-custom">
  <div class="container-fluid px-0">
    @include('layouts.partials.brand')

    <div class="mx-auto d-lg-block d-none">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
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
          <a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About us</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('testimonials') ? 'active' : '' }}" href="{{ route('testimonials') }}">Testimonials</a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a>
        </li>
      </ul>
    </div>

    <div class="d-flex align-items-center gap-2 navbar-actions">
       @include('layouts.partials.theme-toggle')
       <a href="{{ route('cart.index') }}" class="btn btn-outline-primary navbar-action-btn position-relative rounded-2 border d-inline-flex align-items-center gap-2" aria-label="Shopping Cart">
         <i class="bi bi-bag" aria-hidden="true"></i>
         <span class="d-none d-sm-inline">Cart</span>
         @if(($cartCount ?? 0) > 0)
           <span class="badge rounded-pill bg-primary">{{ $cartCount }}</span>
         @endif
       </a>
       @guest
         <a class="btn btn-outline-primary navbar-action-btn rounded-2 border" href="{{ route('register') }}">Register</a>
         <a class="btn btn-outline-primary navbar-action-btn rounded-2 border" href="{{ route('login') }}">Login</a>
       @endguest
       @auth
         @include('layouts.partials.account-menu', ['portalContext' => 'storefront'])
       @endauth
       <button type="button"
               class="btn btn-outline-primary navbar-action-btn navbar-icon-btn rounded-2 border d-inline-flex align-items-center justify-content-center"
               data-bs-toggle="offcanvas"
               data-bs-target="#offcanvasExample"
               aria-controls="offcanvasExample"
               aria-label="Open navigation menu">
         <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
           <path d="M2.5 4h11M2.5 8h11M2.5 12h11"/>
         </svg>
       </button>
    </div>
  </div>
</nav>
