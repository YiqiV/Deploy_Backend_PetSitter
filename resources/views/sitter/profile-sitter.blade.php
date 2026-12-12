@extends('layouts.app')

@section('title', 'PetCare | Sitter Profile')
@section('body-class', 'sitter-profile-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sitter.css') }}">
@endpush

@section('content')
<div class="app">
    <aside class="sidebar">
        <div class="brand">Pet<span>Care</span></div>
        <div class="sitter-tag">Ruang kerja pet sitter</div>
        <nav class="nav">
            <a href="#"><span class="ico">⌂</span>Dashboard</a>
            <a href="#"><span class="ico">▣</span>Daftar Pesanan</a>
            <a href="#"><span class="ico">▦</span>Jadwal</a>
            <a href="#"><span class="ico">✎</span>Catatan Perawatan</a>
            <a href="#"><span class="ico">✉</span>Message</a>
            <a class="active" href="{{ url('/sitter/profile') }}"><span class="ico">◎</span>Profile</a>
        </nav>
        <div class="side-bottom">
            <div class="mini-user">
                <div class="avatar" id="sitterInitial">S</div>
                <div><b id="sidebarName">Pet Sitter</b><small>Pet Sitter</small></div>
            </div>
            <button class="logout" id="logoutButton" type="button">↪ Keluar</button>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <div class="eyebrow">Informasi akun</div>
                <h1 class="page-title">Profile Pet Sitter</h1>
            </div>
            <span class="status complete">Akun Aktif</span>
        </header>

        <section class="profile-layout">
            <div class="profile-card">
                <div class="profile-big" id="profileAvatar">
                    <span id="profileInitial">S</span>
                    <img id="profilePhoto" alt="Foto profil sitter" hidden
                         style="width:90px;height:90px;border-radius:50%;object-fit:cover">
                </div>
                <h3 id="profileName">Memuat profil...</h3>
                <div class="muted">Pet Sitter</div>
                <span class="status complete" style="margin-top:14px">Akun Aktif</span>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h3>Informasi Akun</h3>
                    <span class="muted">Dikelola oleh Admin</span>
                </div>

                <div id="profileMessage" class="notice" hidden></div>

                <div class="field">
                    <label for="sitterName">Nama Pet Sitter</label>
                    <input id="sitterName" type="text" readonly>
                </div>
                <div class="field">
                    <label for="sitterEmail">Email</label>
                    <input id="sitterEmail" type="email" readonly>
                </div>
                <div class="field">
                    <label for="sitterRole">Role</label>
                    <input id="sitterRole" type="text" value="Pet Sitter" readonly>
                </div>
                <div class="field">
                    <label for="sitterStatus">Status Akun</label>
                    <input id="sitterStatus" type="text" value="Aktif" readonly>
                </div>

                <div class="notice">
                    ⓘ Perubahan nama, email, dan informasi akun dilakukan melalui Admin PetCare.
                </div>
            </div>
        </section>
    </main>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const token = localStorage.getItem('token');
    const loginUrl = @json(route('login'));
    const message = document.getElementById('profileMessage');

    if (!token) {
        window.location.href = loginUrl;
        return;
    }

    async function loadProfile() {
        try {
            const response = await fetch('/api/profile', {
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });
            const result = await response.json().catch(() => ({}));

            if (response.status === 401) {
                localStorage.removeItem('token');
                window.location.href = loginUrl;
                return;
            }
            if (!response.ok) {
                throw new Error(result.message || 'Profil tidak dapat dimuat.');
            }

            const user = result.data || result;
            const name = user.name || 'Pet Sitter';
            document.getElementById('profileName').textContent = name;
            document.getElementById('sidebarName').textContent = name;
            document.getElementById('sitterName').value = name;
            document.getElementById('sitterEmail').value = user.email || '';

            const initial = name.trim().charAt(0).toUpperCase() || 'S';
            document.getElementById('profileInitial').textContent = initial;
            document.getElementById('sitterInitial').textContent = initial;

            if (user.photo_url) {
                const photo = document.getElementById('profilePhoto');
                photo.src = user.photo_url;
                photo.hidden = false;
                document.getElementById('profileInitial').hidden = true;
            }
        } catch (error) {
            message.textContent = error.message;
            message.hidden = false;
        }
    }

    document.getElementById('logoutButton').addEventListener('click', async () => {
        try {
            await fetch('/api/logout', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });
        } finally {
            localStorage.removeItem('token');
            window.location.href = loginUrl;
        }
    });

    loadProfile();
})();
</script>
@endpush
