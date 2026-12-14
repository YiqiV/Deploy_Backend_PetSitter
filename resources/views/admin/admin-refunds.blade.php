@extends('layouts.app')

@section('title', 'PetCare | Refund')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">PENANGANAN REFUND</p><h1>Pengajuan Refund</h1><p>Tinjau booking, alasan, dan status permintaan refund Pet Owner.</p></div><button class="admin-button light" type="button" id="refreshRefunds">Muat ulang</button></div><section class="admin-card"><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Booking</th><th>Pemilik</th><th>Hewan</th><th>Tanggal</th><th>Nominal</th><th>Alasan</th><th>Status</th><th>Diajukan</th><th>Aksi</th></tr></thead><tbody id="refundRows"><tr><td class="admin-empty" colspan="9">Memuat pengajuan refund…</td></tr></tbody></table></div></section><p class="admin-note">Pengajuan demo disimpan di browser Pet Owner. Pengajuan dari perangkat atau browser lain tidak muncul di sini dan belum tersimpan ke tabel database.</p></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

@endpush

