@php
  $activePortal = $portal ?? 'customer';
  $isWorkspace = $activePortal !== 'customer';
  $layoutName = $activePortal === 'admin' ? 'layouts.admin' : ($activePortal === 'shop' ? 'layouts.shop' : 'layouts.app');
  $showRouteName = $activePortal === 'admin' ? 'admin.orders.show' : ($activePortal === 'shop' ? 'shop.orders.show' : 'orders.show');
@endphp

@extends($layoutName)

@section('title', ($isWorkspace ? 'Orders Fulfillment' : 'My Orders') . ' - Furnish')
@section('body_class', 'font-sans text-gray-800')
@section('workspace_section', 'Orders')

@section('content')
@if(!$isWorkspace)
<main>
  <section class="py-lg-8 py-5 text-center">
    <div class="container">
      <h1 class="display-5 mb-2">My Orders</h1>
      <p class="text-muted lead">Track your purchases and view receipts.</p>
    </div>
  </section>

  <section class="pb-lg-8 pb-5">
    <div class="container">
@else
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">{{ $activePortal === 'admin' ? 'Platform Oversight' : 'Fulfillment' }}</span>
      <h1 class="h3 fw-semibold mb-1">{{ $activePortal === 'admin' ? 'All Platform Orders' : 'Manage Orders' }}</h1>
      <p class="text-muted mb-0">Review incoming customer orders and update shipping and payment status.</p>
    </div>
    <a href="{{ route($activePortal . '.dashboard') }}" class="btn btn-outline-secondary btn-sm rounded-2">Back to Overview</a>
  </div>
@endif

      @if($orders->isEmpty())
        <div class="card rounded-3">
          <div class="card-body p-5 text-center">
            <h2 class="h5 mb-2">No orders yet</h2>
            <p class="text-muted mb-4">When {{ $isWorkspace ? 'customers place an order' : 'you place an order' }}, it will appear here.</p>
            @if(!$isWorkspace)
              <a href="{{ route('products.index') }}" class="btn btn-primary rounded-2">Browse Products</a>
            @endif
          </div>
        </div>
      @else
        <div class="card rounded-3">
          <div class="card-body p-4">
            <h2 id="orders-table-heading" class="visually-hidden">Orders list</h2>
            <div tabindex="0" role="region" aria-labelledby="orders-table-heading" class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Order #</th>
                    @if($isWorkspace)
                      <th scope="col">Customer</th>
                    @endif
                    <th scope="col">Date</th>
                    <th scope="col">Items</th>
                    <th scope="col">Status</th>
                    <th scope="col">Payment</th>
                    <th scope="col" class="text-end">Total</th>
                    <th scope="col" class="text-end">Action</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($orders as $order)
                    @php
                      $studioOrder = $activePortal === 'shop' ? $order->shopOrders->first() : null;
                      $rowStatus = $studioOrder?->status ?? $order->status;
                      $rowAmount = $studioOrder ? ((float) $studioOrder->subtotal + (float) $studioOrder->shipping_cost) : (float) $order->total;
                    @endphp
                    <tr>
                      <td class="fw-semibold">{{ $order->order_number }}</td>
                      @if($isWorkspace)
                        <td>
                          {{ $order->customer_name }}<br>
                          <small class="text-muted">{{ $order->customer_email }}</small>
                        </td>
                      @endif
                      <td>{{ $order->created_at->format('M d, Y') }}</td>
                      <td>{{ $order->items_count }}</td>
                      <td>
                        <span class="badge text-uppercase {{ $rowStatus === \App\Models\Order::STATUS_DELIVERED ? 'bg-success' : ($rowStatus === \App\Models\Order::STATUS_CANCELLED ? 'bg-danger' : ($rowStatus === \App\Models\Order::STATUS_PENDING ? 'admin-badge-warn' : 'bg-secondary')) }}">
                          {{ $rowStatus }}
                        </span>
                      </td>
                      <td>
                        <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : ($order->payment_status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }} text-uppercase">
                          {{ $order->payment_status }}
                        </span>
                      </td>
                      <td class="text-end fw-semibold">${{ number_format($rowAmount, 2) }}</td>
                      <td class="text-end">
                        <a href="{{ route($showRouteName, $order) }}" class="btn btn-outline-secondary btn-sm rounded-2">
                          {{ $isWorkspace ? 'Manage' : 'View' }}
                        </a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="mt-4 d-flex justify-content-center">
          {{ $orders->links() }}
        </div>
      @endif

@if(!$isWorkspace)
    </div>
  </section>
</main>
@endif
@endsection
