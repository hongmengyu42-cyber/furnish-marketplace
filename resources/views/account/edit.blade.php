@extends('layouts.app')

@section('title', 'My Account - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <h1 class="display-5 mb-2">My Account</h1>
      <p class="text-muted lead">Manage your profile, saved shipping address, and account security.</p>
    </div>
  </section>

  <section class="pb-lg-8 pb-5">
    <div class="container">
      @if($errors->any())
        <div class="alert alert-danger mb-4">
          <ul class="mb-0">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @if(!$user->hasVerifiedEmail())
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
          <div class="small">
            <strong>Email unverified:</strong> Please verify <strong>{{ $user->email }}</strong> via the link sent to your inbox.
          </div>
          <form method="POST" action="{{ route('verification.send') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-dark btn-sm">Resend Verification Link</button>
          </form>
        </div>
      @endif

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="card border-0 shadow-sm rounded-0">
            <div class="card-body p-4 p-lg-5">
              <h2 class="h5 mb-4">Profile &amp; Default Shipping Address</h2>
              <form method="POST" action="{{ route('account.update') }}">
                @csrf
                @method('PATCH')
                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="account-name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="account-name" name="name" value="{{ old('name', $user->name) }}" required>
                  </div>
                  <div class="col-md-6">
                    <label for="account-email" class="form-label d-flex justify-content-between align-items-center">
                      <span>Email Address</span>
                      <span class="badge {{ $user->hasVerifiedEmail() ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ $user->hasVerifiedEmail() ? 'Verified' : 'Unverified' }}
                      </span>
                    </label>
                    <input type="email" class="form-control" id="account-email" name="email" value="{{ old('email', $user->email) }}" required>
                  </div>
                  <div class="col-md-6">
                    <label for="account-phone" class="form-label">Phone</label>
                    <input type="text" class="form-control" id="account-phone" name="phone" value="{{ old('phone', $user->phone) }}">
                  </div>
                  <div class="col-md-6">
                    <label for="account-country" class="form-label">Country</label>
                    <input type="text" class="form-control" id="account-country" name="shipping_country" value="{{ old('shipping_country', $user->shipping_country) }}">
                  </div>
                  <div class="col-12">
                    <label for="account-address" class="form-label">Street Address</label>
                    <input type="text" class="form-control" id="account-address" name="shipping_address" value="{{ old('shipping_address', $user->shipping_address) }}">
                  </div>
                  <div class="col-md-6">
                    <label for="account-city" class="form-label">City</label>
                    <input type="text" class="form-control" id="account-city" name="shipping_city" value="{{ old('shipping_city', $user->shipping_city) }}">
                  </div>
                  <div class="col-md-6">
                    <label for="account-postal" class="form-label">Postal / ZIP Code</label>
                    <input type="text" class="form-control" id="account-postal" name="shipping_postal_code" value="{{ old('shipping_postal_code', $user->shipping_postal_code) }}">
                  </div>
                </div>
                <div class="mt-4 text-end">
                  <button type="submit" class="btn btn-dark">Save Profile</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-body p-4 p-lg-5">
              <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h5 mb-0">{{ $user->hasPassword() ? 'Change Password' : 'Set Local Password' }}</h2>
                @if($user->google_id)
                  <span class="badge bg-success">Google Linked</span>
                @endif
              </div>
              <form method="POST" action="{{ route('account.password') }}">
                @csrf
                @method('PATCH')
                @if($user->hasPassword())
                  <div class="mb-3">
                    <label for="current-password" class="form-label">Current Password</label>
                    <input type="password" class="form-control" id="current-password" name="current_password" required>
                  </div>
                @else
                  <p class="small text-muted mb-3">You signed in using Google. Add a password if you also want to sign in with email and password.</p>
                @endif
                <div class="mb-3">
                  <label for="new-password" class="form-label">New Password</label>
                  <input type="password" class="form-control" id="new-password" name="password" minlength="8" required>
                </div>
                <div class="mb-4">
                  <label for="confirm-password" class="form-label">Confirm New Password</label>
                  <input type="password" class="form-control" id="confirm-password" name="password_confirmation" minlength="8" required>
                </div>
                <div class="d-grid">
                  <button type="submit" class="btn btn-outline-dark">{{ $user->hasPassword() ? 'Update Password' : 'Save Password' }}</button>
                </div>
              </form>
            </div>
          </div>

          <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-body p-4">
              <fieldset>
                <legend class="h6 text-uppercase text-muted mb-3">Appearance Theme</legend>
                <div class="d-grid gap-2">
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="appearance_scheme" id="scheme-system" value="system" checked>
                    <label class="form-check-label" for="scheme-system">
                      System default <span class="text-muted small">(<span id="system-scheme-status">auto</span>)</span>
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="appearance_scheme" id="scheme-light" value="light">
                    <label class="form-check-label" for="scheme-light">Light</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="appearance_scheme" id="scheme-dark" value="dark">
                    <label class="form-check-label" for="scheme-dark">Dark</label>
                  </div>
                </div>
              </fieldset>
            </div>
          </div>

          <div class="card border-0 shadow-sm rounded-0">
            <div class="card-body p-4">
              <h2 class="h6 text-uppercase text-muted mb-3">Quick Links</h2>
              <div class="d-grid gap-2">
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">View My Orders</a>
                <a href="{{ route('wishlist.index') }}" class="btn btn-outline-secondary">View My Wishlist</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
