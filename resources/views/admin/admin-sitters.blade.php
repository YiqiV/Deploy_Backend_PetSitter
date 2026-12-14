@extends('layouts.app')

@section('title', 'PetCare | Pet Sitter')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">MANAJEMEN TIM</p><h1>Pet Sitter</h1><p>Kelola akun Pet Sitter yang dapat digunakan untuk login.</p></div><button class="admin-button" id="addSitter" type="button">+ Tambah Pet Sitter</button></div><section class="admin-grid admin-sitter-grid" id="sittersGrid" aria-live="polite"></section><p class="admin-note">Akun yang dibuat di sini memiliki role Pet Sitter dan tidak dapat mengakses dashboard Admin.</p><div style="text-align:right;margin-top:24px"><button class="admin-button light" id="adminLogout" type="button">Keluar</button></div></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

