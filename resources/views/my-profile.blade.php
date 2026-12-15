@extends('layouts.app')

@section('title', 'PetCare | My Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/my-profile.css') }}">
@endpush

@section('content')
<main class="shell profile-shell">
  <header class="topline"><div><p class="sub">YOUR ACCOUNT</p><h1>My Profile</h1></div><button class="icon-button" id="openSettings" aria-label="Open settings">⚙</button></header>
  <section class="card profile-card">
    <button class="profile-avatar" id="profileAvatarButton" type="button" aria-label="Change profile photo" title="Change profile photo"><span id="profileAvatarFallback">👤</span><img id="profileAvatarImage" alt="Profile photo" hidden></button>
    <input id="profilePhotoInput" type="file" accept="image/*" hidden>
    <p class="profile-photo-hint">Tap the photo to change it</p>
    <h2 id="profileName">Loading...</h2><p class="sub" id="profileEmail"></p>
    <div class="profile-contact"><p>☎ <span id="profilePhone">Phone not set</span></p><p>⌖ <span id="profileAddress">Address not set</span></p></div>
    <button class="btn secondary" id="editProfile">✎　Edit Profile</button>
    <div class="profile-stats"><div><strong id="petCount">0</strong><span>My Pets</span></div><div><strong id="bookingCount">0</strong><span>Bookings</span></div><div><strong id="activeChatCount">0</strong><span>Active chats</span></div></div>
  </section>
  <h2 class="profile-section-title">Pet care</h2>
  <section class="card profile-menu-card">
    <a class="profile-menu" href="{{ route('pets') }}"><span><i>🐾</i><span><strong>My Pets</strong><small>Manage your pet profiles</small></span></span><b>›</b></a>
    <a class="profile-menu" href="{{ route('bookings') }}#bookings"><span><i>▣</i><span><strong>Booking History</strong><small>Upcoming and past bookings</small></span></span><b>›</b></a>
    <a class="profile-menu" href="{{ route('messages') }}"><span><i>✉</i><span><strong>Messages</strong><small>Chat during active bookings</small></span></span><b>›</b></a>
  </section>
  <h2 class="profile-section-title">Preferences & support</h2>
  <section class="card profile-menu-card">
    <button class="profile-menu" id="openNotifications"><span><i>♧</i><span><strong>Notifications</strong><small>Choose what updates you receive</small></span></span><b>›</b></button>
    <button class="profile-menu" id="openSettingsMenu"><span><i>⚙</i><span><strong>Settings</strong><small>App preferences and privacy</small></span></span><b>›</b></button>
    <button class="profile-menu" id="openHelp"><span><i>?</i><span><strong>Customer Service</strong><small>Chat with PetCare support</small></span></span><b>›</b></button>
    <button class="profile-menu" id="aboutApp"><span><i>♡</i><span><strong>About PetCare</strong><small>Version and app information</small></span></span><b>›</b></button>
  </section>
  <button class="btn logout-button full" id="logoutButton">Log Out</button>
  <p class="profile-footnote">PetCare · Thoughtful care for your best friend</p>
</main>
<nav class="bottom-nav"><a href="{{ route('home') }}"><span class="navicon">⌂</span>Home</a><a href="{{ route('bookings') }}#bookings"><span class="navicon">▣</span>Booking</a><a href="{{ route('pets') }}"><span class="navicon">🐾</span>My Pets</a><a href="{{ route('messages') }}"><span class="navicon">✉</span>Message</a><a class="active" href="{{ route('profile') }}"><span class="navicon">♙</span>Profile</a></nav>
<dialog id="profileDialog" class="profile-dialog"><form method="dialog" id="profileDialogForm"><header><h2 id="dialogTitle">Profile</h2><button class="dialog-close" value="cancel" aria-label="Close">×</button></header><div id="dialogContent"></div><div class="dialog-actions" id="dialogActions"></div></form></dialog>
@endsection

@push('scripts')
<script>
(() => {
  const $ = id => document.getElementById(id);
  const dialog = $('profileDialog');
  const LOGIN_URL = "{{ route('login') }}";

  const token = localStorage.getItem('token');
  let sessionUser = {};
  try { sessionUser = JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) {}
  const role = localStorage.getItem('role') || sessionUser.role;
  if (role === 'admin') { location.replace(@json(url('/admin/dashboard'))); return; }
  if (role === 'pet_sitter') { location.replace(@json(url('/sitter/profile'))); return; }
  if (!token) { location.href = LOGIN_URL; return; }

  const authHeaders = { 'Accept': 'application/json', 'Authorization': 'Bearer ' + token };
  let user = sessionUser;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));

  function goLogin() {
    localStorage.removeItem('token');
    location.href = LOGIN_URL;
  }

  async function api(path, options = {}) {
    const res = await fetch('/api' + path, {
      ...options,
      headers: { ...authHeaders, ...(options.headers || {}) }
    });
    if (res.status === 401) { goLogin(); throw new Error('Unauthorized'); }
    const body = await res.json().catch(() => ({}));
    if (!res.ok) {
      const firstError = body.errors ? Object.values(body.errors)[0][0] : null;
      throw new Error(firstError || body.message || 'Something went wrong.');
    }
    return body.data ?? body;
  }

  // ---------- Tampilan profil ----------
  const avatarImg = $('profileAvatarImage');
  const avatarFallback = $('profileAvatarFallback');
  const photoInput = $('profilePhotoInput');
  avatarImg.addEventListener('error', () => { avatarImg.hidden = true; avatarFallback.hidden = false; });

  function renderUser() {
    $('profileName').textContent = user.name || 'PetCare User';
    $('profileEmail').textContent = user.email || '';
    $('profilePhone').textContent = user.phone || 'Phone not set';
    $('profileAddress').textContent = user.address || 'Address not set';
    const photoUrl = user.photo_url || (user.photo ? `{{ url('/storage') }}/${String(user.photo).split('/').filter(Boolean).join('/')}` : '');
    if (photoUrl) {
      avatarImg.src = photoUrl;
      avatarImg.hidden = false;
      avatarFallback.hidden = true;
    } else {
      avatarImg.removeAttribute('src');
      avatarImg.hidden = true;
      avatarFallback.hidden = false;
    }
    $('petCount').textContent = user.pets_count ?? 0;
    // Booking checkout masih menyimpan booking demo di localStorage. Pakai data
    // database jika sudah ada; kalau belum, tampilkan jumlah milik akun aktif.
    const databaseBookingCount = Number(user.bookings_count ?? 0);
    let localBookingCount = 0;
    try {
      const currentUser = JSON.parse(localStorage.getItem('petcareMockupCurrentUser') || 'null');
      if (currentUser?.email) {
        const suffix = String(currentUser.id || currentUser.email).toLowerCase().replace(/[^a-z0-9_-]/g, '_');
        const savedBookings = JSON.parse(localStorage.getItem(`petcareBookings_${suffix}`) || '[]');
        localBookingCount = Array.isArray(savedBookings) ? savedBookings.length : 0;
      }
    } catch (_) {}
    $('bookingCount').textContent = databaseBookingCount || localBookingCount;
    $('activeChatCount').textContent = user.active_chats_count ?? 0;
  }

  renderUser();
  api('/profile').then(data => { user = { ...sessionUser, ...data }; renderUser(); }).catch(error => {
    const footnote = document.querySelector('.profile-footnote');
    if (footnote) footnote.textContent = `Profil ditampilkan dari sesi login; sinkronisasi gagal: ${error.message}`;
  });

  // ---------- Ganti foto ----------
  $('profileAvatarButton').addEventListener('click', () => photoInput.click());

  photoInput.addEventListener('change', async () => {
    const file = photoInput.files && photoInput.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) {
      alert('Please choose an image file.');
      photoInput.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      alert('Please choose an image smaller than 5 MB.');
      photoInput.value = '';
      return;
    }
    const form = new FormData();
    form.append('photo', file);
    try {
      user = await api('/profile', { method: 'POST', body: form });
      renderUser();
    } catch (e) {
      alert(e.message);
    }
    photoInput.value = '';
  });

  // ---------- Dialog ----------
  function open(title, content, actions = '') {
    $('dialogTitle').textContent = title;
    $('dialogContent').innerHTML = content;
    $('dialogActions').innerHTML = actions;
    dialog.showModal();
  }

  // ---------- Edit profil ----------
  $('editProfile').addEventListener('click', () => {
    open('Edit Profile', `
      <label for="editName">Full name</label>
      <input id="editName" value="${esc(user.name)}" required maxlength="70">
      <label for="editEmail">Email address</label>
      <input id="editEmail" type="email" value="${esc(user.email)}" required maxlength="120">
      <label for="editPhone">Phone number</label>
      <input id="editPhone" type="tel" value="${esc(user.phone || '')}" maxlength="30" placeholder="e.g. 081234567890">
      <label for="editAddress">Address</label>
      <input id="editAddress" value="${esc(user.address || '')}" maxlength="1000" placeholder="Enter your full address">`,
      `<button class="btn secondary" value="cancel">Cancel</button>
       <button class="btn" id="saveProfile" type="button">Save changes</button>`);

    $('saveProfile').onclick = async () => {
      const name = $('editName').value.trim();
      const email = $('editEmail').value.trim().toLowerCase();
      if (!name || !email) { alert('Please enter your name and email.'); return; }
      try {
        user = await api('/profile', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ name, email, phone: $('editPhone').value.trim(), address: $('editAddress').value.trim() })
        });
        renderUser();
        dialog.close();
      } catch (e) {
        alert(e.message);
      }
    };
  });

  // ---------- Settings: bahasa (tersimpan di browser) ----------
  function settings() {
    open('Settings', `
      <div class="profile-option">
        <span><strong>Language</strong><small>Choose the app language</small></span>
        <select id="appLanguage">
          <option value="en" ${localStorage.getItem('petcareLanguage') !== 'id' ? 'selected' : ''}>English</option>
          <option value="id" ${localStorage.getItem('petcareLanguage') === 'id' ? 'selected' : ''}>Bahasa Indonesia</option>
        </select>
      </div>
      <div class="profile-option">
        <span><strong>Privacy</strong><small>Preferences are stored in this browser</small></span>
        <span>🔒</span>
      </div>`,
      `<button class="btn" id="saveSettings" type="button">Save preferences</button>`);

    $('appLanguage').addEventListener('change', () => {
      if (window.PetCareLanguage) window.PetCareLanguage.set($('appLanguage').value);
      else localStorage.setItem('petcareLanguage', $('appLanguage').value);
    });
    $('saveSettings').onclick = () => dialog.close();
  }
  $('openSettings').onclick = settings;
  $('openSettingsMenu').onclick = settings;

  // ---------- Notifikasi (tersimpan di browser) ----------
  $('openNotifications').onclick = () => open('Notifications', `
    <label class="check-option"><input id="bookingNotifs" type="checkbox" ${localStorage.getItem('petcareBookingNotifications') !== 'false' ? 'checked' : ''}> Booking status updates</label>
    <label class="check-option"><input id="chatNotifs" type="checkbox" ${localStorage.getItem('petcareChatNotifications') !== 'false' ? 'checked' : ''}> New chat messages</label>
    <label class="check-option"><input id="careNotifs" type="checkbox" ${localStorage.getItem('petcareCareNotifications') !== 'false' ? 'checked' : ''}> Pet care reminders</label>`,
    `<button class="btn" id="saveNotifications" type="button">Save preferences</button>`);

  // ---------- Customer Service dan About ----------
  $('openHelp').onclick = () => open('Customer Service', `
    <details open><summary>How do I book a sitter?</summary><p>Open Booking, choose a sitter, select your pet and schedule, then finish the checkout.</p></details>
    <details><summary>When can I chat with a sitter?</summary><p>The conversation is available only during the booking's active time and closes when the booking ends.</p></details>
    <details><summary>Where is my pet information stored?</summary><p>Your pet information is saved to your PetCare account.</p></details>`,
    `<button class="btn" value="cancel">Done</button>`);

  $('aboutApp').onclick = () => open('About PetCare', `
    <div class="about-mark">🐾</div>
    <h3>PetCare</h3>
    <p>Version 1.1</p>
    <p class="dialog-note">Helping you find thoughtful care for your best friend.</p>`,
    `<button class="btn" value="cancel">Close</button>`);

  // ---------- Logout ----------
  $('logoutButton').onclick = () => open('Log out?',
    `<p>Are you sure you want to log out?</p>`,
    `<button class="btn secondary" value="cancel">Stay signed in</button>
    <button class="btn logout-confirm" id="confirmLogout" type="button">Log out</button>`);

  dialog.addEventListener('click', async e => {
    if (e.target.id === 'saveNotifications') {
      localStorage.setItem('petcareBookingNotifications', String($('bookingNotifs').checked));
      localStorage.setItem('petcareChatNotifications', String($('chatNotifs').checked));
      localStorage.setItem('petcareCareNotifications', String($('careNotifs').checked));
      dialog.close();
    }
    if (e.target.id === 'confirmLogout') {
      try { await fetch('/api/logout', { method: 'POST', headers: authHeaders }); } catch (_) {}
      goLogin();
    }
  });
})();
</script>
<script src="{{ asset('js/petcare-language.js') }}"></script>
@endpush
