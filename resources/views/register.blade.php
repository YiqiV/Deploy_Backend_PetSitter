@extends('layouts.app')

@section('title', 'PetCare | Register')

@section('body-class', 'login-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
<main class="shell login-shell register-shell">

    <a href="{{ url('/login') }}" class="login-back">‹</a>

    <div class="login-mark">
      <div class="login-logo">🐾</div>
      <h2>PetCare</h2>
    </div>

    <section class="login-heading">
      <div class="login-kicker">CREATE ACCOUNT</div>
      <h1>Let's get started!</h1>
      <p class="sub">Create an account to give your pet the best care.</p>
    </section>

    <form id="registerForm" autocomplete="off">

      <div class="field">
        <label for="registerName">Full Name</label>
        <input type="text" id="registerName" name="name" placeholder="Enter your full name" required>
      </div>

      <div class="field">
        <label for="registerEmail">Email Address</label>
        <input type="email" id="registerEmail" name="email" placeholder="Enter your email" required>
      </div>

      <div class="field">
        <label for="registerPassword">Password</label>
        <div class="password-wrap">
          <input type="password" id="registerPassword" name="password" placeholder="Create a password" required>
          <button type="button" class="show-password" data-password="registerPassword">Show</button>
        </div>
        <p class="field-hint">Use at least 8 characters.</p>
      </div>

      <div class="field">
        <label for="confirmPassword">Confirm Password</label>
        <div class="password-wrap">
          <input type="password" id="confirmPassword" name="password_confirmation" placeholder="Re-enter your password" required>
          <button type="button" class="show-password" data-password="confirmPassword">Show</button>
        </div>
      </div>

      <button type="submit" class="btn full login-submit">Create Account</button>

      <p id="authMessage" class="auth-message"></p>
    </form>

    <p class="login-switch">
      Already have an account?
      <a href="{{ url('/login') }}">Login</a>
    </p>

</main>
@endsection

@push('scripts')
    <script src="{{ asset('js/auth-mockup.js') }}"></script>
    <script src="{{ asset('js/petcare-language.js') }}"></script>
@endpush