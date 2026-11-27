@php
  $isAdminPortal = ($portal ?? 'shop') === 'admin';
  $layoutName = $isAdminPortal ? 'layouts.admin' : 'layouts.shop';
  $indexRoute = $isAdminPortal ? 'admin.returns.index' : 'shop.returns.index';
  $resolveRoute = $isAdminPortal ? 'admin.returns.resolve' : 'shop.returns.resolve';
  $orderShowRoute = $isAdminPortal ? 'admin.orders.show' : 'shop.orders.show';
@endphp

@extends($layoutName)

@section('title', 'Returns & Disputes - Furnish')
@section('workspace_section', 'Returns')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">{{ $isAdminPortal ? 'Dispute Resolution' : 'After-Sales Care' }}</span>
      <h1 class="h3 fw-semibold mb-1">Returns &amp; Refund Requests</h1>
      <p class="text-muted mb-0">Inspect buyer return submissions and record approval, rejection, or refund completion.</p>
    </div>
    <a href="{{ route($isAdminPortal ? 'admin.orders.index' : 'shop.orders.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Back to Orders</a>
  </div>

  <div class="d-flex flex-wrap gap-2 mb-4">
    @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'refunded' => 'Refunded', 'rejected' => 'Rejected'] as $key => $label)
      <a href="{{ route($indexRoute, $key === 'all' ? [] : ['status' => $key]) }}"
         class="admin-subnav-link {{ $status === $key ? 'is-active' : '' }}">
        {{ $label }}
      </a>
    @endforeach
  </div>

  @if($returns->isEmpty())
    <div class="card rounded-3">
      <div class="card-body p-5 text-center">
        <p class="text-muted mb-0">No return requests found for this filter.</p>
      </div>
    </div>
  @else
    <div class="d-grid gap-3">
      @foreach($returns as $ret)
        <div class="card rounded-3">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
              <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  @if($ret->order)
                    <a href="{{ route($orderShowRoute, $ret->order) }}" class="fw-semibold text-decoration-none">
                      {{ $ret->order->order_number }}
                    </a>
                  @endif
                  <span class="badge text-uppercase {{ $ret->status === \App\Models\ReturnRequest::STATUS_REFUNDED ? 'bg-success' : ($ret->status === \App\Models\ReturnRequest::STATUS_REJECTED ? 'bg-danger' : ($ret->status === \App\Models\ReturnRequest::STATUS_PENDING ? 'admin-badge-warn' : 'bg-primary')) }}">
                    {{ $ret->status }}
                  </span>
                  <span class="badge bg-body-secondary text-body border">{{ $ret->reasonLabel() }}</span>
                </div>
                <small class="text-muted d-block mt-1">
                  Buyer: {{ $ret->requester_email }}
                  @if($ret->shop)
                    &middot; Studio: {{ $ret->shop->name }}
                  @endif
                </small>
              </div>
              <small class="text-muted">Requested {{ $ret->created_at->format('M d, Y') }}</small>
            </div>

            <p class="mb-3">{{ $ret->details }}</p>

            @if(filled($ret->resolution_notes))
              <p class="small text-muted mb-3">
                <strong>Resolution Note:</strong> {{ $ret->resolution_notes }}
              </p>
            @endif

            <form method="POST" action="{{ route($resolveRoute, $ret) }}" class="row g-2 pt-3 border-top align-items-center">
              @csrf
              @method('PATCH')
              <div class="col-md-3">
                <label class="visually-hidden" for="ret_status_{{ $ret->id }}">Return Status</label>
                <select name="status" id="ret_status_{{ $ret->id }}" class="form-select form-select-sm">
                  <option value="{{ \App\Models\ReturnRequest::STATUS_APPROVED }}" {{ $ret->status === \App\Models\ReturnRequest::STATUS_APPROVED ? 'selected' : '' }}>Approve Return</option>
                  <option value="{{ \App\Models\ReturnRequest::STATUS_REFUNDED }}" {{ $ret->status === \App\Models\ReturnRequest::STATUS_REFUNDED ? 'selected' : '' }}>Mark Refunded</option>
                  <option value="{{ \App\Models\ReturnRequest::STATUS_REJECTED }}" {{ $ret->status === \App\Models\ReturnRequest::STATUS_REJECTED ? 'selected' : '' }}>Reject</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="visually-hidden" for="ret_notes_{{ $ret->id }}">Resolution Notes</label>
                <input type="text" name="resolution_notes" id="ret_notes_{{ $ret->id }}" value="{{ old('resolution_notes', $ret->resolution_notes) }}" class="form-control form-control-sm" placeholder="Pickup/drop-off instructions or refund reference...">
              </div>
              <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary btn-sm rounded-2">Save Decision</button>
              </div>
            </form>
          </div>
        </div>
      @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
      {{ $returns->links() }}
    </div>
  @endif
@endsection
