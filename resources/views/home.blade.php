@extends('layouts.app')

@section('title', 'PetCare | Home')
@section('body-class', 'home-body') {{-- Pastikan CSS mu butuh class ini atau tidak --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('content')
  <main class="shell">

    <header class="topline">
      <div>
        <div class="sub" id="homeGreeting">Good morning!</div>
        <h1>Your pet's happiness is our priority</h1>
      </div>

      <a class="profile-shortcut notification-shortcut" href="{{ url('/notifications') }}" aria-label="Notifications" title="Notifications">
        <span aria-hidden="true">🔔</span><span class="notification-dot" id="notificationDot" aria-hidden="true" hidden></span>
      </a>
    </header>

    <section class="welcome-banner">
      <div class="banner-content">
        <span class="banner-label">PETCARE SERVICES</span>
        <h2>Care made easy<br>for your pet</h2>
        <p>Quality care, right when<br>your pet needs it.</p>
        <!-- Link Book a Service -->
        <a class="banner-button" href="{{ url('/my-booking') }}">
          Book a Service <span>→</span>
        </a>
      </div>
      <div class="banner-illustration" aria-hidden="true">
        <span class="banner-paw">🐾</span>
        <span class="banner-pet">🐶</span>
      </div>
    </section>

    <section id="activeCareSection" class="hero" hidden>
      <div class="row between">
        <div>
          <span class="pill">Currently in care</span>
          <h2 id="activePetName" style="margin:12px 0 4px">Your pet</h2>
          <div class="sub" id="activeCareDate"></div>
        </div>
        <span class="avatar pet-avatar">🐾</span>
      </div>
      <a class="btn full" style="margin-top:16px" href="{{ url('/messages') }}">Message sitter</a>
    </section>

    <section id="upcomingSection" hidden>
      <div class="section-head">
        <h2>Upcoming Booking</h2>
        <a class="small section-link" href="{{ url('/my-booking') }}">See all</a>
      </div>
      <div id="upcomingBookingCard" class="card booking-card"></div>
    </section>

    <section class="home-section">
      <div class="section-head">
        <div>
          <h2>My Pets</h2>
          <p class="section-subtitle">Your lovely companions</p>
        </div>
        <!-- Link See all Pets -->
        <a class="small section-link" href="{{ url('/pets') }}">See all</a>
      </div>
      <div class="home-pet-list" id="homePetList"></div>
    </section>

    <section class="home-section">
      <div class="section-head">
        <div>
          <h2>Our Services</h2>
          <p class="section-subtitle">Choose the care your pet needs</p>
        </div>
      </div>
      <div class="service-list" id="petcareServiceList"></div>
    </section>

  </main>

  <dialog id="serviceDialog" class="service-dialog">
    <form method="dialog"><button class="dialog-x" aria-label="Close">×</button></form>
    <div class="service-dialog-icon" id="serviceDialogIcon">🐾</div>
    <p class="eyebrow">PETCARE SERVICE</p><h2 id="serviceDialogTitle">Service</h2>
    <p id="serviceDialogDescription"></p><ul id="serviceDialogFeatures"></ul>
    <p class="service-dialog-note">Continue to My Booking to choose your pet and preferred schedule.</p>
    <!-- Link Book this service di dalam Modal -->
    <a class="btn full" id="serviceBookLink" href="{{ url('/my-booking') }}">Book this service</a>
  </dialog>

  <nav class="bottom-nav">
    <a class="active" href="{{ url('/home') }}">
      <span class="navicon">⌂</span> Home
    </a>
    <a href="{{ url('/my-booking') }}">
      <span class="navicon">▣</span> Booking
    </a>
    <a href="{{ url('/pets') }}">
      <span class="navicon">🐾</span> My Pets
    </a>
    <a href="{{ url('/messages') }}">
      <span class="navicon">✉</span> Message
    </a>
    <a href="{{ url('/my-profile') }}">
      <span class="navicon">♙</span> Profile
    </a>
  </nav>
@endsection

@push('scripts')
<script>
(() => {
  const $ = id => document.getElementById(id);
  const token = localStorage.getItem('token');

  if (!token) {
    window.location.replace("{{ url('/login') }}");
    return;
  }

  const notificationDot = document.getElementById('notificationDot');
  let loadingNotifications = false;
  async function refreshNotificationBadge() {
    if (loadingNotifications || document.visibilityState !== 'visible') return;
    loadingNotifications = true;
    try {
      const response = await fetch('/api/notifications', {
        headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
      });
      if (!response.ok) return;
      const result = await response.json();
      const count = Number(result.unread_count) || 0;
      notificationDot.hidden = count === 0;
      const label = count ? `${count} unread notifications` : 'No unread notifications';
      document.querySelector('.notification-shortcut')?.setAttribute('aria-label', label);
      document.querySelector('.notification-shortcut')?.setAttribute('title', label);
    } catch (_) {
      // Notification badge is non-blocking; the notification page shows errors.
    } finally {
      loadingNotifications = false;
    }
  }
  refreshNotificationBadge();
  window.setInterval(refreshNotificationBadge, 10000);

  fetch('/api/user', {
    method: 'GET',
    headers: {
      'Authorization': `Bearer ${token}`,
      'Accept': 'application/json'
    }
  })
  .then(response => {
    if (response.status === 401) {
      localStorage.removeItem('token');
      window.location.replace("{{ url('/login') }}");
      throw new Error('Unauthorized');
    }
    return response.json();
  })
  .then(user => {
    const role = user.role === 'owner' ? 'pet_owner' : user.role;
    if (role === 'admin') {
      window.location.replace("{{ url('/admin/dashboard') }}");
      return;
    }
    if (role === 'pet_sitter') {
      window.location.replace("{{ url('/sitter/dashboard') }}");
      return;
    }
    if (role !== 'pet_owner') {
      window.location.replace("{{ url('/login') }}");
      return;
    }

    const hour = new Date().getHours();
    let timeGreeting = "Good morning";
    if (hour >= 11 && hour < 15) timeGreeting = "Good afternoon";
    else if (hour >= 15 && hour < 18) timeGreeting = "Good evening";
    else if (hour >= 18 || hour < 5) timeGreeting = "Good night";

    const userName = user.name || "Pet Lover";
    $("homeGreeting").textContent = `${timeGreeting}, ${userName}!`;
    loadHomePets();
  })
  .catch(err => console.error(err));

const petList = $("homePetList");

const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;'
}[char]));

async function loadHomePets() {
  try {
    const response = await fetch('/api/pets', {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json'
      }
    });

    if (response.status === 401) {
      localStorage.removeItem('token');
      window.location.replace("{{ url('/login') }}");
      return;
    }

    const result = await response.json();

    if (!response.ok) {
      throw new Error(result.message || 'Data hewan gagal dimuat.');
    }

    const pets = result.data || [];
    const icons = {
      Dog: '🐶',
      Cat: '🐱',
      Bird: '🐦',
      Rabbit: '🐰',
      Other: '🐾'
    };

    if (pets.length === 0) {
      petList.innerHTML = `
        <a class="add-pet-card" href="{{ url('/pets') }}">
          <span class="add-pet-icon">＋</span>
          <span>
            <strong>Add your first pet</strong>
            <small class="sub">Create your pet profile</small>
          </span>
        </a>
      `;
      return;
    }

    const cards = pets.slice(0, 3).map(pet => {
      const image = pet.photo_url
        ? `<img src="${escapeHtml(pet.photo_url)}" alt="${escapeHtml(pet.name)}" data-species="${escapeHtml(pet.species)}">`
        : (icons[pet.species] || '🐾');

      return `
        <a class="home-pet-card"
          href="{{ url('/pet-profile') }}?id=${encodeURIComponent(pet.id)}">
          <span class="home-pet-image">${image}</span>
          <span class="home-pet-info">
            <h3>${escapeHtml(pet.name)}</h3>
            <p class="sub">${escapeHtml(pet.breed || pet.species)} · ${escapeHtml(pet.age)}</p>
          </span>
          <span class="home-pet-arrow">›</span>
        </a>
      `;
    }).join('');

    petList.innerHTML = cards + `
      <a class="add-pet-card" href="{{ url('/pets') }}">
        <span class="add-pet-icon">＋</span>
        <span>
          <strong>Add another pet</strong>
          <small class="sub">Manage your pet profiles</small>
        </span>
      </a>
    `;
petList.querySelectorAll('img[data-species]').forEach(image => image.addEventListener('error', () => {
      const icon = {Dog:'🐶', Cat:'🐱', Bird:'🐦', Rabbit:'🐰', Other:'🐾'}[image.dataset.species] || '🐾';
      image.replaceWith(document.createTextNode(icon));
    }, { once: true }));
  } catch (error) {
    petList.innerHTML = `
      <div class="card">${escapeHtml(error.message)}</div>
    `;
  }
}

  const defaultServices = [
    {id:'SRV-001',name:'Drop-in Visit',description:'Pet sitter datang ke rumah pemilik untuk memberi makan, menemani, bermain, dan memastikan kebutuhan dasar hewan terpenuhi.',price:75000,features:'Dilakukan di rumah pemilik · Perawatan 1–5 jam',terms:'1–5 jam · 07.00–17.00'},
    {id:'SRV-002',name:'Pet Care House',description:'Penitipan hewan di PetCare House dengan pemantauan, rutinitas makan, waktu istirahat, dan perawatan siang maupun malam.',price:100000,features:'Day Care atau Overnight Stay · Pengawasan',terms:'Day Care · Overnight Stay'}
  ];
  
  let ownerServices = defaultServices;
  const serviceList = $('petcareServiceList');
  
  if(serviceList) {
    serviceList.innerHTML = ownerServices.map((service,index)=>`
      <button class="service-item service-detail-trigger" type="button" data-service="${String(service.name).replace(/"/g,'&quot;')}">
        <div class="service-item-icon ${index%2?'house-icon':'sitting-icon'}">${index%2?'🐾':'🏡'}</div>
        <div class="service-item-info">
          <h3>${service.name}</h3>
          <p class="sub">${service.description}</p>
          <span class="service-detail">${service.terms||service.features||''} · Rp${Number(service.price||0).toLocaleString('id-ID')}</span>
        </div>
        <span class="service-arrow">›</span>
      </button>
    `).join('');
  }

  document.querySelectorAll('.service-detail-trigger').forEach(card=>{
    card.addEventListener('click',()=>{
      const name=card.dataset.service;
      const service=ownerServices.find(x=>x.name===name)||defaultServices.find(x=>x.name===name)||{};
      
      $('serviceDialogIcon').textContent=name.toLowerCase().includes('house')?'🐾':'🏡'; 
      $('serviceDialogTitle').textContent=name;
      $('serviceDialogDescription').textContent=service.description||'Informasi layanan PetCare.';
      
      const features=String(service.features||service.terms||'').split(/[·,]/).map(x=>x.trim()).filter(Boolean);
      $('serviceDialogFeatures').innerHTML=features.map(x=>`<li>${x}</li>`).join('');
      
      $('serviceBookLink').href=`{{ url('/my-booking') }}`;
      
      $('serviceDialog').showModal();
    });
  });

})();
</script>
@endpush
