@php
  $isAdminPortal = ($portal ?? 'shop') === 'admin';
  $layoutName = $isAdminPortal ? 'layouts.admin' : 'layouts.shop';
@endphp

@extends($layoutName)

@section('title', 'Payouts & Commission Ledger - Furnish')
@section('workspace_section', 'Payouts')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">{{ $isAdminPortal ? 'Marketplace Settlement' : 'Studio Earnings' }}</span>
      <h1 class="h3 fw-semibold mb-1">{{ $isAdminPortal ? 'Partner Payouts & Commission' : 'Payouts & Ledger' }}</h1>
      <p class="text-muted mb-0">Track marketplace commission fees, payout-eligible fulfillments, and settled studio transfers.</p>
    </div>
    <a href="{{ route($isAdminPortal ? 'admin.orders.index' : 'shop.orders.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">View Orders</a>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
      <div class="card rounded-3 h-100">
        <div class="card-body p-3">
          <span class="text-muted small d-block">Ready for Payout</span>
          <strong class="h4 mb-0 text-success">${{ number_format($stats['ready_net'], 2) }}</strong>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="card rounded-3 h-100">
        <div class="card-body p-3">
          <span class="text-muted small d-block">{{ $isAdminPortal ? 'Commission Held (Ready)' : 'Pending Delivery / COD' }}</span>
          <strong class="h4 mb-0">${{ number_format($isAdminPortal ? $stats['ready_fees'] : $stats['pending_net'], 2) }}</strong>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="card rounded-3 h-100">
        <div class="card-body p-3">
          <span class="text-muted small d-block">Total Settled</span>
          <strong class="h4 mb-0">${{ number_format($stats['total_settled'], 2) }}</strong>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="card rounded-3 h-100">
        <div class="card-body p-3">
          @if($isAdminPortal)
            <span class="text-muted small d-block">Default Fee Rate</span>
            <form method="POST" action="{{ route('admin.payouts.commission') }}" class="d-flex gap-2 mt-1">
              @csrf
              @method('PATCH')
              <input type="number" step="0.1" min="0" max="50" name="platform_commission_rate" value="{{ number_format($defaultRate, 2, '.', '') }}" class="form-control form-control-sm" aria-label="Default marketplace commission percentage">
              <button type="submit" class="btn btn-primary btn-sm rounded-2">Save</button>
            </form>
          @else
            <span class="text-muted small d-block">Studio Commission Rate</span>
            <strong class="h4 mb-0">{{ number_format($stats['effective_rate'], 1) }}%</strong>
          @endif
        </div>
      </div>
    </div>
  </div>

  @if($isAdminPortal)
    <div class="card rounded-3 mb-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-semibold mb-3">Settle Studio Payouts</h2>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Partner Studio</th>
                <th class="text-center">Ready Fulfillments</th>
                <th class="text-end">Platform Fee</th>
                <th class="text-end">Net Due</th>
                <th class="text-end">Settle Batch</th>
              </tr>
            </thead>
            <tbody>
              @forelse($shops as $studio)
                @php
                  $readyCount = (int) ($studio->ready_orders_count ?? 0);
                  $readyNet = (float) ($studio->ready_net_sum ?? 0);
                  $readyFee = (float) ($studio->ready_fee_sum ?? 0);
                @endphp
                <tr>
                  <td>
                    <strong>{{ $studio->name }}</strong>
                    <small class="d-block text-muted">{{ $studio->city }} &middot; Rate: {{ number_format($studio->effectiveCommissionRate($defaultRate), 1) }}%</small>
                  </td>
                  <td class="text-center">{{ $readyCount }}</td>
                  <td class="text-end text-muted">${{ number_format($readyFee, 2) }}</td>
                  <td class="text-end fw-semibold">${{ number_format($readyNet, 2) }}</td>
                  <td class="text-end">
                    @if($readyCount > 0 && $readyNet > 0)
                      <form method="POST" action="{{ route('admin.payouts.settle', $studio) }}" class="d-inline-flex gap-2 align-items-center m-0">
                        @csrf
                        <select name="payout_method" class="form-select form-select-sm" style="width: 170px;" aria-label="Payout method">
                          @foreach(\App\Models\ShopPayout::METHODS as $methodKey => $methodLabel)
                            <option value="{{ $methodKey }}">{{ $methodLabel }}</option>
                          @endforeach
                        </select>
                        <input type="text" name="payout_reference" class="form-control form-control-sm" style="width: 120px;" placeholder="Ref #">
                        <button type="submit" class="btn btn-primary btn-sm rounded-2 text-nowrap">Settle Payout</button>
                      </form>
                    @else
                      <span class="text-muted small">Up to date</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No partner shops yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @else
    <div class="card rounded-3 mb-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-semibold mb-3">Fulfillments Ready or Pending Settlement</h2>
        @if($readyOrders->isEmpty() && $pendingOrders->isEmpty())
          <p class="text-muted small mb-0">No unsettled orders in your ledger right now.</p>
        @else
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Order #</th>
                  <th>Status</th>
                  <th class="text-end">Net Sales</th>
                  <th class="text-end">Platform Fee</th>
                  <th class="text-end">Net Earnings</th>
                  <th class="text-end">Payout</th>
                </tr>
              </thead>
              <tbody>
                @foreach($readyOrders->concat($pendingOrders) as $so)
                  <tr>
                    <td>
                      <a href="{{ route('shop.orders.show', $so->order) }}" class="fw-semibold text-decoration-none">{{ $so->order->order_number }}</a>
                      <small class="d-block text-muted">{{ $so->created_at?->format('M d, Y') }}</small>
                    </td>
                    <td><span class="badge bg-secondary text-uppercase">{{ $so->status }}</span></td>
                    <td class="text-end">${{ number_format((float) $so->subtotal - (float) $so->discount_amount + (float) $so->shipping_cost, 2) }}</td>
                    <td class="text-end text-muted">-${{ number_format($so->platform_fee_amount, 2) }} ({{ number_format($so->platform_fee_rate, 1) }}%)</td>
                    <td class="text-end fw-semibold">${{ number_format($so->net_payout_amount, 2) }}</td>
                    <td class="text-end">
                      <span class="badge {{ $so->payout_status === \App\Models\ShopOrder::PAYOUT_READY ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">
                        {{ $so->payout_status }}
                      </span>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  @endif

  <div class="card rounded-3">
    <div class="card-body p-4">
      <h2 class="h5 fw-semibold mb-3">Settled Payout History</h2>
      @if($payouts->isEmpty())
        <p class="text-muted small mb-0">No payout settlements recorded yet.</p>
      @else
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Reference</th>
                @if($isAdminPortal)
                  <th>Studio</th>
                @endif
                <th>Method</th>
                <th>Date</th>
                <th class="text-end">Gross</th>
                <th class="text-end">Fee</th>
                <th class="text-end">Net Paid</th>
              </tr>
            </thead>
            <tbody>
              @foreach($payouts as $payout)
                <tr>
                  <td>
                    <span class="fw-semibold">{{ $payout->reference_number }}</span>
                    @if(filled($payout->payout_reference))
                      <small class="d-block text-muted">Ref: {{ $payout->payout_reference }}</small>
                    @endif
                  </td>
                  @if($isAdminPortal)
                    <td>{{ $payout->shop?->name }}</td>
                  @endif
                  <td>{{ $payout->methodLabel() }}</td>
                  <td>{{ $payout->paid_at?->format('M d, Y') }}</td>
                  <td class="text-end">${{ number_format($payout->gross_amount, 2) }}</td>
                  <td class="text-end text-muted">-${{ number_format($payout->platform_fee_amount, 2) }}</td>
                  <td class="text-end fw-semibold">${{ number_format($payout->net_amount, 2) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $payouts->links() }}</div>
      @endif
    </div>
  </div>
@endsection
