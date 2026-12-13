@extends('layouts.app')

@section('title', 'PetCare | Transaksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">PEMANTAUAN PEMBAYARAN</p><h1>Transaksi</h1><p>Status pembayaran QRIS diperbarui otomatis oleh sistem.</p></div></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Booking ID</th><th>Hewan</th><th>Metode</th><th>Nominal</th><th>Status Pembayaran</th><th>Tanggal</th><th>Detail</th></tr></thead><tbody id="paymentsRows"></tbody></table></div></section><p class="admin-note">Admin tidak melakukan persetujuan atau validasi pembayaran manual. Tindak lanjut hanya untuk transaksi yang bermasalah.</p></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}"></script>

@endpush

