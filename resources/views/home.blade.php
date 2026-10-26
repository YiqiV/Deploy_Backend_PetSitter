<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PetCare | Home</title>
  <!-- Ubah path CSS ke asset() -->
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/component.css') }}">
  <link rel="stylesheet" href="{{ asset('css/home.css') }}">
</head>
<body>
  <main class="shell">
    <div class="topline">
      <div>
        <div class="sub" id="greetingText">Good morning!</div>
        <h1 style="font-size:23px;margin:4px 0">Your pet's happiness is our priority</h1>
      </div>
    </div>

    <section id="activeCareSection" class="hero" hidden>
      <div class="row between"><div><span class="pill">Currently in care</span><h2 id="activePetName" style="margin:12px 0 4px">Your pet</h2><div class="sub" id="activeCareDate"></div></div><span class="avatar" style="display:grid;place-items:center;font-size:28px">🐾</span></div>
      <a class="btn full" style="margin-top:16px" href="/messages">Message sitter</a>
    </section>

    <section id="upcomingSection" hidden>
      <div class="section-head"><h2>Upcoming Pet</h2><a class="small" style="color:var(--blue)" href="/my-booking#bookings">See all</a></div>
      <div id="upcomingBookingCard" class="card booking-card"></div>
    </section>

    <div class="section-head">
      <h2>Find a sitter</h2>
      <span class="small" style="color:var(--blue)">Explore care</span>
    </div>
    <div class="card find-card">
      <h3>Trusted care for your pet</h3>
      <p class="sub">Find a sitter by service, experience, location and schedule.</p>
      <a class="btn full" href="/my-booking#sitters" style="margin-top:14px">Find a Sitter</a>
    </div>
  </main>

  <nav class="bottom-nav">
    <a class="active" href="/home"><span class="navicon">⌂</span>Home</a>
    <a href="/my-booking"><span class="navicon">▣</span>Booking</a>
    <a href="/pets"><span class="navicon">🐾</span>My Pets</a>
    <a href="/messages"><span class="navicon">✉</span>Message</a>
    <a href="/my-profile"><span class="navicon">♙</span>Profile</a>
  </nav>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const token = localStorage.getItem('token');
    
    if (!token) {
        window.location.href = '/login';
        return;
    }

    // Tembak API Dashboard
    fetch('/api/dashboard', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + token
        }
    })
    .then(res => {
        if (res.status === 401) {
            localStorage.removeItem('token');
            window.location.href = '/login';
            throw new Error('Unauthorized');
        }
        return res.json();
    })
    .then(response => {
        const data = response.data;
        
        document.getElementById('greetingText').textContent = 'Good morning, ' + data.user_name + '!';

        // nampilin status "Currently in care" (Active)
        if (data.active_booking) {
            document.getElementById("activeCareSection").hidden = false;
            document.getElementById("activePetName").textContent = data.active_booking.pet;
            document.getElementById("activeCareDate").textContent = 
                data.active_booking.service + ' · ' + data.active_booking.date + ' · ' + data.active_booking.time + '–' + data.active_booking.endTime;
        }

        // nampilin status "Upcoming Pet"
        if (data.upcoming_booking) {
            document.getElementById("upcomingSection").hidden = false;
            const upcomingCard = document.getElementById("upcomingBookingCard");
            upcomingCard.innerHTML = `
                <div class="row">
                    <span class="avatar" style="display:grid;place-items:center;font-size:25px">🐾</span>
                    <div class="grow">
                        <h3>${data.upcoming_booking.pet}</h3>
                        <p class="sub">${data.upcoming_booking.service} · ${data.upcoming_booking.date} at ${data.upcoming_booking.time}</p>
                        <p class="sub">Sitter: ${data.upcoming_booking.sitterName}</p>
                    </div>
                    <a class="btn secondary" href="/my-booking#bookings">View</a>
                </div>
            `;
        }
    })
    .catch(err => {
        console.error("Error fetching dashboard:", err);
    });
});
</script>
</body>
</html>