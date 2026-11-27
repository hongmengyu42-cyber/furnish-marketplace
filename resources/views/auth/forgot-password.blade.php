@extends('layouts.app')

@section('title', 'Forgot Password - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <div class="card border-0 shadow rounded-0">
            <div class="card-body p-4 p-lg-5">
              <h1 class="h4 mb-2">Forgot Your Password?</h1>
              <p class="text-muted mb-4">Enter your email address and we will send you a password reset link.</p>

              <form method="POST" action="{{ route('password.email') }}">
                @csrf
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
                  <input type="email" class="form-control" id="reset-email" name="email" value="{{ old('email') }}" required>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4">
                  <a href="{{ route('login') }}" class="small">Back to Login</a>
                  <button type="submit" class="btn btn-primary">Send Reset Link</button>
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
