@extends('layouts.app')

@section('title', 'PetCare | Login')
@section('body-class', 'login-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <style>
        .login-roles{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:14px 0 6px}
        .login-roles button{font:inherit;font-size:11px;color:#45658e;background:#e6f0fc;border:1px solid transparent;border-radius:99px;padding:9px 12px;font-weight:700;cursor:pointer;transition:.18s ease}
        .login-roles button:hover{border-color:#6f94c9;background:#dceafd}
        .login-roles button[aria-pressed="true"]{color:#fff;background:#1f6fe5;border-color:#1f6fe5;box-shadow:0 3px 9px #1f6fe533}
        .login-roles button:focus-visible{outline:3px solid #9fc4ff;outline-offset:2px}
        .login-role-hint{text-align:center;color:#6a7f99;font-size:11px;margin:6px 0 0}
    </style>
@endpush

@section('content')
  <main class="shell login-shell">

    <a href="{{ url('/') }}" class="login-back">‹</a>

    <div class="login-mark">
      <div class="login-logo">🐾</div>
      <h2>PetCare</h2>
    </div>

    <section class="login-heading">
      <div class="login-kicker">PETCARE ACCOUNT</div>
      <h1>Welcome back!</h1>
      <p class="sub">Masuk untuk melanjutkan ke dashboard sesuai akunmu.</p>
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

      <div class="login-roles" role="group" aria-label="Pilih jenis akun">
        <button type="button" class="login-role-option" data-login-role="pet_owner" aria-pressed="true">Login as Pet Owner</button>
        <button type="button" class="login-role-option" data-login-role="pet_sitter" aria-pressed="false">Login as Pet Sitter</button>
        <button type="button" class="login-role-option" data-login-role="admin" aria-pressed="false">Login as Admin</button>
      </div>
      
      <p class="login-role-hint" id="loginRoleHint">Masuk menggunakan akun Pet Owner.</p>
      
      <button type="submit" class="btn full login-submit">Login</button>
      <p id="authMessage" class="auth-message"></p>

    </form>

    <p class="login-switch" id="switchPrompt">
      Pet Owner belum punya akun?
      <a href="{{ url('/register') }}">Register sebagai Pet Owner</a>
    </p>

  </main>
@endsection

@push('scripts')
<script>
(() => {
  const form = document.getElementById('loginForm');
  const messageEl = document.getElementById('authMessage');
  const roleHint = document.getElementById('loginRoleHint');
  const switchPrompt = document.getElementById('switchPrompt');
  
  let selectedRole = 'pet_owner'; 

  document.querySelector('.show-password').addEventListener('click', function() {
    const input = document.getElementById('loginPassword');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    this.textContent = isPassword ? 'Hide' : 'Show';
  });

  const roleButtons = document.querySelectorAll('.login-role-option');
  roleButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      roleButtons.forEach(b => b.setAttribute('aria-pressed', 'false'));
      this.setAttribute('aria-pressed', 'true');

      selectedRole = this.getAttribute('data-login-role');

      let roleName = 'Pet Owner';
      if (selectedRole === 'pet_sitter') { roleName = 'Pet Sitter'; }
      if (selectedRole === 'admin') { roleName = 'Admin'; }
      
      roleHint.textContent = `Masuk menggunakan akun ${roleName}.`;

      if (selectedRole === 'pet_owner') {
        switchPrompt.innerHTML = `Pet Owner belum punya akun? <a href="{{ url('/register') }}">Register sebagai Pet Owner</a>`;
      } else {
        switchPrompt.innerHTML = ''; 
      }
    });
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
        email: document.getElementById('loginEmail').value,
        password: document.getElementById('loginPassword').value,
        role: selectedRole 
      })
    })
    .then(response => response.json().then(data => ({ status: response.status, body: data })))
    .then(res => {
      if (res.status === 200) {
        // Simpan token, role, DAN data user ke localStorage
        localStorage.setItem('token', res.body.access_token);
        localStorage.setItem('role', selectedRole);
        localStorage.setItem('user', JSON.stringify(res.body.user)); 
        
        messageEl.textContent = 'Login successful. Opening PetCare…';
        messageEl.style.color = 'green';
        
        // --- LOGIKA REDIRECT BERDASARKAN ROLE ---
        setTimeout(() => {
            if (selectedRole === 'pet_owner') {
                window.location.href = '/home';
            } else if (selectedRole === 'pet_sitter') {
                window.location.href = '/sitter/dashboard';
            } else if (selectedRole === 'admin') {
                window.location.href = '/admin/dashboard';
            }
        }, 1000);

      } else {
        messageEl.textContent = selectedRole === 'admin'
          ? 'Hanya akun Admin yang dapat login melalui pilihan ini. Pastikan email dan password akun Admin benar.'
          : (res.body.message || 'Email atau password salah.');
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
