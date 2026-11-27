@extends('layouts.app')

@section('title', 'Shopping Cart - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <h1 class="display-5 mb-3">Shopping Cart</h1>
          <p class="text-muted lead">Review your selected furniture items before proceeding to checkout.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="pb-lg-8 pb-5">
    <div class="container">
      @if($items->isEmpty())
        <div class="card border-0 shadow-sm rounded-0">
          <div class="card-body p-5 text-center">
            <i class="bi bi-bag display-4 text-muted mb-3 d-block"></i>
            <h2 class="h4 mb-2">Your cart is empty</h2>
            <p class="text-muted mb-4">Looks like you haven't added any furniture pieces yet.</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary">Browse Products</a>
          </div>
        </div>
      @else
        <div class="row g-4">
          <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-0">
              <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                  <h2 class="h5 mb-0">Cart Items ({{ $items->sum('quantity') }})</h2>
                  <form action="{{ route('cart.clear') }}" method="POST" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Clear Cart</button>
                  </form>
                </div>

                <div class="table-responsive">
                  <table class="table align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Product</th>
                        <th style="width: 110px;">Price</th>
                        <th style="width: 170px;">Quantity</th>
                        <th style="width: 110px;" class="text-end">Subtotal</th>
                        <th style="width: 60px;"></th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($items as $item)
                        @php($product = $item['product'])
                        @php($variant = $item['variant'] ?? null)
                        <tr>
                          <td>
                            <div class="d-flex align-items-center gap-3">
                              <img src="{{ $product->image_url ?: asset('assets/images/product-img-1.jpg') }}"
                                   alt="{{ $product->name }}"
                                   class="border"
                                   style="width: 64px; height: 64px; object-fit: cover;">
                              <div>
                                <h3 class="h6 mb-1">
                                  <a href="{{ route('products.show', $product) }}" class="text-body-emphasis text-decoration-none">
                                    {{ $product->name }}
                                  </a>
                                </h3>
                                @if($variant)
                                  <span class="badge bg-body-secondary text-body border me-1">{{ $variant->label() }}</span>
                                @endif
                                @if($product->shop)
                                  <span class="small text-muted d-block">Sold by {{ $product->shop->name }} ({{ $product->shop->city }})</span>
                                @endif
                                <span class="text-muted small">Unit price: ${{ number_format($item['unit_price'], 2) }}</span>
                              </div>
                            </div>
                          </td>
                          <td>${{ number_format($item['unit_price'], 2) }}</td>
                          <td>
                            <form action="{{ route('cart.update', $product) }}" method="POST" class="d-flex align-items-center gap-2 m-0">
                              @csrf
                              @method('PATCH')
                              @if($variant)
                                <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                              @endif
                              <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="0" max="99" class="form-control form-control-sm" style="width: 70px;">
                              <button type="submit" class="btn btn-outline-secondary btn-sm">Update</button>
                            </form>
                          </td>
                          <td class="text-end fw-semibold">${{ number_format($item['line_total'], 2) }}</td>
                          <td class="text-end">
                            <form action="{{ route('cart.remove', $product) }}" method="POST" class="m-0">
                              @csrf
                              @method('DELETE')
                              @if($variant)
                                <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                              @endif
                              <button type="submit" class="btn btn-link text-danger p-0" title="Remove item" aria-label="Remove {{ $product->name }}">
                                <i class="bi bi-trash"></i>
                              </button>
                            </form>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="mt-3">
              <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Continue Shopping
              </a>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-0">
              <div class="card-body p-4">
                <h2 class="h5 mb-4">Order Summary</h2>
                <div class="mb-3">
                  @if(!empty($summary['coupon_code']))
                    <div class="d-flex justify-content-between align-items-center bg-body-tertiary border px-3 py-2 mb-2">
                      <span class="small">Coupon <strong>{{ $summary['coupon_code'] }}</strong> applied</span>
                      <form action="{{ route('cart.coupon.remove') }}" method="POST" class="m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link text-danger btn-sm p-0">Remove</button>
                      </form>
                    </div>
                  @else
                    <form action="{{ route('cart.coupon.apply') }}" method="POST" class="d-flex gap-2">
                      @csrf
                      <input type="text" name="coupon_code" class="form-control form-control-sm" placeholder="Promo code (e.g. WELCOME10)" required>
                      <button type="submit" class="btn btn-outline-dark btn-sm">Apply</button>
                    </form>
                  @endif
                </div>
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted">Subtotal</span>
                  <span>${{ number_format($summary['subtotal'], 2) }}</span>
                </div>
                @if(($summary['discount_amount'] ?? 0) > 0)
                  <div class="d-flex justify-content-between mb-2 text-success">
                    <span>Discount ({{ $summary['coupon_code'] }})</span>
                    <span>-${{ number_format($summary['discount_amount'], 2) }}</span>
                  </div>
                @endif
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted">Estimated Shipping</span>
                  <span>{{ $summary['shipping_cost'] == 0 ? 'Free' : '$' . number_format($summary['shipping_cost'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                  <span class="text-muted">Estimated Tax (8%)</span>
                  <span>${{ number_format($summary['tax_amount'], 2) }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-4">
                  <span class="fw-bold h5 mb-0">Total</span>
                  <span class="fw-bold h5 mb-0">${{ number_format($summary['total'], 2) }}</span>
                </div>
                @if($summary['subtotal'] < 150)
                  <p class="small text-muted mb-3">
                    Add ${{ number_format(150 - $summary['subtotal'], 2) }} more to qualify for free standard delivery!
                  </p>
                @endif
                <div class="d-grid">
                  <a href="{{ route('checkout.index') }}" class="btn btn-dark btn-lg">Proceed to Checkout</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
