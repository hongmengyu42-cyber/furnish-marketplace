@include('layouts.partials.header')
<body class="@yield('body_class')">
@include('layouts.partials.navbar')

@if(session('success') || session('error') || (auth()->check() && !auth()->user()->hasVerifiedEmail() && !request()->routeIs('verification.*')))
<div class="container mt-4">
  @if(auth()->check() && !auth()->user()->hasVerifiedEmail() && !request()->routeIs('verification.*'))
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="alert">
      <div class="small mb-0">
        <strong>Verify your email ({{ auth()->user()->email }})</strong> to unlock verified product reviews and studio tools.
      </div>
      <div class="d-flex align-items-center gap-2">
        <form method="POST" action="{{ route('verification.send') }}" class="m-0">
          @csrf
          <button type="submit" class="btn btn-dark btn-sm">Resend Verification Link</button>
        </form>
        <a href="{{ route('account.edit') }}" class="btn btn-outline-dark btn-sm">My Account</a>
      </div>
    </div>
  @endif
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif
</div>
@endif

@yield('content')

@include('layouts.partials.footer')
@include('layouts.partials.sidebar')
@include('layouts.partials.scripts')
</body>
</html>
