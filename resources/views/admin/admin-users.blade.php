@extends('layouts.app')

@section('title', 'PetCare | Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">MANAJEMEN PENGGUNA</p><h1>Pet Owner</h1><p>Lihat informasi akun dan kelola status pengguna.</p></div></div><div class="admin-toolbar"><input class="admin-input owner-search-input" id="ownerSearch" type="search" autocomplete="off" placeholder="Cari nama, email, nomor, atau alamat Pet Owner" aria-label="Cari Pet Owner"></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Nama</th><th>Email</th><th>Nomor Telepon</th><th>Alamat</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="ownersRows"><tr><td class="admin-empty" colspan="6">Memuat akun…</td></tr></tbody></table></div></section><div style="text-align:right;margin-top:24px"><button class="admin-button light" id="adminLogout" type="button">Keluar</button></div></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

