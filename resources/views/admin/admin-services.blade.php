@extends('layouts.app')

@section('title', 'PetCare | Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">MANAJEMEN LAYANAN</p><h1>Layanan PetCare</h1><p>Harga dan keterangan yang aktif akan digunakan pada form booking Pet Owner.</p></div><button class="admin-button" id="addService" type="button">+ Tambah Layanan</button></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Layanan</th><th>Harga</th><th>Fasilitas</th><th>Ketentuan</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="servicesRows"><tr><td class="admin-empty" colspan="6">Memuat layanan…</td></tr></tbody></table></div></section><div style="text-align:right;margin-top:24px"><button class="admin-button light" id="adminLogout" type="button">Keluar</button></div></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

