@extends('layouts.app')

@section('title', 'Login - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
	<section class="py-lg-8 py-5">
		<div class="container text-center">
			<h1 class="display-6 mb-3">Login Into Your Account</h1>
			<p class="text-muted lead mb-4">Fill in the details below to login to your account.</p>
			<a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Browse Products</a>
		</div>
	</section>

	<section class="pb-lg-8 pb-5">
		<div class="container">
			<div class="row justify-content-center">
				<div class="col-lg-8">
					<div class="card rounded-0 border-0 shadow">
						<div class="card-body p-4 p-lg-5">
							<h2 class="h5 mb-4">Login to Your Account</h2>
							<form method="POST" action="{{ route('login') }}">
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
								<div class="row g-3">
									<div class="col-12">
										<label for="login-email" class="form-label">Email</label>
										<input type="email" class="form-control" id="login-email" name="email" value="{{ old('email') }}" placeholder="john.doe@example.com" required>
									</div>
									<div class="col-12">
										<label for="login-password" class="form-label">Password</label>
										<input type="password" class="form-control" id="login-password" name="password" placeholder="Enter your password" required>
									</div>
									<div class="col-12 d-flex justify-content-between align-items-center">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="remember" id="login-remember" value="1" {{ old('remember') ? 'checked' : '' }}>
											<label class="form-check-label" for="login-remember">Remember me</label>
										</div>
										<a href="{{ route('password.request') }}" class="small">Forgot password?</a>
									</div>
								</div>

								<div class="d-flex justify-content-between align-items-center gap-2 mt-4">
									<span class="text-muted small">Don't have an account? <a href="{{ route('register') }}">Register</a></span>
									<button type="submit" class="btn btn-primary">Login</button>
								</div>
							</form>
							@include('auth.partials.google-button')
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
</main>

@endsection
