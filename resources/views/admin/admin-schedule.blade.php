@extends('layouts.app')

@section('title', 'PetCare | Jadwal')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div>
<main class="admin-page">
    <div class="admin-heading"><div><p class="admin-eyebrow">JADWAL & KAPASITAS</p><h1>Jadwal Pet Sitter</h1><p>Jadwal booking, ketersediaan sitter, dan kapasitas Pet Care House.</p></div></div>
    <section class="admin-section-grid">
        <article class="admin-card">
            <div class="admin-card-head"><h2>Kapasitas Pet Care House</h2></div>
            <form id="capacityForm">
                <label class="admin-stat-label" for="houseCapacity">Kapasitas maksimum (hewan)</label>
                <div class="admin-toolbar" style="margin-top:8px"><input class="admin-input" id="houseCapacity" type="number" min="1" max="500" required><button class="admin-button" type="submit">Simpan Kapasitas</button></div>
            </form>
            <p class="admin-muted" id="capacityUsage" aria-live="polite">Memuat kapasitas…</p>
        </article>
        <article class="admin-card">
            <div class="admin-card-head"><h2>Ketersediaan Pet Sitter</h2></div>
            <div id="sitterAvailability" aria-live="polite"><p class="admin-muted">Memuat daftar sitter…</p></div>
        </article>
    </section>
    <section class="admin-card" style="margin-top:18px">
        <div class="admin-card-head"><h2>Seluruh Jadwal Booking</h2><button id="refreshSchedule" class="admin-button light" type="button">Muat ulang</button></div>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Tanggal</th><th>Waktu</th><th>Pet Sitter</th><th>Hewan</th><th>Layanan</th><th>Status</th></tr></thead><tbody id="scheduleRows"><tr><td class="admin-empty" colspan="6">Memuat jadwal…</td></tr></tbody></table></div>
    </section>
    <p class="admin-note">Perubahan kapasitas dan ketersediaan tersimpan di database. Jadwal menampilkan data booking dari database.</p>
</main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

