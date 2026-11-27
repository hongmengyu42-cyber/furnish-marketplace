@extends('layouts.admin')

@section('title', 'Customer Directory - Admin Console - Furnish')
@section('workspace_section', 'Customers')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Registered Shoppers</span>
      <h1 class="h3 fw-semibold mb-1">Customer Directory</h1>
      <p class="text-muted mb-0">Registered customers, order activity, and non-cancelled lifetime spend.</p>
    </div>
    <a href="{{ route('admin.users.index', ['role' => \App\Models\User::ROLE_CUSTOMER]) }}" class="btn btn-outline-secondary btn-sm rounded-2">Manage Account Roles</a>
  </div>

  <div class="card rounded-3 mb-4">
    <div class="card-body p-3">
      <form method="GET" action="{{ route('admin.customers.index') }}" class="row g-2 align-items-center">
        <div class="col-sm-8 col-md-5">
          <input type="text"
                 name="search"
                 value="{{ $search }}"
                 class="form-control form-control-sm"
                 placeholder="Search by customer name or email...">
        </div>
        <div class="col-auto d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm rounded-2">Search</button>
          @if($search !== '')
            <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Reset</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card rounded-3">
    <div class="card-body p-4">
      <h2 id="customers-table-heading" class="visually-hidden">Registered customers list</h2>
      @if($customers->isEmpty())
        <p class="text-muted mb-0 text-center py-4">No customers match your query.</p>
      @else
        <div tabindex="0" role="region" aria-labelledby="customers-table-heading" class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">Customer</th>
                <th scope="col">Email</th>
                <th scope="col">Location</th>
                <th scope="col">Registered</th>
                <th scope="col" class="text-center">Orders</th>
                <th scope="col">Last Order</th>
                <th scope="col" class="text-end">Lifetime Spend</th>
              </tr>
            </thead>
            <tbody>
              @foreach($customers as $customer)
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $customer->name }}</div>
                    @if($customer->phone)
                      <small class="text-muted">{{ $customer->phone }}</small>
                    @endif
                  </td>
                  <td>{{ $customer->email }}</td>
                  <td>
                    @if($customer->shipping_city || $customer->shipping_country)
                      <span class="small">{{ collect([$customer->shipping_city, $customer->shipping_country])->filter()->join(', ') }}</span>
                    @else
                      <span class="text-muted small">&mdash;</span>
                    @endif
                  </td>
                  <td><span class="small text-muted">{{ $customer->created_at?->format('M d, Y') }}</span></td>
                  <td class="text-center">
                    <span class="badge bg-body-secondary text-body border">{{ $customer->orders_count }}</span>
                  </td>
                  <td>
                    @if($customer->orders_max_created_at)
                      <span class="small text-muted">{{ \Illuminate\Support\Carbon::parse($customer->orders_max_created_at)->format('M d, Y') }}</span>
                    @else
                      <span class="text-muted small">Never</span>
                    @endif
                  </td>
                  <td class="text-end fw-semibold">
                    ${{ number_format((float) ($customer->lifetime_spend ?? 0), 2) }}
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
    {{ $customers->links() }}
  </div>
@endsection
