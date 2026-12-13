@extends('layouts.app')

@section('title', 'PetCare | Notifications')
@section('body-class', '') 

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <style>
        .notif-shell{padding:22px 18px 100px}
        .notif-item{display:flex;gap:12px;padding:16px;margin-bottom:12px;border-radius:18px}
        .notif-icon{width:42px;height:42px;border-radius:14px;background:#e9f3ff;color:#2879c9;display:grid;place-items:center;font-size:20px;flex-shrink:0}
        .notif-item p{margin:5px 0 0;color:#71829a;font-size:13px;line-height:1.5}
        .notif-empty{text-align:center;padding:35px 20px}
    </style>
@endpush

@section('content')
<main class="shell notif-shell">
    <header class="topline">
        <a href="{{ url('/home') }}" aria-label="Back">‹</a>
        <h1>Notifications</h1>
    </header>
    
    <div id="notificationList"></div>
</main>

<nav class="bottom-nav">
    <a href="{{ url('/home') }}"><span class="navicon">⌂</span>Home</a>
    <a href="{{ url('/my-booking') }}"><span class="navicon">▣</span>Booking</a>
    <a href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>
    <a href="{{ url('/messages') }}"><span class="navicon">✉</span>Message</a>
    <a href="{{ url('/my-profile') }}"><span class="navicon">♙</span>Profile</a>
</nav>
@endsection

@push('scripts')
<script>
(() => {
    const box = document.getElementById('notificationList');
    const token = localStorage.getItem('token');

    if (!token) {
        window.location.replace("{{ url('/login') }}");
        return;
    }

    box.innerHTML = '<p style="text-align:center; color:#71829a;">Memuat notifikasi...</p>';

    fetch('/api/notifications', {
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
        if (!response.ok) throw new Error('Not Found');
        return response.json();
    })
    .then(res => {
        const list = res.data || [];
        
        if (list.length > 0) {
            box.innerHTML = list.map(n => `
                <article class="card notif-item">
                    <span class="notif-icon">🔔</span>
                    <div>
                        <strong>${n.title}</strong>
                        <p>${n.message}</p>
                    </div>
                </article>
            `).join('');
        } else {
            showEmptyState();
        }
    })
    .catch(err => {
        console.warn('API Notifikasi belum siap. Menampilkan Empty State.');
        showEmptyState();
    });

    function showEmptyState() {
        box.innerHTML = `
            <section class="card notif-empty">
                <div style="font-size:38px">🔔</div>
                <h2>No notifications yet</h2>
                <p>Your booking updates will appear here.</p>
            </section>
        `;
    }
})();
</script>
@endpush