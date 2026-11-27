@extends('layouts.admin')

@section('title', 'Users & Roles - Admin Console - Furnish')
@section('workspace_section', 'Users & Roles')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Access Control</span>
      <h1 class="h3 fw-semibold mb-1">Users &amp; Role Governance</h1>
      <p class="text-muted mb-0">Assign Customer, Shop Owner, and Administrator portal access.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.users.index') }}"
         class="admin-subnav-link {{ $roleFilter === '' ? 'is-active' : '' }}">
        All ({{ (int) $roleCounts->sum() }})
      </a>
      <a href="{{ route('admin.users.index', ['role' => \App\Models\User::ROLE_ADMIN]) }}"
         class="admin-subnav-link {{ $roleFilter === \App\Models\User::ROLE_ADMIN ? 'is-active' : '' }}">
        Admin ({{ (int) ($roleCounts[\App\Models\User::ROLE_ADMIN] ?? 0) }})
      </a>
      <a href="{{ route('admin.users.index', ['role' => \App\Models\User::ROLE_SHOP_OWNER]) }}"
         class="admin-subnav-link {{ $roleFilter === \App\Models\User::ROLE_SHOP_OWNER ? 'is-active' : '' }}">
        Shop Owners ({{ (int) ($roleCounts[\App\Models\User::ROLE_SHOP_OWNER] ?? 0) }})
      </a>
      <a href="{{ route('admin.users.index', ['role' => \App\Models\User::ROLE_CUSTOMER]) }}"
         class="admin-subnav-link {{ $roleFilter === \App\Models\User::ROLE_CUSTOMER ? 'is-active' : '' }}">
        Customers ({{ (int) ($roleCounts[\App\Models\User::ROLE_CUSTOMER] ?? 0) }})
      </a>
    </div>
  </div>

  <div class="card rounded-3 mb-4">
    <div class="card-body p-3">
      <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
        @if($roleFilter !== '')
          <input type="hidden" name="role" value="{{ $roleFilter }}">
        @endif
        <div class="col-sm-8 col-md-5">
          <input type="text"
                 name="search"
                 value="{{ $search }}"
                 class="form-control form-control-sm"
                 placeholder="Search accounts by name or email...">
        </div>
        <div class="col-auto d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm rounded-2">Search</button>
          @if($search !== '' || $roleFilter !== '')
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Reset</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card rounded-3">
    <div class="card-body p-4">
      <h2 id="users-table-heading" class="visually-hidden">Platform users list</h2>
      @if($users->isEmpty())
        <p class="text-muted mb-0 text-center py-4">No accounts match your filter.</p>
      @else
        <div tabindex="0" role="region" aria-labelledby="users-table-heading" class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">User</th>
                <th scope="col">Email</th>
                <th scope="col">Portal Role</th>
                <th scope="col" class="text-center">Orders</th>
                <th scope="col">Joined</th>
                <th scope="col" class="text-end">Assign Role</th>
              </tr>
            </thead>
            <tbody>
              @foreach($users as $account)
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $account->name }}</div>
                    @if($account->id === auth()->id())
                      <span class="small text-muted">Current session</span>
                    @endif
                  </td>
                  <td>{{ $account->email }}</td>
                  <td>
                    <span class="navbar-role-chip navbar-role-chip-{{ $account->isAdmin() ? 'admin' : ($account->isShopOwner() ? 'owner' : 'customer') }}">
                      {{ $account->roleLabel() }}
                    </span>
                  </td>
                  <td class="text-center">{{ $account->orders_count }}</td>
                  <td><span class="small text-muted">{{ $account->created_at?->format('M d, Y') }}</span></td>
                  <td class="text-end">
                    @if($account->id === auth()->id())
                      <span class="text-muted small">Locked (self)</span>
                    @else
                      <form method="POST" action="{{ route('admin.users.update-role', $account) }}" class="d-inline-flex align-items-center gap-2 m-0">
                        @csrf
                        @method('PATCH')
                        @if($search !== '')
                          <input type="hidden" name="search" value="{{ $search }}">
                        @endif
                        @if($roleFilter !== '')
                          <input type="hidden" name="filter_role" value="{{ $roleFilter }}">
                        @endif
                        <select name="role" class="form-select form-select-sm" style="width: auto;" aria-label="Role for {{ $account->name }}">
                          @foreach(\App\Models\User::ROLES as $roleOption)
                            <option value="{{ $roleOption }}" {{ $account->role === $roleOption ? 'selected' : '' }}>
                              {{ match ($roleOption) {
                                \App\Models\User::ROLE_ADMIN => 'Admin',
                                \App\Models\User::ROLE_SHOP_OWNER => 'Shop Owner',
                                default => 'Customer',
                              } }}
                            </option>
                          @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary btn-sm rounded-2">Update</button>
                      </form>
                    @endif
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
    {{ $users->links() }}
  </div>
@endsection
