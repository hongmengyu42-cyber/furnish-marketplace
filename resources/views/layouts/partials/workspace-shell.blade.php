@php
  $workspaceLabel = $workspace === 'admin' ? 'Admin Console' : 'Shop Studio';
  $workspaceTag = $workspace === 'admin' ? 'Governance' : 'Merchant';
@endphp

<div class="workspace-shell workspace-theme-{{ $workspace }}">
  <aside class="workspace-sidebar d-none d-lg-flex flex-column" aria-label="{{ $workspaceLabel }} navigation">
    <div class="workspace-sidebar-brand">
      @include('layouts.partials.brand')
      <span class="workspace-portal-badge workspace-portal-badge-{{ $workspace }}">{{ $workspaceTag }}</span>
    </div>
    <nav class="workspace-nav" aria-label="{{ $workspaceLabel }} sections">
      @include('layouts.partials.workspace-nav', ['workspace' => $workspace])
    </nav>
  </aside>

  <dialog id="workspace-drawer" class="workspace-drawer d-lg-none" aria-label="{{ $workspaceLabel }} navigation">
    <div class="workspace-drawer-sheet workspace-theme-{{ $workspace }}">
      <div class="workspace-sidebar-brand">
        @include('layouts.partials.brand')
        <button type="button" id="workspace-drawer-close" class="workspace-drawer-close" aria-label="Close navigation menu" autofocus>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" aria-hidden="true">
            <path d="M3.5 3.5l9 9M12.5 3.5l-9 9"/>
          </svg>
        </button>
      </div>
      <nav class="workspace-nav" aria-label="{{ $workspaceLabel }} mobile sections">
        @include('layouts.partials.workspace-nav', ['workspace' => $workspace])
      </nav>
    </div>
  </dialog>

  <div class="workspace-stage">
    <header class="workspace-topbar">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <button type="button"
                id="workspace-drawer-open"
                class="btn btn-outline-primary navbar-action-btn navbar-icon-btn rounded-2 border d-inline-flex d-lg-none align-items-center justify-content-center"
                aria-controls="workspace-drawer"
                aria-expanded="false"
                aria-label="Open {{ $workspaceLabel }} navigation">
          <svg width="18" height="18" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
            <path d="M2.5 4h11M2.5 8h11M2.5 12h11"/>
          </svg>
        </button>
        <div class="workspace-topbar-context">
          <span class="workspace-portal-badge workspace-portal-badge-{{ $workspace }}">{{ $workspaceLabel }}</span>
          <span class="workspace-topbar-divider" aria-hidden="true">/</span>
          <span class="workspace-topbar-section">@yield('workspace_section', 'Workspace')</span>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 navbar-actions navbar-custom workspace-topbar-actions">
        @include('layouts.partials.theme-toggle')
        @auth
          @include('layouts.partials.account-menu', ['portalContext' => $workspace])
        @endauth
      </div>
    </header>

    <main class="workspace-main">
      @if(session('success') || session('error'))
        <div class="container-fluid px-3 px-lg-4 pt-3">
          @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-0" role="alert">
              {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
              {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif
        </div>
      @endif

      <div class="container-fluid px-3 px-lg-4 py-4">
        @yield('content')
      </div>
    </main>

    <footer class="workspace-footer">
      <span>Furnish &middot; {{ $workspaceLabel }}</span>
      <span class="text-muted small">Role-isolated operational workspace</span>
    </footer>
  </div>
</div>
