@extends('layouts.admin')

@section('title', 'Newsletter Subscribers - Admin Console - Furnish')
@section('workspace_section', 'Subscribers')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Marketing Audience</span>
      <h1 class="h3 fw-semibold mb-1">Newsletter Subscribers</h1>
      <p class="text-muted mb-0">Manage opted-in readers, filter active contacts, and export CSV audiences cleanly.</p>
    </div>
    <a href="{{ route('admin.subscribers.export', ['status' => $status]) }}" class="btn btn-primary btn-sm rounded-2">
      Export CSV ({{ $status === 'all' ? $counts['all'] : ($status === 'unsubscribed' ? $counts['unsubscribed'] : $counts['active']) }})
    </a>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.subscribers.index', ['status' => 'active', 'search' => $search]) }}" class="admin-subnav-link {{ $status === 'active' ? 'is-active' : '' }}">
        Active ({{ $counts['active'] }})
      </a>
      <a href="{{ route('admin.subscribers.index', ['status' => 'unsubscribed', 'search' => $search]) }}" class="admin-subnav-link {{ $status === 'unsubscribed' ? 'is-active' : '' }}">
        Unsubscribed ({{ $counts['unsubscribed'] }})
      </a>
      <a href="{{ route('admin.subscribers.index', ['status' => 'all', 'search' => $search]) }}" class="admin-subnav-link {{ $status === 'all' ? 'is-active' : '' }}">
        All ({{ $counts['all'] }})
      </a>
    </div>

    <form method="GET" action="{{ route('admin.subscribers.index') }}" class="d-flex gap-2 m-0">
      <input type="hidden" name="status" value="{{ $status }}">
      <label for="sub-search" class="visually-hidden">Search subscriber email</label>
      <input type="search" id="sub-search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Filter by email...">
      <button type="submit" class="btn btn-outline-secondary btn-sm rounded-2">Search</button>
    </form>
  </div>

  <div class="card rounded-3">
    <div class="card-body p-4">
      @if($subscribers->isEmpty())
        <p class="text-muted text-center py-4 mb-0">No subscribers match this filter.</p>
      @else
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Email</th>
                <th>Status</th>
                <th>Subscribed</th>
                <th>Unsubscribed</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @foreach($subscribers as $subscriber)
                <tr>
                  <td class="fw-medium">{{ $subscriber->email }}</td>
                  <td>
                    <span class="badge {{ $subscriber->isActive() ? 'bg-success' : 'bg-secondary' }}">
                      {{ $subscriber->isActive() ? 'Active' : 'Unsubscribed' }}
                    </span>
                  </td>
                  <td>{{ $subscriber->subscribed_at?->format('M d, Y H:i') }}</td>
                  <td>{{ $subscriber->unsubscribed_at?->format('M d, Y H:i') ?: '—' }}</td>
                  <td class="text-end">
                    <form method="POST" action="{{ route('admin.subscribers.destroy', $subscriber) }}" class="m-0">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-outline-danger btn-sm rounded-2">Remove</button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $subscribers->links() }}</div>
      @endif
    </div>
  </div>
@endsection
