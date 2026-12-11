@extends('layouts.app')

@section('title', 'PetCare | Login')
@section('body-class', 'login-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
  <main class="shell login-shell">

    <a href="{{ url('/') }}" class="login-back">‹</a>

    <div class="login-mark">
      <div class="login-logo">🐾</div>
      <h2>PetCare</h2>
    </div>

    <section class="login-heading">
      <div class="login-kicker">WELCOME BACK</div>
      <h1>Welcome back!</h1>
      <p class="sub">Sign in to continue caring for your pet.</p>
    </section>

    <form id="loginForm" autocomplete="off">

      <div class="field">
        <label for="loginEmail">Email Address</label>
        <input type="email" id="loginEmail" name="email" placeholder="Enter your email" required>
      </div>

      <div class="field">
        <label for="loginPassword">Password</label>
        <div class="password-wrap">
          <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
          <button type="button" class="show-password" data-password="loginPassword">Show</button>
        </div>
      </div>

      <button type="submit" class="btn full login-submit">Login</button>
      <p id="authMessage" class="auth-message"></p>

    </form>

    <p class="login-switch">
      Don't have an account?
      <a href="{{ url('/register') }}">Create account</a>
    </p>

  </main>
@endsection

@push('scripts')
<script>
(() => {
  const form = document.getElementById('loginForm');
  const emailInput = document.getElementById('loginEmail');
  const passwordInput = document.getElementById('loginPassword');
  const messageEl = document.getElementById('authMessage');
  const showBtn = document.querySelector('.show-password');

  showBtn.addEventListener('click', () => {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    showBtn.textContent = type === 'password' ? 'Show' : 'Hide';
  });

   form.addEventListener('submit', (e) => {
    e.preventDefault();
    messageEl.textContent = 'Processing...';
    messageEl.style.color = 'blue';

    fetch('/api/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        email: emailInput.value,
        password: passwordInput.value
      })
    })
    .then(response => response.json().then(data => ({ status: response.status, body: data })))
    .then(res => {
      if (res.status === 200) {
        localStorage.setItem('token', res.body.access_token);
        messageEl.textContent = 'Login successful. Opening PetCare…';
        messageEl.style.color = 'green';
        setTimeout(() => window.location.href = '/home', 1000);
      } else {
        messageEl.textContent = res.body.message || 'Email atau password salah.';
        messageEl.style.color = 'red';
      }
    })
    .catch(err => {
      messageEl.textContent = 'Server error. Please try again.';
      messageEl.style.color = 'red';
    });
  });
})();
</script>
@endpush