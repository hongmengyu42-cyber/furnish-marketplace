<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoice {{ $order->order_number }} - Furnish</title>
  <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; }
    }
  </style>
</head>
<body class="bg-light py-4">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
      <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Back to Order</a>
      <button type="button" onclick="window.print()" class="btn btn-dark btn-sm">Print / Save PDF</button>
    </div>

    <div class="card border-0 shadow-sm rounded-0">
      <div class="card-body p-5">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
          @php
            $invoiceSettings = $storeSettings ?? app(\App\Services\StoreSettingsService::class)->all();
          @endphp
          <div>
            <h1 class="h3 text-uppercase mb-1">Furnish</h1>
            <p class="text-muted small mb-0">
              @if(($invoiceSettings['store_address'] ?? '') !== '')
                {{ $invoiceSettings['store_address'] }}<br>
              @endif
              {{ $invoiceSettings['store_email'] }}
              @if(($invoiceSettings['store_phone'] ?? '') !== '')
                <br>{{ $invoiceSettings['store_phone'] }}
              @endif
            </p>
          </div>
          <div class="text-end">
            <h2 class="h4 text-uppercase text-muted mb-1">Invoice</h2>
            <p class="mb-0 small">
              <strong>Order #:</strong> {{ $order->order_number }}<br>
              <strong>Date:</strong> {{ $order->created_at->format('M d, Y') }}<br>
              <strong>Status:</strong> {{ ucfirst($order->status) }}
            </p>
          </div>
        </div>

        <div class="row mb-4">
          <div class="col-sm-6">
            <h3 class="h6 text-uppercase text-muted">Billed &amp; Shipped To</h3>
            <p class="mb-0">
              <strong>{{ $order->customer_name }}</strong><br>
              {{ $order->shipping_address }}<br>
              {{ $order->shipping_city }}, {{ $order->shipping_postal_code }}<br>
              {{ $order->shipping_country }}<br>
              {{ $order->customer_email }} &bull; {{ $order->customer_phone }}
            </p>
          </div>
          <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
            <h3 class="h6 text-uppercase text-muted">Payment Summary</h3>
            <p class="mb-0">
              <strong>Method:</strong> {{ strtoupper($order->payment_method) }}<br>
              <strong>Payment Status:</strong> {{ ucfirst($order->payment_status) }}<br>
              <strong>Fulfillment:</strong> {{ $order->shippingMethodLabel() }}
              @if($order->pickup_address_snapshot)
                <br><strong>Pickup Location:</strong> {{ $order->pickup_address_snapshot }}
              @endif
            </p>
          </div>
        </div>

        @if($order->shopOrders->isNotEmpty())
          <div class="mb-4 p-3 border bg-light-subtle rounded-1">
            <h3 class="h6 text-uppercase text-muted mb-2">Studio Dispatch &amp; Pickup Breakdown</h3>
            <div class="row g-2 small">
              @foreach($order->shopOrders as $shopOrder)
                <div class="col-md-6">
                  <strong>{{ $shopOrder->shop_name }}</strong> &mdash; {{ $shopOrder->shippingMethodLabel() }}
                  ({{ $shopOrder->shipping_cost == 0 ? 'Free' : '$' . number_format($shopOrder->shipping_cost, 2) }})
                  @if($shopOrder->pickup_address_snapshot)
                    <div class="text-muted">{{ $shopOrder->pickup_address_snapshot }}</div>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <div class="table-responsive mb-4">
          <table class="table table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>Item</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Line Total</th>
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
                    @if($item->shop_name)
                      <small class="d-block text-muted">
                        Studio: {{ $item->shop_name }}
                        @if($item->pickup_location_snapshot)
                          ({{ $item->pickup_location_snapshot }})
                        @endif
                      </small>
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

        <div class="row justify-content-end">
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
      </div>
    </div>
  </div>
</body>
</html>
