@extends('layouts.app')

@section('title', 'Checkout - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <h1 class="display-5 mb-3">Checkout</h1>
          <p class="text-muted lead">Review delivery or showroom pickup per studio and complete your order.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="pb-lg-8 pb-5">
    <div class="container">
      @php
        $pickupOnlyInitial = collect($selectedShopShipping)->isNotEmpty()
            && collect($selectedShopShipping)->every(fn ($m) => $m === \App\Models\Order::SHIPPING_PICKUP);
        $singleGroupKey = $shopGroups->count() === 1 ? $shopGroups->keys()->first() : null;
        $initialMethod = $shopGroups->count() === 1
            ? ($selectedShopShipping[$singleGroupKey] ?? \App\Models\Order::SHIPPING_STANDARD)
            : (collect($selectedShopShipping)->unique()->count() === 1
                ? collect($selectedShopShipping)->first()
                : \App\Models\Order::SHIPPING_MIXED);
        $initialPickupShopId = old('pickup_shop_id') ?: ($pickupShops->first()?->id ?? '');
      @endphp

      <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form">
        @csrf
        <input type="hidden" name="shipping_method" id="top_shipping_method" value="{{ $initialMethod }}">
        @if($initialPickupShopId !== '')
          <input type="hidden" name="pickup_shop_id" id="top_pickup_shop_id" value="{{ $initialPickupShopId }}">
        @endif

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
          <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
              <div class="card-body p-4 p-lg-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h2 class="h5 mb-0">Fulfillment by Studio</h2>
                  @if($shopGroups->count() > 1)
                    <span class="badge bg-body-secondary text-body border">{{ $shopGroups->count() }} Partner Studios</span>
                  @endif
                </div>

                @if($shopGroups->count() > 1)
                  <div class="alert alert-light border small mb-4">
                    Your cart contains pieces from <strong>{{ $shopGroups->count() }} studios</strong>. Choose courier delivery or local showroom pickup independently for each studio.
                  </div>
                @endif

                <div class="d-grid gap-4">
                  @foreach($shopGroups as $groupKey => $group)
                    @php
                      $studio = $group['shop'];
                      $chosenForGroup = $selectedShopShipping[$groupKey] ?? \App\Models\Order::SHIPPING_STANDARD;
                    @endphp
                    <div class="border rounded-3 p-3 p-md-4 bg-body-tertiary" data-studio-group="{{ $groupKey }}">
                      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                          <div class="d-flex flex-wrap align-items-center gap-2">
                            <strong class="h6 mb-0">{{ $group['shop_name'] }}</strong>
                            @if($studio)
                              <span class="badge bg-body-secondary text-body border">{{ $studio->shortLocation() }}</span>
                            @endif
                            <span class="badge {{ $group['pickup_available'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                              {{ $group['pickup_available'] ? 'Showroom Pickup Ready' : 'Delivery Only' }}
                            </span>
                          </div>
                          <small class="text-muted d-block mt-1">
                            {{ $group['item_count'] }} {{ \Illuminate\Support\Str::plural('piece', $group['item_count']) }} &middot; Studio subtotal: ${{ number_format($group['subtotal'], 2) }}
                          </small>
                        </div>
                      </div>

                      <div class="d-grid gap-2">
                        @foreach($group['shipping_options'] as $methodKey => $option)
                          <div class="form-check bg-body border rounded-2 p-3 mb-0">
                            <input class="form-check-input shop-shipping-option"
                                   type="radio"
                                   name="shop_shipping[{{ $groupKey }}]"
                                   id="shipping_{{ $groupKey }}_{{ $methodKey }}"
                                   value="{{ $methodKey }}"
                                   data-group="{{ $groupKey }}"
                                   data-shop-id="{{ $studio?->id ?? '' }}"
                                   data-shop-city="{{ mb_strtolower((string) ($studio?->city ?? '')) }}"
                                   data-base-cost="{{ $option['base_cost'] ?? $option['cost'] }}"
                                   data-interprovince-surcharge="{{ ($methodKey !== \App\Models\Order::SHIPPING_PICKUP && $studio) ? (float) $studio->interprovince_surcharge : 0 }}"
                                   data-cost="{{ $option['cost'] }}"
                                   {{ $chosenForGroup === $methodKey ? 'checked' : '' }}
                                   required>
                            <label class="form-check-label d-flex justify-content-between align-items-center w-100 gap-2" for="shipping_{{ $groupKey }}_{{ $methodKey }}">
                              <span>
                                <strong class="d-block">{{ $option['label'] }}</strong>
                                <small class="text-muted">{{ $option['description'] }}</small>
                              </span>
                              <span class="fw-semibold text-nowrap option-cost-label" id="cost_label_{{ $groupKey }}_{{ $methodKey }}">
                                {{ $option['cost'] == 0 ? 'Free' : '$' . number_format($option['cost'], 2) }}
                              </span>
                            </label>
                          </div>
                        @endforeach
                      </div>

                      @if(!$group['pickup_available'])
                        <small class="text-muted d-block mt-2">
                          <i class="bi bi-truck me-1"></i>
                          {{ $studio ? "{$studio->name} ships directly from {$studio->shortLocation()} and does not offer walk-in showroom pickup." : 'Direct warehouse items ship via courier delivery only.' }}
                        </small>
                      @endif
                    </div>
                  @endforeach
                </div>
              </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3 mb-4">
              <div class="card-body p-4 p-lg-5">
                <h2 class="h5 mb-3">Contact &amp; Delivery Address</h2>

                <div id="pickup-address-notice" class="alert alert-info small mb-3 {{ $pickupOnlyInitial ? '' : 'd-none' }}">
                  All items in your order are scheduled for <strong>Showroom Pickup</strong>. Delivery street fields below are optional for your contact receipt.
                </div>

                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="customer_name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="customer_name" name="customer_name"
                           value="{{ old('customer_name', auth()->user()?->name) }}" required>
                  </div>
                  <div class="col-md-6">
                    <label for="customer_email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="customer_email" name="customer_email"
                           value="{{ old('customer_email', auth()->user()?->email) }}" required>
                  </div>
                  <div class="col-md-6">
                    <label for="customer_phone" class="form-label">Phone Number</label>
                    <input type="text" class="form-control" id="customer_phone" name="customer_phone"
                           value="{{ old('customer_phone', auth()->user()?->phone) }}" placeholder="+855 23 880 1200" required>
                  </div>
                  <div class="col-md-6">
                    <label for="shipping_country" class="form-label">Country</label>
                    <input type="text" class="form-control delivery-address-input" id="shipping_country" name="shipping_country"
                           value="{{ old('shipping_country', auth()->user()?->shipping_country ?: 'Cambodia') }}"
                           {{ $pickupOnlyInitial ? '' : 'required' }}>
                  </div>
                  <div class="col-12">
                    <label for="shipping_address" class="form-label">Street Address</label>
                    <input type="text" class="form-control delivery-address-input" id="shipping_address" name="shipping_address"
                           value="{{ old('shipping_address', auth()->user()?->shipping_address) }}" placeholder="123 Furniture Ave, Apt 4B"
                           {{ $pickupOnlyInitial ? '' : 'required' }}>
                  </div>
                  <div class="col-md-6">
                    <label for="shipping_city" class="form-label">City</label>
                    <input type="text" class="form-control delivery-address-input" id="shipping_city" name="shipping_city"
                           value="{{ old('shipping_city', auth()->user()?->shipping_city) }}"
                           {{ $pickupOnlyInitial ? '' : 'required' }}>
                  </div>
                  <div class="col-md-6">
                    <label for="shipping_postal_code" class="form-label">Postal / ZIP Code</label>
                    <input type="text" class="form-control delivery-address-input" id="shipping_postal_code" name="shipping_postal_code"
                           value="{{ old('shipping_postal_code', auth()->user()?->shipping_postal_code) }}"
                           {{ $pickupOnlyInitial ? '' : 'required' }}>
                  </div>
                  <div class="col-12">
                    <label for="notes" class="form-label">Order Notes (Optional)</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Delivery or showroom pickup notes...">{{ old('notes') }}</textarea>
                  </div>
                </div>
              </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3">
              <div class="card-body p-4 p-lg-5">
                <h2 class="h5 mb-3">Payment Method</h2>
                @php($selectedPayment = old('payment_method', \App\Models\Order::PAYMENT_METHOD_COD))
                <div class="form-check border rounded-2 p-3 mb-2">
                  <input class="form-check-input" type="radio" name="payment_method" id="payment_cod"
                         value="{{ \App\Models\Order::PAYMENT_METHOD_COD }}"
                         {{ $selectedPayment === \App\Models\Order::PAYMENT_METHOD_COD ? 'checked' : '' }} required>
                  <label class="form-check-label w-100" for="payment_cod">
                    <strong class="d-block">Cash on Delivery / Showroom Collection</strong>
                    <small class="text-muted">Pay when your furniture arrives or upon pickup inspection.</small>
                  </label>
                </div>
                <div class="form-check border rounded-2 p-3">
                  <input class="form-check-input" type="radio" name="payment_method" id="payment_card"
                         value="{{ \App\Models\Order::PAYMENT_METHOD_CARD }}"
                         {{ $selectedPayment === \App\Models\Order::PAYMENT_METHOD_CARD ? 'checked' : '' }} required>
                  <label class="form-check-label w-100" for="payment_card">
                    <strong class="d-block">Credit / Debit Card</strong>
                    <small class="text-muted">
                      {{ config('services.stripe.secret') ? 'Secure payment via Stripe Checkout.' : 'Simulated instant card authorization (demo mode).' }}
                    </small>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3">
              <div class="card-body p-4 p-lg-5">
                <h2 class="h5 mb-4">Order Summary</h2>
                <ul class="list-group list-group-flush mb-4">
                  @foreach($items as $item)
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                      <div>
                        <span class="fw-semibold">{{ $item['product']->name }}</span>
                        @if(!empty($item['variant']))
                          <small class="d-block text-muted">Option: {{ $item['variant']->label() }}</small>
                        @endif
                        @if($item['product']->shop)
                          <small class="d-block text-muted">{{ $item['product']->shop->name }} &middot; {{ $item['product']->shop->city }}</small>
                        @endif
                        <small class="d-block text-muted">Qty: {{ $item['quantity'] }} &times; ${{ number_format($item['unit_price'], 2) }}</small>
                      </div>
                      <span>${{ number_format($item['line_total'], 2) }}</span>
                    </li>
                  @endforeach
                </ul>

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
                  <span class="text-muted">Total Shipping</span>
                  <span id="checkout-shipping">{{ $summary['shipping_cost'] == 0 ? 'Free' : '$' . number_format($summary['shipping_cost'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                  <span class="text-muted">Tax (8%)</span>
                  <span>${{ number_format($summary['tax_amount'], 2) }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-4">
                  <span class="fw-bold h5 mb-0">Total</span>
                  <span class="fw-bold h5 mb-0" id="checkout-total">${{ number_format($summary['total'], 2) }}</span>
                </div>

                <div class="d-grid gap-2">
                  <button type="submit" class="btn btn-dark btn-lg">Place Order</button>
                  <a href="{{ route('cart.index') }}" class="btn btn-outline-secondary">Back to Cart</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const discountedSubtotal = {{ json_encode(max(0, $summary['subtotal'] - ($summary['discount_amount'] ?? 0))) }};
  const tax = {{ json_encode($summary['tax_amount']) }};
  const shippingEl = document.getElementById('checkout-shipping');
  const totalEl = document.getElementById('checkout-total');
  const topMethodInput = document.getElementById('top_shipping_method');
  const topPickupInput = document.getElementById('top_pickup_shop_id');
  const pickupNotice = document.getElementById('pickup-address-notice');
  const addressInputs = document.querySelectorAll('.delivery-address-input');
  const cityInput = document.getElementById('shipping_city');

  function effectiveOptionCost(radio) {
    const baseCost = parseFloat(radio.dataset.baseCost || radio.dataset.cost || '0');
    const surcharge = parseFloat(radio.dataset.interprovinceSurcharge || '0');
    const shopCity = (radio.dataset.shopCity || '').trim().toLowerCase();
    const destCity = cityInput ? cityInput.value.trim().toLowerCase() : '';
    const applySurcharge = surcharge > 0 && shopCity !== '' && destCity !== '' && destCity !== shopCity;
    return baseCost + (applySurcharge ? surcharge : 0);
  }

  function syncCheckoutTotals() {
    document.querySelectorAll('.shop-shipping-option').forEach(function (radio) {
      const cost = effectiveOptionCost(radio);
      radio.dataset.cost = cost.toFixed(2);
      const labelEl = document.getElementById('cost_label_' + radio.dataset.group + '_' + radio.value);
      if (labelEl) {
        labelEl.textContent = cost === 0 ? 'Free' : '$' + cost.toFixed(2);
      }
    });

    const checkedRadios = Array.from(document.querySelectorAll('.shop-shipping-option:checked'));
    if (checkedRadios.length === 0) return;

    let totalShipping = 0;
    const methods = [];
    let firstPickupShopId = '';

    checkedRadios.forEach(function (radio) {
      totalShipping += parseFloat(radio.dataset.cost || '0');
      methods.push(radio.value);
      if (radio.value === 'pickup' && firstPickupShopId === '' && radio.dataset.shopId) {
        firstPickupShopId = radio.dataset.shopId;
      }
    });

    shippingEl.textContent = totalShipping === 0 ? 'Free' : '$' + totalShipping.toFixed(2);
    totalEl.textContent = '$' + (discountedSubtotal + tax + totalShipping).toFixed(2);

    const uniqueMethods = Array.from(new Set(methods));
    if (topMethodInput) {
      topMethodInput.value = uniqueMethods.length === 1 ? uniqueMethods[0] : 'mixed';
    }
    if (topPickupInput && firstPickupShopId !== '') {
      topPickupInput.value = firstPickupShopId;
    }

    const pickupOnly = uniqueMethods.length === 1 && uniqueMethods[0] === 'pickup';
    if (pickupNotice) {
      pickupNotice.classList.toggle('d-none', !pickupOnly);
    }
    addressInputs.forEach(function (input) {
      input.required = !pickupOnly;
    });
  }

  document.querySelectorAll('.shop-shipping-option').forEach(function (radio) {
    radio.addEventListener('change', syncCheckoutTotals);
  });

  if (cityInput) {
    cityInput.addEventListener('input', syncCheckoutTotals);
  }

  syncCheckoutTotals();
});
</script>
@endsection
