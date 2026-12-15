@extends('layouts.app')

@section('title', 'PetCare | Messages')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/messages.css') }}">
@endpush

@section('content')
<main class="shell messages-shell inbox-shell">
    <header class="topline messages-title">
        <div><h1>Messages</h1><p class="sub">Chat with your pet sitter</p></div>
        <span class="messages-mark">✉</span>
    </header>

    <section class="inbox-page">
        <div class="conversation-heading inbox-heading">
            <h2>Active booking chats</h2>
            <span class="pill" id="chatCount">0 chats</span>
        </div>
        <div id="conversationList"></div>
        <div class="inbox-empty-hint" id="inboxEmpty">
            <span>🐾</span>
            <p>Chat will appear automatically when a booking is active. Conversations close when the booking ends.</p>
        </div>
    </section>
</main>

<nav class="bottom-nav">
    <a href="{{ url('/home') }}"><span class="navicon">⌂</span>Home</a>
    <a href="{{ url('/my-booking') }}"><span class="navicon">▣</span>Booking</a>
    <a href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>
    <a class="active" href="{{ url('/messages') }}"><span class="navicon">✉</span>Message</a>
    <a href="{{ url('/my-profile') }}"><span class="navicon">♙</span>Profile</a>
</nav>
@endsection

@push('scripts')
<script>
(() => {
    const token = localStorage.getItem('token');
    let sessionUser = {};
    try { sessionUser = JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) {}
    const role = localStorage.getItem('role') || sessionUser.role;
    const chatRoomUrl = @json(url('/chat-room'));
    if (!token) { window.location.replace(@json(url('/login'))); return; }
    if (role === 'admin') { window.location.replace(@json(url('/admin/dashboard'))); return; }
    if (!['pet_owner', 'owner', 'pet_sitter'].includes(role)) { window.location.replace(@json(url('/login'))); return; }

    const list = document.getElementById('conversationList');
    const chatCount = document.getElementById('chatCount');
    const emptyHint = document.getElementById('inboxEmpty');
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));

    async function loadConversations() {
        try {
            const endpoint = role === 'pet_sitter' ? '/api/bookings/sitter' : '/api/bookings/owner';
            const res = await fetch(endpoint, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json'
                }
            });
            const json = await res.json().catch(() => ({}));
            if (res.status === 401) {
                localStorage.removeItem('token');
                window.location.replace(@json(url('/login')));
                return;
            }
            if (!res.ok) throw new Error(json.message || 'Percakapan gagal dimuat.');
            const bookings = json.data || [];
            const activeBookings = bookings.filter(booking => String(booking.status || '').toLowerCase() === 'active');

            chatCount.textContent = `${activeBookings.length} chat${activeBookings.length === 1 ? '' : 's'}`;
            emptyHint.hidden = activeBookings.length > 0;

            if (activeBookings.length > 0) {
                list.innerHTML = activeBookings.map(booking => {
                    const other = role === 'pet_sitter' ? booking.owner : booking.sitter;
                    const otherName = other?.name || (role === 'pet_sitter' ? 'Pet Owner' : 'Pet Sitter');
                    return `
                    <a class="conversation inbox-conversation" href="${chatRoomUrl}?booking=${encodeURIComponent(booking.id)}">
                        <div class="avatar">${escapeHtml(otherName.slice(0, 1).toUpperCase())}</div>
                        <span class="conversation-copy">
                            <strong>${escapeHtml(otherName)}</strong>
                            <small>${escapeHtml(booking.pet?.name || 'Pet')} · ${escapeHtml(booking.service || 'PetCare')}</small>
                            <em>Booking aktif. Buka percakapan.</em>
                        </span>
                        <span class="conversation-trailing"><span class="online-dot"></span></span>
                    </a>`;
                }).join('');
            } else {
                list.innerHTML = '';
            }
        } catch (err) {
            console.error(err);
            emptyHint.hidden = true;
            list.innerHTML = `<div class="card sub">${escapeHtml(err.message || 'Gagal memuat percakapan.')}</div>`;
        }
    }

    let loading = false;
    const refreshInbox = async () => {
        if (loading || document.visibilityState !== 'visible') return;
        loading = true;
        try { await loadConversations(); }
        finally { loading = false; }
    };
    refreshInbox();
    window.setInterval(refreshInbox, 10000);
})();
</script>
@endpush
