@php
  $activePortal = $portal ?? 'customer';
  $isWorkspace = $activePortal !== 'customer';
  $layoutName = $activePortal === 'admin' ? 'layouts.admin' : ($activePortal === 'shop' ? 'layouts.shop' : 'layouts.app');
  $indexRouteName = $activePortal === 'admin' ? 'admin.orders.index' : ($activePortal === 'shop' ? 'shop.orders.index' : 'orders.index');
  $cancelRouteName = $activePortal === 'admin' ? 'admin.orders.cancel' : ($activePortal === 'shop' ? 'shop.orders.cancel' : 'orders.cancel');
  $updateStatusRouteName = $activePortal === 'admin' ? 'admin.orders.update-status' : ($activePortal === 'shop' ? 'shop.orders.update-status' : 'orders.update-status');
  $displayShopOrders = $visibleShopOrders ?? $order->shopOrders;
  $displayItems = $visibleItems ?? $order->items;
  $isMultiStudioForShop = ($shopScopeId ?? null) !== null && $order->hasMultipleShopOrders();
  $singleEditableShopOrder = $displayShopOrders->count() === 1 ? $displayShopOrders->first() : null;
  $effectiveStatus = ($shopScopeId ?? null) !== null && $singleEditableShopOrder ? $singleEditableShopOrder->status : $order->status;
@endphp

@extends($layoutName)

@section('title', 'Order ' . $order->order_number . ' - Furnish')
@section('body_class', 'font-sans text-gray-800')
@section('workspace_section', 'Order ' . $order->order_number)

@section('content')
@if(!$isWorkspace)
<main>
  <section class="py-lg-8 py-5">
    <div class="container">
@endif

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 {{ $isWorkspace ? 'pb-3 border-bottom' : '' }}">
        <div>
          @if($isWorkspace)
            <span class="workspace-eyebrow d-block mb-1">{{ $activePortal === 'admin' ? 'Order Oversight' : 'Fulfillment Detail' }}</span>
          @endif
          <h1 class="{{ $isWorkspace ? 'h3 fw-semibold' : 'display-6' }} mb-1">Order {{ $order->order_number }}</h1>
          <p class="text-muted mb-0">Placed on {{ $order->created_at->format('M d, Y \a\t h:i A') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="{{ route('orders.invoice', $order) }}" class="btn btn-outline-dark btn-sm rounded-2">
            Invoice
          </a>
          @can('cancel', $order)
            <form action="{{ route($cancelRouteName, $order) }}" method="POST" class="m-0">
              @csrf
              <button type="submit" class="btn btn-outline-danger btn-sm rounded-2">
                {{ $isMultiStudioForShop ? 'Cancel My Studio Items' : 'Cancel Order' }}
              </button>
            </form>
          @endcan
          <a href="{{ route($indexRouteName) }}" class="btn btn-outline-secondary btn-sm rounded-2">Back to Orders</a>
        </div>
      </div>

      @if($isMultiStudioForShop)
        <div class="alert alert-light border small mb-4">
          <strong>Split-studio order:</strong> Only items stocked by your studio are shown below. Other partner studios fulfill their items separately without affecting your status.
        </div>
      @endif

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card rounded-3 mb-4">
            <div class="card-body p-4">
              <h2 id="ordered-items-heading" class="h5 fw-semibold mb-3">Ordered Items</h2>
              <div tabindex="0" role="region" aria-labelledby="ordered-items-heading" class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th scope="col">Product</th>
                      <th scope="col" class="text-center">Qty</th>
                      <th scope="col" class="text-end">Unit Price</th>
                      <th scope="col" class="text-end">Line Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($displayItems as $item)
                      <tr>
                        <td>
                          {{ $item->product_name }}
                          @if($item->variant_label)
                            <small class="d-block text-muted">{{ $item->variant_label }}</small>
                          @endif
                          @if($item->shop_name)
                            <small class="d-block text-muted">
                              Shop: {{ $item->shop_name }}
                              @if($item->pickup_location_snapshot)
                                &middot; {{ $item->pickup_location_snapshot }}
                              @endif
                            </small>
                          @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end fw-semibold">${{ number_format($item->line_total, 2) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          @if($displayShopOrders->isNotEmpty())
            <div class="card rounded-3 mb-4">
              <div class="card-body p-4">
                <h2 class="h5 fw-semibold mb-3">Fulfillment by Studio</h2>
                <div class="d-grid gap-3">
                  @foreach($displayShopOrders as $shopOrder)
                    <div class="border rounded-2 p-3 bg-body-tertiary">
                      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                          <strong>{{ $shopOrder->shop_name }}</strong>
                          <span class="text-muted small ms-2">{{ $shopOrder->shippingMethodLabel() }} ({{ $shopOrder->shipping_cost == 0 ? 'Free' : '$' . number_format($shopOrder->shipping_cost, 2) }})</span>
                        </div>
                        <span class="badge text-uppercase {{ $shopOrder->status === \App\Models\Order::STATUS_DELIVERED ? 'bg-success' : ($shopOrder->status === \App\Models\Order::STATUS_CANCELLED ? 'bg-danger' : ($shopOrder->status === \App\Models\Order::STATUS_PENDING ? 'admin-badge-warn' : 'bg-secondary')) }}">
                          {{ $shopOrder->status }}
                        </span>
                      </div>
                      @if($shopOrder->pickup_address_snapshot)
                        <p class="small mb-1">
                          <strong>{{ $shopOrder->isPickup() ? 'Pickup Showroom:' : 'Dispatch:' }}</strong>
                          {{ $shopOrder->pickup_address_snapshot }}
                        </p>
                      @endif
                      @if($shopOrder->pickup_hours_snapshot)
                        <p class="small text-muted mb-1">Hours: {{ $shopOrder->pickup_hours_snapshot }}</p>
                      @endif
                      @if($shopOrder->tracking_number)
                        <p class="small mb-0">
                          <strong>Tracking:</strong>
                          {{ $shopOrder->carrier ? $shopOrder->carrier . ' — ' : '' }}<code>{{ $shopOrder->tracking_number }}</code>
                        </p>
                      @endif
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @endif

          <div class="card rounded-3 mb-4">
            <div class="card-body p-4">
              <h2 class="h5 fw-semibold mb-3">Shipping &amp; Contact Information</h2>
              <p class="mb-1"><strong>Recipient:</strong> {{ $order->customer_name }}</p>
              <p class="mb-1"><strong>Email:</strong> {{ $order->customer_email }}</p>
              <p class="mb-1"><strong>Phone:</strong> {{ $order->customer_phone }}</p>
              <p class="mb-1">
                <strong>Address:</strong>
                {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_postal_code }}, {{ $order->shipping_country }}
              </p>
              <p class="mb-0"><strong>Fulfillment Method:</strong> {{ $order->shippingMethodLabel() }}</p>
              @if($order->pickup_address_snapshot)
                <p class="mt-2 mb-0"><strong>Pickup Showroom:</strong> {{ $order->pickup_address_snapshot }}</p>
              @endif
              @if($order->notes)
                <p class="mt-2 mb-0 text-muted"><strong>Notes:</strong> {{ $order->notes }}</p>
              @endif
            </div>
          </div>

          @php
            $deliveredSubOrders = $order->shopOrders->where('status', \App\Models\Order::STATUS_DELIVERED);
            $canCustomerRequestReturn = !$isWorkspace
                && ($deliveredSubOrders->isNotEmpty()
                    || ($order->shopOrders->isEmpty() && $order->status === \App\Models\Order::STATUS_DELIVERED));
          @endphp
          @if($order->returnRequests->isNotEmpty() || $canCustomerRequestReturn)
            <div class="card rounded-3">
              <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h2 class="h5 fw-semibold mb-0">Returns &amp; Refund Requests</h2>
                  @if($isWorkspace && $order->returnRequests->isNotEmpty())
                    <a href="{{ route($activePortal . '.returns.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Open Returns Queue</a>
                  @endif
                </div>

                @foreach($order->returnRequests as $ret)
                  <div class="border rounded-2 p-3 mb-3 bg-body-tertiary">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <strong>{{ $ret->reasonLabel() }}</strong>
                      <span class="badge text-uppercase {{ $ret->status === \App\Models\ReturnRequest::STATUS_REFUNDED ? 'bg-success' : ($ret->status === \App\Models\ReturnRequest::STATUS_REJECTED ? 'bg-danger' : 'bg-secondary') }}">
                        {{ $ret->status }}
                      </span>
                    </div>
                    <p class="small text-muted mb-1">{{ $ret->details }}</p>
                    @if(filled($ret->resolution_notes))
                      <p class="small mb-0"><strong>Studio Resolution:</strong> {{ $ret->resolution_notes }}</p>
                    @endif
                  </div>
                @endforeach

                @if($canCustomerRequestReturn)
                  <form method="POST" action="{{ route('orders.returns.store', $order) }}" class="pt-2 border-top">
                    @csrf
                    <h3 class="h6 fw-semibold mb-3">Request Return / Refund</h3>
                    @if($deliveredSubOrders->count() > 1)
                      <div class="mb-3">
                        <label for="return_shop_order_id" class="form-label">Delivered Studio Fulfillment</label>
                        <select id="return_shop_order_id" name="shop_order_id" class="form-select" required>
                          @foreach($deliveredSubOrders as $so)
                            <option value="{{ $so->id }}">{{ $so->shop_name }}</option>
                          @endforeach
                        </select>
                      </div>
                    @elseif($deliveredSubOrders->count() === 1)
                      <input type="hidden" name="shop_order_id" value="{{ $deliveredSubOrders->first()->id }}">
                    @endif
                    <div class="mb-3">
                      <label for="return_reason" class="form-label">Reason</label>
                      <select id="return_reason" name="reason" class="form-select" required>
                        @foreach(\App\Models\ReturnRequest::REASONS as $key => $label)
                          <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="mb-3">
                      <label for="return_details" class="form-label">Details</label>
                      <textarea id="return_details" name="details" rows="3" class="form-control" minlength="10" placeholder="Describe the issue with the delivered piece..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-dark btn-sm rounded-2">Submit Return Request</button>
                  </form>
                @endif
              </div>
            </div>
          @endif
        </div>

        <div class="col-lg-4">
          <div class="card rounded-3 mb-4">
            <div class="card-body p-4">
              <h2 class="h5 fw-semibold mb-3">Summary</h2>
              <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">{{ $isMultiStudioForShop ? 'Studio Status' : 'Order Status' }}</span>
                <span class="badge bg-secondary text-uppercase">{{ $effectiveStatus }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Payment Method</span>
                <span>{{ strtoupper($order->payment_method) }}</span>
              </div>
              <div class="d-flex justify-content-between mb-3">
                <span class="text-muted">Payment Status</span>
                <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : ($order->payment_status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }} text-uppercase">{{ $order->payment_status }}</span>
              </div>
              @if($order->payment_reference)
                <div class="d-flex justify-content-between mb-3 small">
                  <span class="text-muted">Reference</span>
                  <code>{{ $order->payment_reference }}</code>
                </div>
              @endif
              <hr>
              @if($isMultiStudioForShop && $singleEditableShopOrder)
                <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Studio Items Subtotal</span>
                  <span>${{ number_format($singleEditableShopOrder->subtotal, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted">Studio Shipping</span>
                  <span>{{ $singleEditableShopOrder->shipping_cost == 0 ? 'Free' : '$' . number_format($singleEditableShopOrder->shipping_cost, 2) }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between fw-bold h5 mb-0">
                  <span>Studio Share</span>
                  <span>${{ number_format((float) $singleEditableShopOrder->subtotal + (float) $singleEditableShopOrder->shipping_cost, 2) }}</span>
                </div>
              @else
                <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Subtotal</span>
                  <span>${{ number_format($order->subtotal, 2) }}</span>
                </div>
                @if((float) $order->discount_amount > 0)
                  <div class="d-flex justify-content-between mb-1 text-success">
                    <span>Discount ({{ $order->coupon_code }})</span>
                    <span>-${{ number_format($order->discount_amount, 2) }}</span>
                  </div>
                @endif
                <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Shipping</span>
                  <span>{{ $order->shipping_cost == 0 ? 'Free' : '$' . number_format($order->shipping_cost, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted">Tax</span>
                  <span>${{ number_format($order->tax_amount, 2) }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between fw-bold h5 mb-0">
                  <span>Total</span>
                  <span>${{ number_format($order->total, 2) }}</span>
                </div>
              @endif
            </div>
          </div>

          @can('update', $order)
            <div class="card rounded-3">
              <div class="card-body p-4">
                <h2 class="h5 fw-semibold mb-3">Fulfillment Update</h2>
                <form action="{{ route($updateStatusRouteName, $order) }}" method="POST">
                  @csrf
                  @method('PATCH')

                  @if($activePortal === 'shop' && $singleEditableShopOrder)
                    <input type="hidden" name="shop_order_id" value="{{ $singleEditableShopOrder->id }}">
                  @elseif($activePortal === 'admin' && $displayShopOrders->count() > 1)
                    <div class="mb-3">
                      <label for="shop_order_id" class="form-label">Target Studio</label>
                      <select name="shop_order_id" id="shop_order_id" class="form-select">
                        <option value="">All Studios</option>
                        @foreach($displayShopOrders as $shopOrder)
                          <option value="{{ $shopOrder->id }}">
                            {{ $shopOrder->shop_name }} ({{ ucfirst($shopOrder->status) }})
                          </option>
                        @endforeach
                      </select>
                    </div>
                  @endif

                  <div class="mb-3">
                    <label for="order_status" class="form-label">{{ $isMultiStudioForShop ? 'Studio Status' : 'Order Status' }}</label>
                    <select name="status" id="order_status" class="form-select">
                      @foreach(\App\Models\Order::STATUSES as $status)
                        <option value="{{ $status }}" {{ $effectiveStatus === $status ? 'selected' : '' }}>
                          {{ ucfirst($status) }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  @if(!$isMultiStudioForShop)
                    <div class="mb-3">
                      <label for="payment_status" class="form-label">Payment Status</label>
                      <select name="payment_status" id="payment_status" class="form-select">
                        @foreach(\App\Models\Order::PAYMENT_STATUSES as $paymentStatus)
                          <option value="{{ $paymentStatus }}" {{ $order->payment_status === $paymentStatus ? 'selected' : '' }}>
                            {{ ucfirst($paymentStatus) }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                  @endif

                  <div class="mb-3">
                    <label for="carrier" class="form-label">Courier / Carrier <span class="text-muted small">(optional)</span></label>
                    <input type="text" name="carrier" id="carrier" class="form-control form-control-sm"
                           value="{{ old('carrier', $singleEditableShopOrder?->carrier) }}" placeholder="BlueDart / UPS Freight">
                  </div>
                  <div class="mb-3">
                    <label for="tracking_number" class="form-label">Tracking # <span class="text-muted small">(optional)</span></label>
                    <input type="text" name="tracking_number" id="tracking_number" class="form-control form-control-sm"
                           value="{{ old('tracking_number', $singleEditableShopOrder?->tracking_number) }}" placeholder="TRK-90210">
                  </div>

                  <div class="d-grid">
                    <button type="submit" class="btn btn-primary rounded-2">Update Fulfillment</button>
                  </div>
                </form>
              </div>
            </div>
          @endcan
        </div>
      </div>

@if(!$isWorkspace)
    </div>
  </section>
</main>
@endif
@endsection
