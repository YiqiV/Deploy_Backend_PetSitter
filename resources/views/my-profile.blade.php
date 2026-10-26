@extends('layouts.app')

@section('title', 'PetCare | My Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/my-profile.css') }}">
@endpush

@section('content')
  <main class="shell profile-shell">
  <header class="topline"><div><p class="sub">YOUR ACCOUNT</p><h1>My Profile</h1></div><button class="icon-button" id="openSettings" aria-label="Open settings">⚙</button></header>
  <section class="card profile-card">
    <button class="profile-avatar" id="profileAvatarButton" type="button" aria-label="Change profile photo" title="Change profile photo"><span id="profileAvatarFallback">👩🏻</span><img id="profileAvatarImage" alt="Profile photo" hidden></button>
    <input id="profilePhotoInput" type="file" accept="image/*" hidden>
    <p class="profile-photo-hint">Tap the photo to change it</p>
    <h2 id="profileName">Hannah</h2><p class="sub" id="profileEmail">Hannah123CEO@email.com</p>
    <button class="btn secondary" id="editProfile">✎　Edit Profile</button>
    <div class="profile-stats"><div><strong id="petCount">0</strong><span>My Pets</span></div><div><strong id="bookingCount">0</strong><span>Bookings</span></div><div><strong id="activeChatCount">0</strong><span>Active chats</span></div></div>
  </section>
  <h2 class="profile-section-title">Pet care</h2>
  <section class="card profile-menu-card">
    <a class="profile-menu" href="{{ route( 'pets' ) }}"><span><i>🐾</i><span><strong>My Pets</strong><small>Manage your pet profiles</small></span></span><b>›</b></a>
    <a class="profile-menu" href="{{ route( 'bookings' ) }}"><span><i>▣</i><span><strong>Booking History</strong><small>Upcoming and past bookings</small></span></span><b>›</b></a>
    <a class="profile-menu" href="{{ route( 'messages' ) }}"><span><i>✉</i><span><strong>Messages</strong><small>Chat during active bookings</small></span></span><b>›</b></a>
  </section>
  <h2 class="profile-section-title">Preferences & support</h2>
  <section class="card profile-menu-card">
    <button class="profile-menu" id="openNotifications"><span><i>♧</i><span><strong>Notifications</strong><small>Choose what updates you receive</small></span></span><b>›</b></button>
    <button class="profile-menu" id="openSettingsMenu"><span><i>⚙</i><span><strong>Settings</strong><small>App preferences and privacy</small></span></span><b>›</b></button>
    <button class="profile-menu" id="openHelp"><span><i>?</i><span><strong>Help & Support</strong><small>Frequently asked questions</small></span></span><b>›</b></button>
    <button class="profile-menu" id="aboutApp"><span><i>♡</i><span><strong>About PetCare</strong><small>Version and app information</small></span></span><b>›</b></button>
  </section>
  <button class="btn logout-button full" id="logoutButton">Log Out</button>
  <p class="profile-footnote">PetCare · Thoughtful care for your best friend</p>
</main>
<nav class="bottom-nav"><a href="{{ route('home') }}"><span class="navicon">⌂</span>Home</a><a href="{{ route('bookings') }}"><span class="navicon">▣</span>Booking</a><a href="{{ route('pets') }}"><span class="navicon">🐾</span>My Pets</a><a href="{{ route('messages') }}"><span class="navicon">✉</span>Message</a><a class="active" href="{{ route('profile') }}"><span class="navicon">♙</span>Profile</a></nav>
<dialog id="profileDialog" class="profile-dialog"><form method="dialog" id="profileDialogForm"><header><h2 id="dialogTitle">Profile</h2><button class="dialog-close" value="cancel" aria-label="Close">×</button></header><div id="dialogContent"></div><div class="dialog-actions" id="dialogActions"></div></form></dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/petcare-state.js') }}"></script>
<script>
(() => {
  const $=id=>document.getElementById(id), dialog=$('profileDialog');
  const userKey='petcareDemoUser', petsKey='petcarePets';
  const read=(key,fb)=>{try{return JSON.parse(localStorage.getItem(key))||fb}catch(_){return fb}};
  const user=read(userKey,{name:'Hannah',email:'Hannah123CEO@email.com'});
  const photoKey='petcareProfilePhoto';
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  $('profileName').textContent=user.name||'PetCare User';$('profileEmail').textContent=user.email||'Add your email';
  const avatarImg=$('profileAvatarImage'), avatarFallback=$('profileAvatarFallback'), photoInput=$('profilePhotoInput');
  function renderPhoto(src){if(src){avatarImg.src=src;avatarImg.hidden=false;avatarFallback.hidden=true;}else{avatarImg.removeAttribute('src');avatarImg.hidden=true;avatarFallback.hidden=false;}}
  renderPhoto(read(photoKey,null));
  $('profileAvatarButton').addEventListener('click',()=>photoInput.click());
  photoInput.addEventListener('change',()=>{const file=photoInput.files&&photoInput.files[0];if(!file)return;if(!file.type.startsWith('image/')){alert('Please choose an image file.');photoInput.value='';return;}if(file.size>5*1024*1024){alert('Please choose an image smaller than 5 MB.');photoInput.value='';return;}const reader=new FileReader();reader.onload=()=>{try{localStorage.setItem(photoKey,reader.result);renderPhoto(reader.result);}catch(e){alert('Could not save this photo. Please choose a smaller image.');}};reader.readAsDataURL(file);});
  const pets=read(petsKey,[]), bookings=window.PetCareState.getBookings();$('petCount').textContent=pets.length;$('bookingCount').textContent=bookings.length;$('activeChatCount').textContent=window.PetCareState.activeBookings().length;
  function open(title,content,actions=''){ $('dialogTitle').textContent=title;$('dialogContent').innerHTML=content;$('dialogActions').innerHTML=actions;dialog.showModal(); }
  $('editProfile').addEventListener('click',()=>{open('Edit Profile',`<label for="editName">Full name</label><input id="editName" value="${esc(user.name||'')}" required maxlength="70"><label for="editEmail">Email address</label><input id="editEmail" type="email" value="${esc(user.email||'')}" required maxlength="120">`,`<button class="btn secondary" value="cancel">Cancel</button><button class="btn" id="saveProfile" type="button">Save changes</button>`);$('saveProfile').onclick=()=>{const name=$('editName').value.trim(),email=$('editEmail').value.trim();if(!name||!email){alert('Please enter your name and email.');return;}user.name=name;user.email=email;localStorage.setItem(userKey,JSON.stringify(user));$('profileName').textContent=name;$('profileEmail').textContent=email;dialog.close();};});
  function settings(){open('Settings',`<div class="profile-option"><span><strong>Dark mode</strong><small>Use the darker app appearance</small></span><input id="darkMode" type="checkbox" ${localStorage.getItem('petcareDarkMode')==='true'?'checked':''}></div><div class="profile-option"><span><strong>Privacy</strong><small>Your demo data is stored in this browser</small></span><span>🔒</span></div><p class="dialog-note">This prototype does not connect to a live account or server.</p>`,`<button class="btn" id="saveSettings" type="button">Save preferences</button>`);$('saveSettings').onclick=()=>{localStorage.setItem('petcareDarkMode',String($('darkMode').checked));document.body.classList.toggle('profile-dark', $('darkMode').checked);dialog.close();};}
  $('openSettings').onclick=settings;$('openSettingsMenu').onclick=settings;
  $('openNotifications').onclick=()=>open('Notifications',`<label class="check-option"><input id="bookingNotifs" type="checkbox" ${localStorage.getItem('petcareBookingNotifications')!=='false'?'checked':''}> Booking status updates</label><label class="check-option"><input id="chatNotifs" type="checkbox" ${localStorage.getItem('petcareChatNotifications')!=='false'?'checked':''}> New chat messages</label><label class="check-option"><input id="careNotifs" type="checkbox" ${localStorage.getItem('petcareCareNotifications')!=='false'?'checked':''}> Pet care reminders</label>`,`<button class="btn" id="saveNotifications" type="button">Save preferences</button>`);
  $('dialogContent').addEventListener('click',()=>{});
  $('openHelp').onclick=()=>open('Help & Support',`<details open><summary>How do I book a sitter?</summary><p>Open Booking, choose a sitter, select your pet and schedule, then finish the demo checkout.</p></details><details><summary>When can I chat with a sitter?</summary><p>The conversation is available only during the booking's active time and closes when the booking ends.</p></details><details><summary>Where is my pet information stored?</summary><p>This demo saves information in your browser's local storage.</p></details>`,`<button class="btn" value="cancel">Done</button>`);
  $('aboutApp').onclick=()=>open('About PetCare',`<div class="about-mark">🐾</div><h3>PetCare</h3><p>Version 1.1 · Frontend prototype</p><p class="dialog-note">Helping you find thoughtful care for your best friend.</p>`,`<button class="btn" value="cancel">Close</button>`);
  $('logoutButton').onclick=()=>open('Log out?',`<p>Are you sure you want to log out of this demo account?</p>`,`<button class="btn secondary" value="cancel">Stay signed in</button><button class="btn logout-confirm" id="confirmLogout" type="button">Log out</button>`);
  dialog.addEventListener('click',e=>{if(e.target.id==='saveNotifications'){localStorage.setItem('petcareBookingNotifications',String($('bookingNotifs').checked));localStorage.setItem('petcareChatNotifications',String($('chatNotifs').checked));localStorage.setItem('petcareCareNotifications',String($('careNotifs').checked));dialog.close();}if(e.target.id==='confirmLogout'){localStorage.removeItem(userKey);location.href='{{ route('login') }}';}});
})();
</script>
@endpush