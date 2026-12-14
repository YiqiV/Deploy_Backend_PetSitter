@extends('layouts.app')

@section('title', 'PetCare | Transaksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">PEMANTAUAN PEMBAYARAN</p><h1>Transaksi</h1><p>Daftar pembayaran database dan transaksi demo dari booking Pet Owner.</p></div><button id="refreshPayments" type="button" class="admin-button light">Muat ulang</button></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Booking ID</th><th>Hewan</th><th>Metode</th><th>Nominal</th><th>Status Pembayaran</th><th>Tanggal</th><th>Detail</th></tr></thead><tbody id="paymentsRows"><tr><td class="admin-empty" colspan="7">Memuat transaksi…</td></tr></tbody></table></div></section><p class="admin-note">Transaksi demo lokal hanya dapat dilihat dari browser yang menyimpan booking tersebut.</p></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

