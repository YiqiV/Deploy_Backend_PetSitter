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
<script>
(() => {
  document.querySelectorAll('.show-password').forEach(button => {
    button.addEventListener('click', function() {
      const targetId = this.getAttribute('data-password');
      const inputField = document.getElementById(targetId);
      
      if (inputField.type === 'password') {
        inputField.type = 'text';
        this.textContent = 'Hide';
      } else {
        inputField.type = 'password';
        this.textContent = 'Show';
      }
    });
  });

  const form = document.getElementById('registerForm');
  const messageEl = document.getElementById('authMessage');

  form.addEventListener('submit', (e) => {
    e.preventDefault();

    const name = document.getElementById('registerName').value;
    const email = document.getElementById('registerEmail').value;
    const password = document.getElementById('registerPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    if (password !== confirmPassword) {
      messageEl.textContent = 'Password dan Confirm Password tidak cocok!';
      messageEl.style.color = 'red';
      return;
    }

    messageEl.textContent = 'Processing...';
    messageEl.style.color = 'blue';

    fetch('/api/register', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        name: name,
        email: email,
        password: password,
        password_confirmation: confirmPassword
      })
    })
    .then(response => response.json().then(data => ({ status: response.status, body: data })))
    .then(res => {
      if (res.status === 200 || res.status === 201) {
        messageEl.textContent = 'Akun berhasil dibuat! Mengalihkan ke Login...';
        messageEl.style.color = 'green';
        setTimeout(() => window.location.href = '/login', 1500);
      } else {
        let errorMsg = res.body.message || 'Gagal mendaftar.';
        if (res.body.errors) {
           errorMsg = Object.values(res.body.errors)[0][0];
        }
        messageEl.textContent = errorMsg;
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