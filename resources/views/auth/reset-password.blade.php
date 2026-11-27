@extends('layouts.app')

@section('title', 'Reset Password - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <div class="card border-0 shadow rounded-0">
            <div class="card-body p-4 p-lg-5">
              <h1 class="h4 mb-4">Reset Password</h1>

              <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                @if($errors->any())
                  <div class="alert alert-danger">
                    <ul class="mb-0">
                      @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif

                <div class="mb-3">
                  <label for="reset-email" class="form-label">Email Address</label>
                  <input type="email" class="form-control" id="reset-email" name="email" value="{{ old('email', $email) }}" required>
                </div>
                <div class="mb-3">
                  <label for="reset-password" class="form-label">New Password</label>
                  <input type="password" class="form-control" id="reset-password" name="password" minlength="8" required>
                </div>
                <div class="mb-3">
                  <label for="reset-password-confirm" class="form-label">Confirm Password</label>
                  <input type="password" class="form-control" id="reset-password-confirm" name="password_confirmation" minlength="8" required>
                </div>

                <div class="d-grid mt-4">
                  <button type="submit" class="btn btn-primary">Reset Password</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
