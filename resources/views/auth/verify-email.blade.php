@extends('layouts.app')

@section('title', 'Verify Email - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
          <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 p-lg-5 text-center">
              <i class="bi bi-envelope-check display-5 text-primary d-block mb-3"></i>
              <h1 class="h3 fw-semibold mb-2">Verify Your Email Address</h1>
              <p class="text-muted mb-4">
                We sent a verification link to <strong>{{ $user->email }}</strong>. Please click that link to verify your account before posting product reviews or accessing Shop Studio.
              </p>

              <div class="d-flex flex-wrap justify-content-center gap-2">
                <form method="POST" action="{{ route('verification.send') }}" class="m-0">
                  @csrf
                  <button type="submit" class="btn btn-dark">Resend Verification Email</button>
                </form>
                <a href="{{ route('account.edit') }}" class="btn btn-outline-secondary">Update Email Address</a>
              </div>

              <div class="mt-4 pt-3 border-top">
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                  @csrf
                  <button type="submit" class="btn btn-link btn-sm text-muted text-decoration-none">Sign out and use another account</button>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
