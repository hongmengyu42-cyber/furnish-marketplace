@extends('layouts.admin')

@section('title', 'Merchant Applications - Admin Console - Furnish')
@section('workspace_section', 'Merchant Applications')

@section('content')
  <div class="workspace-page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
    <div>
      <span class="workspace-eyebrow d-block mb-1">Partner Onboarding</span>
      <h1 class="h3 fw-semibold mb-1">Merchant Applications</h1>
      <p class="text-muted mb-0">Review applicant studio pitches and approve qualified merchants to unlock Shop Studio.</p>
    </div>
    <a href="{{ route('admin.shops.index') }}" class="btn btn-outline-secondary btn-sm rounded-2">Partner Shops Directory</a>
  </div>

  <div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('admin.applications.index', ['status' => 'pending']) }}" class="admin-subnav-link {{ $status === 'pending' ? 'is-active' : '' }}">
      Pending ({{ $counts['pending'] }})
    </a>
    <a href="{{ route('admin.applications.index', ['status' => 'approved']) }}" class="admin-subnav-link {{ $status === 'approved' ? 'is-active' : '' }}">
      Approved ({{ $counts['approved'] }})
    </a>
    <a href="{{ route('admin.applications.index', ['status' => 'rejected']) }}" class="admin-subnav-link {{ $status === 'rejected' ? 'is-active' : '' }}">
      Rejected ({{ $counts['rejected'] }})
    </a>
    <a href="{{ route('admin.applications.index', ['status' => 'all']) }}" class="admin-subnav-link {{ $status === 'all' ? 'is-active' : '' }}">
      All ({{ $counts['all'] }})
    </a>
  </div>

  @if($errors->any())
    <div class="alert alert-danger mb-4">
      <ul class="mb-0">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if($applications->isEmpty())
    <div class="card rounded-3">
      <div class="card-body p-5 text-center">
        <p class="text-muted mb-0">No merchant applications in this queue.</p>
      </div>
    </div>
  @else
    <div class="d-grid gap-3">
      @foreach($applications as $application)
        <div class="card rounded-3">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
              <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <h2 class="h5 fw-semibold mb-0">{{ $application->shop_name }}</h2>
                  <span class="badge text-uppercase {{ $application->status === \App\Models\MerchantApplication::STATUS_APPROVED ? 'bg-success' : ($application->status === \App\Models\MerchantApplication::STATUS_REJECTED ? 'bg-danger' : 'admin-badge-warn') }}">
                    {{ $application->status }}
                  </span>
                  @if($application->pickup_enabled)
                    <span class="badge bg-body-secondary text-body border">Walk-in Pickup</span>
                  @endif
                </div>
                <p class="small text-muted mb-1">
                  Applicant: <strong>{{ $application->user?->name }}</strong> ({{ $application->user?->email }}) &middot; {{ $application->phone }}
                </p>
                <p class="small text-muted mb-0">
                  Location: {{ $application->formattedAddress() }}
                  @if($application->delivery_zones)
                    &middot; Zones: {{ $application->delivery_zones }}
                  @endif
                </p>
              </div>
              <small class="text-muted">Submitted {{ $application->created_at->format('M d, Y') }}</small>
            </div>

            <p class="mb-3">{{ $application->pitch }}</p>

            @if($application->status === \App\Models\MerchantApplication::STATUS_PENDING)
              <div class="row g-2 pt-3 border-top">
                <div class="col-md-6">
                  <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="d-flex gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="reviewer_notes" class="form-control form-control-sm" placeholder="Optional welcome note...">
                    <button type="submit" class="btn btn-primary btn-sm text-nowrap rounded-2">Approve &amp; Provision Shop</button>
                  </form>
                </div>
                <div class="col-md-6">
                  <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="d-flex gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="reviewer_notes" class="form-control form-control-sm" placeholder="Required rejection feedback..." required>
                    <button type="submit" class="btn btn-outline-danger btn-sm text-nowrap rounded-2">Reject</button>
                  </form>
                </div>
              </div>
            @elseif(filled($application->reviewer_notes))
              <div class="pt-3 border-top small text-muted">
                <strong>Reviewed {{ $application->reviewed_at?->format('M d, Y') }}:</strong> {{ $application->reviewer_notes }}
              </div>
            @endif
          </div>
        </div>
      @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
      {{ $applications->links() }}
    </div>
  @endif
@endsection
