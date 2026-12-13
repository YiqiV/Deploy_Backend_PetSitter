@extends('layouts.app')

@section('title', 'PetCare | Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">MANAJEMEN LAYANAN</p><h1>Layanan PetCare</h1><p>Perubahan layanan tersimpan pada data bersama untuk ditampilkan ke Pet Owner.</p></div><button class="admin-button" id="addService">+ Tambah Layanan</button></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Layanan</th><th>Harga</th><th>Fasilitas</th><th>Ketentuan</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="servicesRows"></tbody></table></div></section><div style="text-align:right;margin-top:24px"><button class="admin-button light" id="adminLogout">Keluar</button></div></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}"></script>

@endpush

