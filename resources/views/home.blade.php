@extends('layouts.app')

@section('title', 'PetCare | Home')
@section('body-class', '') {{-- Sesuaikan jika ada class body khusus --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('content')
  <main class="shell">
    <!-- Greeting -->
    <header class="topline">
      <div>
        <div class="sub" id="homeGreeting">Good morning!</div>
        <h1>Your pet's happiness is our priority</h1>
      </div>
      <a class="profile-shortcut notification-shortcut" href="#" aria-label="Notifications" title="Notifications">
        <span aria-hidden="true">🔔</span><span class="notification-dot" aria-hidden="true"></span>
      </a>
    </header>

    <!-- Welcome Banner -->
    <section class="welcome-banner">
      <div class="banner-content">
        <span class="banner-label">PETCARE SERVICES</span>
        <h2>Care made easy<br>for your pet</h2>
        <p>Quality care, right when<br>your pet needs it.</p>
        <a class="banner-button" href="#">Book a Service <span>→</span></a>
      </div>
      <div class="banner-illustration" aria-hidden="true">
        <span class="banner-paw">🐾</span>
        <span class="banner-pet">🐶</span>
      </div>
    </section>

    <!-- Active Care -->
    <section id="activeCareSection" class="hero" hidden>
      <!-- isi sama seperti aslinya -->
    </section>

    <!-- Upcoming Booking -->
    <section id="upcomingSection" hidden>
      <!-- isi sama seperti aslinya -->
    </section>

    <!-- My Pets -->
    <section class="home-section">
      <div class="section-head">
        <div>
          <h2>My Pets</h2>
          <p class="section-subtitle">Your lovely companions</p>
        </div>
        <a class="small section-link" href="#">See all</a>
      </div>
      <div class="home-pet-list" id="homePetList"></div>
    </section>

    <!-- Popular Services -->
    <section class="home-section">
      <div class="section-head">
        <div>
          <h2>Our Services</h2>
          <p class="section-subtitle">Choose the care your pet needs</p>
        </div>
      </div>
      <div class="service-list">
        <a class="service-item" href="#">
          <div class="service-item-icon sitting-icon">🏡</div>
          <div class="service-item-info">
            <h3>Drop-in Visit</h3>
            <p class="sub">Care for your pet at home</p>
            <span class="service-detail">1–5 hours · 07.00–17.00</span>
          </div>
          <span class="service-arrow">›</span>
        </a>
        <a class="service-item" href="#">
          <div class="service-item-icon house-icon">🐾</div>
          <div class="service-item-info">
            <h3>Pet Care House</h3>
            <p class="sub">A cozy stay for your pet</p>
            <span class="service-detail">Day Care · Overnight Stay</span>
          </div>
          <span class="service-arrow">›</span>
        </a>
      </div>
    </section>

    <!-- Pet Care Tips -->
    <section class="home-section tips-section">
      <!-- isi sama seperti aslinya -->
    </section>
  </main>

  <!-- Bottom Navigation -->
  <nav class="bottom-nav">
    <a class="active" href="{{ url('/home') }}"><span class="navicon">⌂</span>Home</a>
    <a href="#"><span class="navicon">▣</span>Booking</a>
    <a href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>    
    <a href="#"><span class="navicon">✉</span>Message</a>
    <a href="{{ url('/my-profile') }}"><span class="navicon">♙</span>Profile</a>
  </nav>
@endsection

@push('scripts')
<script>
(() => {
  const token = localStorage.getItem('token');
  if (!token) {
    window.location.replace("{{ url('/login') }}");
    return;
  }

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
    const hour = new Date().getHours();
    let timeGreeting = "Good morning";
    if (hour >= 11 && hour < 15) timeGreeting = "Good afternoon";
    else if (hour >= 15 && hour < 18) timeGreeting = "Good evening";
    else if (hour >= 18 || hour < 5) timeGreeting = "Good night";

    const userName = user.name || "Pet Lover";
    document.getElementById('homeGreeting').textContent = `${timeGreeting}, ${userName}!`;
  })
  .catch(error => {
    console.error('Error fetching user data:', error);
  });

  const petList = document.getElementById("homePetList");
  petList.innerHTML = `
    <a class="add-pet-card" href="#">
      <span class="add-pet-icon">＋</span>
      <span>
        <strong>Add your first pet</strong>
        <small class="sub">Create your pet profile</small>
      </span>
    </a>
  `;
})();
</script>
@endpush