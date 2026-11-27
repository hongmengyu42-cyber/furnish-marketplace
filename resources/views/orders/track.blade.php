@extends('layouts.app')

@section('title', 'Track Your Order - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <h1 class="display-5 mb-3">Track Your Order</h1>
          <p class="text-muted lead mb-0">Enter your order number and checkout email address to inspect fulfillment status, showroom pickup details, or invoices.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="pb-lg-8 pb-5">
    <div class="container">
      <div class="row justify-content-center g-4">
        <div class="col-lg-{{ $trackedOrder ? '4' : '6' }}">
          <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">
              <h2 class="h5 mb-3">Order Lookup</h2>
              @if($errors->any())
                <div class="alert alert-danger small mb-3">
                  <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                      <li>{{ $error }}</li>
                    @endforeach
                  </ul>
                </div>
              @endif

              <form method="POST" action="{{ route('orders.track.lookup') }}">
                @csrf
                <div class="mb-3">
                  <label for="track_order_number" class="form-label">Order Number</label>
                  <input type="text"
                         id="track_order_number"
                         name="order_number"
                         value="{{ $prefillOrderNumber }}"
                         class="form-control"
                         placeholder="ORD-20261127-XXXXXX"
                         required>
                </div>
                <div class="mb-4">
                  <label for="track_email" class="form-label">Email Address</label>
                  <input type="email"
                         id="track_email"
                         name="email"
                         value="{{ old('email', auth()->user()?->email) }}"
                         class="form-control"
                         placeholder="you@example.com"
                         required>
                </div>
                <div class="d-grid gap-2">
                  <button type="submit" class="btn btn-dark">Find Order</button>
                </div>
              </form>

              @if($trackedOrder)
                <form method="POST" action="{{ route('orders.track.forget') }}" class="mt-2 d-grid">
                  @csrf
                  <button type="submit" class="btn btn-outline-secondary btn-sm">Clear Current Lookup</button>
                </form>
              @endif
            </div>
          </div>
        </div>

        @if($trackedOrder)
          <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
              <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4 pb-3 border-bottom">
                  <div>
                    <h2 class="h4 mb-1">Order {{ $trackedOrder->order_number }}</h2>
                    <small class="text-muted">Placed {{ $trackedOrder->created_at->format('M d, Y \a\t h:i A') }} &middot; {{ $trackedOrder->shippingMethodLabel() }}</small>
                  </div>
                  <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('orders.track.invoice', $trackedOrder) }}" class="btn btn-outline-dark btn-sm">Print Invoice</a>
                    @if($trackedOrder->status === \App\Models\Order::STATUS_PENDING)
                      <form method="POST" action="{{ route('orders.track.cancel', $trackedOrder) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel Order</button>
                      </form>
                    @endif
                  </div>
                </div>

                <div class="d-flex flex-wrap gap-3 mb-4">
                  <div>
                    <span class="small text-muted d-block">Overall Status</span>
                    <span class="badge bg-secondary text-uppercase">{{ $trackedOrder->status }}</span>
                  </div>
                  <div>
                    <span class="small text-muted d-block">Payment</span>
                    <span class="badge {{ $trackedOrder->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">{{ $trackedOrder->payment_status }}</span>
                  </div>
                  <div>
                    <span class="small text-muted d-block">Order Total</span>
                    <strong>${{ number_format($trackedOrder->total, 2) }}</strong>
                  </div>
                </div>

                @if($trackedOrder->shopOrders->isNotEmpty())
                  <h3 class="h6 text-uppercase text-muted mb-2">Studio Fulfillment</h3>
                  <div class="d-grid gap-3 mb-4">
                    @foreach($trackedOrder->shopOrders as $shopOrder)
                      <div class="border rounded-2 p-3 bg-body-tertiary">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong>{{ $shopOrder->shop_name }}</strong>
                          <span class="badge bg-secondary text-uppercase">{{ $shopOrder->status }}</span>
                        </div>
                        <small class="d-block text-muted">{{ $shopOrder->shippingMethodLabel() }}</small>
                        @if($shopOrder->pickup_address_snapshot)
                          <small class="d-block mt-1">{{ $shopOrder->pickup_address_snapshot }}</small>
                        @endif
                        @if($shopOrder->tracking_number)
                          <small class="d-block mt-1">
                            <strong>Tracking:</strong> {{ $shopOrder->carrier ? $shopOrder->carrier . ' — ' : '' }}<code>{{ $shopOrder->tracking_number }}</code>
                          </small>
                        @endif
                      </div>
                    @endforeach
                  </div>
                @endif

                <h3 class="h6 text-uppercase text-muted mb-2">Items</h3>
                <ul class="list-group list-group-flush mb-4">
                  @foreach($trackedOrder->items as $item)
                    <li class="list-group-item px-0 d-flex justify-content-between">
                      <span>
                        {{ $item->product_name }} &times; {{ $item->quantity }}
                        @if($item->shop_name)
                          <small class="d-block text-muted">{{ $item->shop_name }}</small>
                        @endif
                      </span>
                      <span class="fw-semibold">${{ number_format($item->line_total, 2) }}</span>
                    </li>
                  @endforeach
                </ul>

                @php
                  $deliveredSubOrders = $trackedOrder->shopOrders->where('status', \App\Models\Order::STATUS_DELIVERED);
                  $canRequestTrackedReturn = $deliveredSubOrders->isNotEmpty()
                      || ($trackedOrder->shopOrders->isEmpty() && $trackedOrder->status === \App\Models\Order::STATUS_DELIVERED);
                @endphp

                @if($trackedOrder->returnRequests->isNotEmpty())
                  <div class="mb-4">
                    <h3 class="h6 text-uppercase text-muted mb-2">Return Requests</h3>
                    @foreach($trackedOrder->returnRequests as $ret)
                      <div class="border rounded-2 p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                          <strong>{{ $ret->reasonLabel() }}</strong>
                          <span class="badge bg-secondary text-uppercase">{{ $ret->status }}</span>
                        </div>
                        <small class="d-block text-muted">{{ $ret->details }}</small>
                        @if(filled($ret->resolution_notes))
                          <small class="d-block mt-1"><strong>Resolution:</strong> {{ $ret->resolution_notes }}</small>
                        @endif
                      </div>
                    @endforeach
                  </div>
                @endif

                @if($canRequestTrackedReturn)
                  <div class="border-top pt-4">
                    <h3 class="h5 mb-3">Request Return or Refund</h3>
                    <form method="POST" action="{{ route('orders.track.returns.store', $trackedOrder) }}">
                      @csrf
                      @if($trackedOrder->shopOrders->count() > 1)
                        <div class="mb-3">
                          <label for="track_shop_order_id" class="form-label">Delivered Studio Fulfillment</label>
                          <select id="track_shop_order_id" name="shop_order_id" class="form-select" required>
                            @foreach($deliveredSubOrders as $so)
                              <option value="{{ $so->id }}">{{ $so->shop_name }}</option>
                            @endforeach
                          </select>
                        </div>
                      @elseif($deliveredSubOrders->count() === 1)
                        <input type="hidden" name="shop_order_id" value="{{ $deliveredSubOrders->first()->id }}">
                      @endif
                      <div class="mb-3">
                        <label for="track_return_reason" class="form-label">Reason</label>
                        <select id="track_return_reason" name="reason" class="form-select" required>
                          @foreach(\App\Models\ReturnRequest::REASONS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="mb-3">
                        <label for="track_return_details" class="form-label">Details</label>
                        <textarea id="track_return_details" name="details" rows="3" class="form-control" minlength="10" placeholder="Describe any damage, missing parts, or finish mismatch..." required></textarea>
                      </div>
                      <button type="submit" class="btn btn-outline-dark btn-sm">Submit Return Request</button>
                    </form>
                  </div>
                @endif
              </div>
            </div>
          </div>
        @endif
      </div>
    </div>
  </section>
</main>
@endsection
