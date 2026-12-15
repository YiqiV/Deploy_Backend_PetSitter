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
        <span class="pill" id="unreadCount">0 belum dibaca</span>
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
    const unreadCount = document.getElementById('unreadCount');
    const token = localStorage.getItem('token');
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));

    if (!token) {
        window.location.replace("{{ url('/login') }}");
        return;
    }

    let loading = false;
    async function loadNotifications() {
        if (loading || document.visibilityState !== 'visible') return;
        loading = true;
        try {
            const response = await fetch('/api/notifications', {
                headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
            });
            if (response.status === 401) {
                localStorage.removeItem('token');
                window.location.replace("{{ url('/login') }}");
                return;
            }
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Notifikasi gagal dimuat.');
            const list = result.data || [];
            unreadCount.textContent = `${Number(result.unread_count) || 0} belum dibaca`;
            box.innerHTML = list.length ? list.map(n => `
                <a class="card notif-item" href="${escapeHtml(n.url || '/notifications')}" data-notification-id="${escapeHtml(n.id)}" style="text-decoration:none;${n.read_at ? 'opacity:.72' : ''}">
                    <span class="notif-icon">${n.read_at ? '✓' : '🔔'}</span>
                    <div>
                        <strong>${escapeHtml(n.title)}</strong>
                        <p>${escapeHtml(n.message)}</p>
                        <small>${n.created_at ? escapeHtml(new Date(n.created_at).toLocaleString('id-ID')) : ''}</small>
                    </div>
                </a>
            `).join('') : showEmptyState();
        } catch (error) {
            box.innerHTML = `<section class="card notif-empty"><p>${escapeHtml(error.message)}</p></section>`;
        } finally {
            loading = false;
        }
    }

    box.addEventListener('click', async event => {
        const item = event.target.closest('[data-notification-id]');
        if (!item) return;
        event.preventDefault();
        const destination = item.getAttribute('href');
        try {
            await fetch(`/api/notifications/${encodeURIComponent(item.dataset.notificationId)}/read`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
            });
        } finally {
            window.location.href = destination;
        }
    });

    loadNotifications();
    window.setInterval(loadNotifications, 10000);

    function showEmptyState() {
        return `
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
