@extends('layouts.app')

@section('title', 'Order Confirmed - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-9">
          <div class="card border-0 shadow-sm rounded-0">
            <div class="card-body p-4 p-lg-5">
              <div class="text-center mb-5">
                <i class="bi bi-check-circle-fill text-success display-4 mb-3 d-block"></i>
                <h1 class="display-6 mb-2">Thank You for Your Order!</h1>
                <p class="text-muted mb-1">Order Number: <strong class="text-body-emphasis">{{ $order->order_number }}</strong></p>
                <p class="text-muted small mb-0">A confirmation receipt has been prepared for {{ $order->customer_email }}.</p>
              </div>

              <div class="row g-4 mb-4">
                <div class="col-md-6">
                  <h2 class="h6 text-uppercase text-muted mb-2">Shipping Details</h2>
                  <p class="mb-0">
                    <strong>{{ $order->customer_name }}</strong><br>
                    {{ $order->shipping_address }}<br>
                    {{ $order->shipping_city }}, {{ $order->shipping_postal_code }}<br>
                    {{ $order->shipping_country }}<br>
                    Phone: {{ $order->customer_phone }}
                  </p>
                </div>
                <div class="col-md-6">
                  <h2 class="h6 text-uppercase text-muted mb-2">Order Info</h2>
                  <p class="mb-0">
                    <strong>Order Status:</strong> <span class="badge bg-secondary text-uppercase">{{ $order->status }}</span><br>
                    <strong>Fulfillment Method:</strong> {{ $order->shippingMethodLabel() }}<br>
                    @if($order->pickup_address_snapshot)
                      <strong>Pickup Showroom:</strong> {{ $order->pickup_address_snapshot }}<br>
                    @endif
                    <strong>Payment Method:</strong> {{ strtoupper($order->payment_method) }}<br>
                    <strong>Payment Status:</strong> <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">{{ $order->payment_status }}</span>
                  </p>
                </div>
              </div>

              @if($order->shopOrders->isNotEmpty())
                <div class="mb-4">
                  <h2 class="h6 text-uppercase text-muted mb-2">Studio Fulfillment Schedule</h2>
                  <div class="row g-2">
                    @foreach($order->shopOrders as $shopOrder)
                      <div class="col-md-6">
                        <div class="border rounded-2 p-3 h-100 bg-body-tertiary">
                          <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong>{{ $shopOrder->shop_name }}</strong>
                            <span class="badge bg-secondary text-uppercase">{{ $shopOrder->status }}</span>
                          </div>
                          <small class="d-block text-muted">
                            {{ $shopOrder->shippingMethodLabel() }} &middot; {{ $shopOrder->shipping_cost == 0 ? 'Free' : '$' . number_format($shopOrder->shipping_cost, 2) }}
                          </small>
                          @if($shopOrder->pickup_address_snapshot)
                            <small class="d-block mt-1">{{ $shopOrder->pickup_address_snapshot }}</small>
                          @endif
                          @if($shopOrder->pickup_hours_snapshot)
                            <small class="d-block text-muted">Hours: {{ $shopOrder->pickup_hours_snapshot }}</small>
                          @endif
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>
              @endif

              <div class="table-responsive mb-4">
                <table class="table align-middle">
                  <thead>
                    <tr>
                      <th>Item</th>
                      <th class="text-center">Qty</th>
                      <th class="text-end">Unit Price</th>
                      <th class="text-end">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($order->items as $item)
                      <tr>
                        <td>
                          {{ $item->product_name }}
                          @if($item->variant_label)
                            <small class="d-block text-muted">{{ $item->variant_label }}</small>
                          @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">${{ number_format($item->line_total, 2) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              <div class="row justify-content-end mb-4">
                <div class="col-md-5">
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
                </div>
              </div>

              <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="{{ route('products.index') }}" class="btn btn-dark">Continue Shopping</a>
                <a href="{{ route('orders.track', ['order' => $order->order_number]) }}" class="btn btn-outline-dark">Track This Order Anytime</a>
                @auth
                  <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary">View in Order History</a>
                @endauth
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
