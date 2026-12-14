@extends('layouts.app')

@section('title', 'PetCare | Admin Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
    <div id="adminNavMount"></div>
    
    <main class="admin-page">
        <div class="admin-heading">
            <div>
                <p class="admin-eyebrow">OVERVIEW</p>
                <h1>Selamat datang, Admin 👋</h1>
                <p>Ringkasan operasional PetCare hari ini.</p>
            </div>
            <div class="admin-date">PetCare Admin Dashboard</div>
        </div>
        
        <section class="admin-grid">
            <article class="admin-card">
                <div class="admin-stat-icon">👥</div>
                <div class="admin-stat-label">Pet Owner</div>
                <div class="admin-stat-value" id="statOwners">0</div>
                <div class="admin-stat-note">Akun terdaftar</div>
            </article>
            <article class="admin-card">
                <div class="admin-stat-icon">📋</div>
                <div class="admin-stat-label">Total Booking</div>
                <div class="admin-stat-value" id="statBookings">0</div>
                <div class="admin-stat-note" id="bookingTotalNote">All Pet Owner accounts</div>
            </article>
            <article class="admin-card">
                <div class="admin-stat-icon">🐾</div>
                <div class="admin-stat-label">Booking Berjalan</div>
                <div class="admin-stat-value" id="statActive">0</div>
                <div class="admin-stat-note">Currently in progress</div>
            </article>
            <article class="admin-card">
                <div class="admin-stat-icon">🧑‍💼</div>
                <div class="admin-stat-label">Pet Sitter</div>
                <div class="admin-stat-value" id="statSitters">6</div>
                <div class="admin-stat-note">Registered employee sitters</div>
            </article>
            <article class="admin-card">
                <div class="admin-stat-icon">↩️</div>
                <div class="admin-stat-label">Pengajuan Refund</div>
                <div class="admin-stat-value" id="statRefunds">0</div>
                <div class="admin-stat-note">Waiting for admin action</div>
            </article>
        </section>
        
        <section class="admin-section-grid">
            <article class="admin-card">
                <div class="admin-card-head"><h2>Grafik Booking 6 Bulan Terakhir</h2></div>
                <div class="admin-chart" id="dashboardChart"></div>
            </article>
            <article class="admin-card">
                <div class="admin-card-head"><h2>Transaksi Perlu Tindak Lanjut</h2><span class="admin-status pending" id="issueCount">0</span></div>
                <div id="issueRows"><p class="admin-muted">Tidak ada transaksi bermasalah.</p></div>
            </article>
        </section>
        
        <section class="admin-section-grid">
            <article class="admin-card">
                <div class="admin-card-head"><h2>Booking Terbaru</h2><a href="{{ url('/admin/bookings') }}">Lihat semua →</a></div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Pet</th><th>Layanan</th><th>Tanggal</th><th>Status</th><th>Nominal</th></tr></thead>
                        <tbody id="recentBookings"></tbody>
                    </table>
                </div>
            </article>
            <article class="admin-card">
                <div class="admin-card-head"><h2>Ringkasan Pet Sitter</h2><a href="{{ url('/admin/sitters') }}">Kelola →</a></div>
                <div id="sitterOverview"></div>
            </article>
        </section>
        
        <section class="admin-section-grid">
            <article class="admin-card">
                <div class="admin-card-head"><h2>Ringkasan Transaksi</h2><a href="{{ url('/admin/payments') }}">Lihat transaksi →</a></div>
                <p class="admin-muted">Demo payment transactions recorded by Pet Owner accounts.</p>
                <h2 id="paymentNote">0 paid demo transactions</h2>
                <span class="admin-status paid">QRIS · Demo only</span>
            </article>
            <article class="admin-card">
                <div class="admin-card-head"><h2>Akses Cepat</h2></div>
                <div class="admin-sitter-row"><a href="{{ url('/admin/bookings') }}">Lihat seluruh booking →</a></div>
                <div class="admin-sitter-row"><a href="{{ url('/admin/refunds') }}">Tinjau pengajuan refund →</a></div>
                <div class="admin-sitter-row"><a href="{{ url('/admin/sitter-links') }}">Manage external CCTV links →</a></div>
            </article>
        </section>
        
        <div style="text-align:right;margin-top:24px">
            <button class="admin-button light" id="adminLogout">Keluar</button>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
    {{-- Cek Token --}}
    <script>
        const token = localStorage.getItem('token');
        const role = localStorage.getItem('role');
        if (!token || role !== 'admin') {
            window.location.replace("{{ url('/login') }}");
        }
    </script>
@endpush