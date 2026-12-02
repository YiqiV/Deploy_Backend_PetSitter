@extends('layouts.app')

@section('title', 'PetCare | Login')
@section('body-class', 'login-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
  <main class="shell no-nav login-shell">
     <a class="login-back" href="{{ url('/') }}" aria-label="Back to splash">←</a>
     
     <div class="login-mark"><div class="login-logo">🐾</div><div class="brand">Pet<span>Care</span></div></div>
     
     <section class="login-heading">
       <span class="login-kicker">WELCOME TO PETCARE</span>
       <h1 id="loginTitle">Welcome back!</h1>
       <p class="muted" id="loginSubtitle">Sign in to continue caring for your pet.</p>
     </section>
    
     <form id="authForm" novalidate>
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>
      </div>
      
      <div class="field">
        <div class="label-row">
          <label for="password">Password</label>
          <button class="text-button" id="forgotPassword" type="button">Forgot password?</button>
        </div>
        <div class="password-wrap">
          <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" minlength="6" required>
          <button class="show-password" id="togglePassword" type="button" aria-label="Show password">Show</button>
        </div>
      </div>
      
      <p class="auth-message" id="authMessage" role="status" aria-live="polite"></p>
      
      <button class="btn full login-submit" id="submitAuth" type="submit">Login <span aria-hidden="true">→</span></button>
     </form>

     <p class="login-switch">Don't have an account? <a href="{{ url('/register') }}" style="text-decoration: none; font-weight: bold; color: inherit;">Create account</a></p>
   </main>
@endsection

@push('scripts')
<script>
(() => {
  const $ = id => document.getElementById(id);
  
  function message(text, type='error') { 
      const el=$('authMessage'); 
      el.textContent=text; 
      el.className='auth-message '+type; 
  }

  $('authForm').addEventListener('submit', e => {
    e.preventDefault();
    const email=$('email').value.trim(), password=$('password').value;
    
    if (!email || !$('email').checkValidity()) { message('Please enter a valid email address.'); $('email').focus(); return; }
    if (password.length < 6) { message('Password must contain at least 6 characters.'); $('password').focus(); return; }

    message('Processing...', 'info');

    fetch('/api/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ email: email, password: password })
    })
    .then(async res => {
        const data = await res.json();
        if (res.ok) {
            localStorage.setItem('token', data.access_token); 
            message('Login successful. Opening PetCare…', 'success');
            setTimeout(() => { window.location.href='/home'; }, 500);
        } else {
            message(data.message || 'Email atau password salah.', 'error');
        }
    })
    .catch(err => { message('Server error. Please try again.', 'error'); });
  });

  $('togglePassword').addEventListener('click', () => { 
      const input=$('password'); 
      const show=input.type==='password'; 
      input.type=show?'text':'password'; 
      $('togglePassword').textContent=show?'Hide':'Show'; 
  });
  
  $('forgotPassword').addEventListener('click', () => message('Password reset is not connected yet.', 'info'));
})();
</script>
@endpush