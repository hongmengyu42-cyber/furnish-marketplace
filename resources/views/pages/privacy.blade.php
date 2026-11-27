@extends('layouts.app')

@section('title', 'Privacy Policy - Furnish')
@section('body_class', 'font-sans text-gray-800')

@section('content')
<main>
  <section class="py-lg-8 py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <h1 class="display-6 mb-4">Privacy Policy</h1>
          <p class="text-muted">At Furnish, we respect your privacy and protect the personal information you share when browsing our store, placing an order, or contacting customer support.</p>
          <h2 class="h5 mt-4">Information We Collect</h2>
          <p class="text-muted">We collect account details, shipping addresses, order history, and contact inquiries strictly to fulfill orders, provide support, and send updates you opt into.</p>
          <h2 class="h5 mt-4">Data Security</h2>
          <p class="text-muted">Passwords are stored using cryptographic hashing, and payment processing uses encrypted gateway channels. You may update your saved details anytime from your account page.</p>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
