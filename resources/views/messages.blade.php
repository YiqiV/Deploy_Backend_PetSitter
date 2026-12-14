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
    const role = localStorage.getItem('role');
    
    if (!token || role !== 'pet_owner') {
        window.location.replace('/login');
    }

    const list = document.getElementById('conversationList');
    const chatCount = document.getElementById('chatCount');
    const emptyHint = document.getElementById('inboxEmpty');

    async function loadConversations() {
        try {
            // Ambil daftar booking milik owner
            const res = await fetch('/api/bookings/owner', {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json'
                }
            });
            const json = await res.json();
            const bookings = json.data || [];

            // Filter hanya yang statusnya Active atau Upcoming
            const activeBookings = bookings.filter(b => ['Active', 'Upcoming'].includes(b.status));

            chatCount.textContent = `${activeBookings.length} chat${activeBookings.length === 1 ? '' : 's'}`;
            emptyHint.hidden = activeBookings.length > 0;

            if (activeBookings.length > 0) {
                list.innerHTML = activeBookings.map(b => `
                    <a class="conversation inbox-conversation" href="/messages/chat/${b.id}">
                        <div class="avatar">${b.sitter ? b.sitter.name[0] : 'S'}</div>
                        <span class="conversation-copy">
                            <strong>${b.sitter ? b.sitter.name : 'Pet Sitter'}</strong>
                            <small>${b.pet ? b.pet.name : 'Pet'} · ${b.service}</small>
                            <em>Booking chat is ready. Say hello!</em>
                        </span>
                        <span class="conversation-trailing"><span class="online-dot"></span></span>
                    </a>
                `).join('');
            } else {
                list.innerHTML = '';
            }
        } catch (err) {
            console.error(err);
            list.innerHTML = '<p class="sub">Gagal memuat percakapan.</p>';
        }
    }

    loadConversations();
})();
</script>
@endpush