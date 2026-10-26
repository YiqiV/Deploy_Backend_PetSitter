<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PetCare | Login</title>
  
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/component.css') }}">
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="login-body">
  <main class="shell no-nav login-shell">
    <a class="login-back" href="/splash" aria-label="Back to splash">←</a>
    <div class="login-mark"><div class="login-logo">🐾</div><div class="brand">Pet<span>Care</span></div></div>
    <section class="login-heading"><span class="login-kicker">WELCOME TO PETCARE</span><h1 id="loginTitle">Welcome back!</h1><p class="muted" id="loginSubtitle">Sign in to continue caring for your pet.</p></section>
    <form id="authForm" novalidate>
      <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required></div>
      <div class="field"><div class="label-row"><label for="password">Password</label><button class="text-button" id="forgotPassword" type="button">Forgot password?</button></div><div class="password-wrap"><input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" minlength="6" required><button class="show-password" id="togglePassword" type="button" aria-label="Show password">Show</button></div></div>
      <p class="auth-message" id="authMessage" role="status" aria-live="polite"></p>
      <button class="btn full login-submit" id="submitAuth" type="submit">Login <span aria-hidden="true">→</span></button>
    </form>
    <div class="login-divider"><span></span><small>or continue with</small><span></span></div>
    <div class="grid2 social-buttons"><button class="secondary" id="googleLogin" type="button"><strong class="social-g">G</strong> Google</button><button class="secondary" id="appleLogin" type="button"><strong>●</strong> Apple</button></div>
    <p class="login-switch" id="switchPrompt">Don't have an account? <button id="switchMode" type="button">Create account</button></p>
  </main>

<script>
(() => {
  const $ = id => document.getElementById(id);
  let isRegister = false;

  function message(text, type='error') { 
      const el=$('authMessage'); 
      el.textContent=text; 
      el.className='auth-message '+type; 
  }

  function updateMode() {
    $('loginTitle').textContent = isRegister ? 'Create your account' : 'Welcome back!';
    $('loginSubtitle').textContent = isRegister ? 'Join PetCare and make every day better for your pet.' : 'Sign in to continue caring for your pet.';
    $('submitAuth').innerHTML = (isRegister ? 'Create Account' : 'Login') + ' <span aria-hidden="true">→</span>';
    $('switchPrompt').innerHTML = isRegister ? "Already have an account? <button id='switchMode' type='button'>Log in</button>" : "Don't have an account? <button id='switchMode' type='button'>Create account</button>";
    $('authMessage').textContent='';
    
    $('switchMode').addEventListener('click', () => { isRegister=!isRegister; updateMode(); });
  }

  // Inisialisasi awal
  $('switchMode').addEventListener('click', () => { isRegister=!isRegister; updateMode(); });

  // Tembak API Laravel
  $('authForm').addEventListener('submit', e => {
    e.preventDefault();
    const email=$('email').value.trim(), password=$('password').value;
    
    if (!email || !$('email').checkValidity()) { message('Please enter a valid email address.'); $('email').focus(); return; }
    if (password.length < 6) { message('Password must be at least 6 characters.'); $('password').focus(); return; }

    // Tentukan URL berdasarkan mode
    const url = isRegister ? '/api/register' : '/api/login';
    const payload = { email: email, password: password };
    if (isRegister) { payload.name = email.split('@')[0]; } // Sementara ambil nama dari email

    message('Processing...', 'info');

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(async res => {
        const data = await res.json();
        if (res.ok) {
            localStorage.setItem('token', data.access_token); // Simpan Token
            message(isRegister ? 'Account created! Opening PetCare…' : 'Login successful. Opening PetCare…', 'success');
            setTimeout(() => { window.location.href='/home'; }, 500); // Lempar ke halaman home
        } else {
            message(data.message || 'Authentication failed.', 'error');
        }
    })
    .catch(err => {
        message('Server error. Please try again.', 'error');
    });
  });

  // Fitur tampil/sembunyi password
  $('togglePassword').addEventListener('click', () => { const input=$('password'); const show=input.type==='password'; input.type=show?'text':'password'; $('togglePassword').textContent=show?'Hide':'Show'; });
  
  // Tombol dummy
  $('forgotPassword').addEventListener('click', () => message('Password reset is not connected yet.', 'info'));
  $('googleLogin').addEventListener('click', () => message('Google sign-in is a demo button.', 'info'));
  $('appleLogin').addEventListener('click', () => message('Apple sign-in is a demo button.', 'info'));
})();
</script>
</body>
</html>