@extends('layouts.app')

@section('title', 'PetCare | Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">LAPORAN OPERASIONAL</p><h1>Laporan & Rekapitulasi</h1><p>Unduh rekap transaksi, rating Pet Sitter, dan jadwal yang telah terlaksana.</p></div></div><div class="admin-toolbar"><label class="admin-muted">Dari <input class="admin-input" id="reportStart" type="date"></label><label class="admin-muted">Sampai <input class="admin-input" id="reportEnd" type="date"></label><button class="admin-button" id="applyReportFilter">Terapkan Filter</button></div><section class="admin-summary-grid"><article class="admin-card"><div class="admin-stat-label">Total transaksi berhasil</div><div class="admin-stat-value" id="reportTransactions">0</div></article><article class="admin-card"><div class="admin-stat-label">Total pendapatan tercatat</div><div class="admin-stat-value" id="reportRevenue">Rp0</div></article><article class="admin-card"><div class="admin-stat-label">Sumber data</div><div class="admin-stat-value">PetCare</div><div class="admin-stat-note">Data booking bersama</div></article></section><section class="admin-card" style="margin-bottom:16px"><div class="admin-card-head"><h2>Statistik Rating Pet Sitter</h2><button class="admin-button light" id="downloadRatings">Unduh CSV</button></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Pet Sitter</th><th>Jumlah Rating</th><th>Rata-rata Rating</th></tr></thead><tbody id="ratingRows"></tbody></table></div></section><section class="admin-card" style="margin-bottom:16px"><div class="admin-card-head"><h2>Rekapitulasi Transaksi</h2><button class="admin-button" id="downloadTransactions">Unduh CSV</button></div><p class="admin-muted">Rekap transaksi booking, status pembayaran, dan status refund.</p><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Booking ID</th><th>Hewan</th><th>Pemilik</th><th>Metode</th><th>Nominal</th><th>Status Pembayaran</th><th>Status Refund</th><th>Tanggal</th></tr></thead><tbody id="reportPaymentRows"></tbody></table></div></section><section class="admin-card"><div class="admin-card-head"><h2>Jadwal Pet Sitter Terlaksana</h2><button class="admin-button light" id="downloadSchedules">Unduh CSV</button></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Tanggal</th><th>Pet Sitter</th><th>Pet</th><th>Layanan</th><th>Status</th></tr></thead><tbody id="completedScheduleRows"></tbody></table></div></section><div style="text-align:right;margin-top:24px"><button class="admin-button light" id="adminLogout">Keluar</button></div></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

