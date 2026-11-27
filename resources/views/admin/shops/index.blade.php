@extends('layouts.admin')

@section('title', 'Partner Shops - Admin Console - Furnish')
@section('workspace_section', 'Partner Shops')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Marketplace Locations</span>
      <h1 class="h3 fw-semibold mb-1">Partner Shops &amp; Showrooms</h1>
      <p class="text-muted mb-0">Verify merchant showroom locations, inspect pickup coverage, and control public storefront visibility.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.shops.index', ['status' => 'all']) }}" class="admin-subnav-link {{ $status === 'all' ? 'is-active' : '' }}">
        All ({{ $counts['all'] }})
      </a>
      <a href="{{ route('admin.shops.index', ['status' => 'pending']) }}" class="admin-subnav-link {{ $status === 'pending' ? 'is-active' : '' }}">
        Pending ({{ $counts['pending'] }})
      </a>
      <a href="{{ route('admin.shops.index', ['status' => 'verified']) }}" class="admin-subnav-link {{ $status === 'verified' ? 'is-active' : '' }}">
        Verified ({{ $counts['verified'] }})
      </a>
      <a href="{{ route('admin.shops.index', ['status' => 'suspended']) }}" class="admin-subnav-link {{ $status === 'suspended' ? 'is-active' : '' }}">
        Suspended ({{ $counts['suspended'] }})
      </a>
    </div>
  </div>

  <div class="card rounded-3 mb-4">
    <div class="card-body p-3">
      <form method="GET" action="{{ route('admin.shops.index') }}" class="row g-2 align-items-center">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="col-sm-8 col-md-5">
          <input type="text"
                 name="search"
                 value="{{ $search }}"
                 class="form-control form-control-sm"
                 placeholder="Search shop name, city, country, or owner...">
        </div>
        <div class="col-auto d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm rounded-2">Search</button>
          @if($search !== '' || $status !== 'all')
            <a href="{{ route('admin.shops.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Reset</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card rounded-3">
    <div class="card-body p-4">
      <h2 id="admin-shops-heading" class="visually-hidden">Partner shops table</h2>
      @if($shops->isEmpty())
        <p class="text-muted text-center py-4 mb-0">No partner shops match your criteria.</p>
      @else
        <div tabindex="0" role="region" aria-labelledby="admin-shops-heading" class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">Shop &amp; Location</th>
                <th scope="col">Owner</th>
                <th scope="col" class="text-center">Products</th>
                <th scope="col">Pickup</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Governance</th>
              </tr>
            </thead>
            <tbody>
              @foreach($shops as $shop)
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $shop->name }}</div>
                    <small class="text-muted d-block">{{ $shop->formattedAddress() }}</small>
                    @if($shop->hasCoordinates())
                      <small class="text-muted">GPS: {{ number_format($shop->latitude, 4) }}, {{ number_format($shop->longitude, 4) }}</small>
                    @endif
                  </td>
                  <td>
                    <div>{{ $shop->owner?->name ?? 'Unassigned' }}</div>
                    <small class="text-muted">{{ $shop->owner?->email }}</small>
                  </td>
                  <td class="text-center">
                    <span class="badge bg-body-secondary text-body border">{{ $shop->products_count }}</span>
                  </td>
                  <td>
                    <span class="badge {{ $shop->pickup_enabled ? 'bg-body-secondary text-body border' : 'bg-secondary' }}">
                      {{ $shop->pickup_enabled ? 'Pickup Ready' : 'Delivery Only' }}
                    </span>
                  </td>
                  <td>
                    <div class="d-flex flex-column gap-1 align-items-start">
                      <span class="badge {{ $shop->is_verified ? 'bg-success' : 'admin-badge-warn' }}">
                        {{ $shop->is_verified ? 'Verified' : 'Pending Review' }}
                      </span>
                      @if(!$shop->is_active)
                        <span class="badge bg-danger">Suspended</span>
                      @endif
                    </div>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                      <a href="{{ route('shops.show', $shop) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-2">View</a>
                      <form action="{{ route('admin.shops.verify', $shop) }}" method="POST" class="m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn {{ $shop->is_verified ? 'btn-outline-secondary' : 'btn-primary' }} btn-sm rounded-2">
                          {{ $shop->is_verified ? 'Revoke Verify' : 'Verify' }}
                        </button>
                      </form>
                      <form action="{{ route('admin.shops.toggle-active', $shop) }}" method="POST" class="m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn {{ $shop->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} btn-sm rounded-2">
                          {{ $shop->is_active ? 'Suspend' : 'Activate' }}
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>

  <div class="mt-3 d-flex justify-content-center">
    {{ $shops->links() }}
  </div>
@endsection
