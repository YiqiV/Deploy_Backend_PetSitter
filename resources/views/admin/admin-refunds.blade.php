@extends('layouts.app')

@section('title', 'PetCare | Refund')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<div id="adminNavMount"></div><main class="admin-page"><div class="admin-heading"><div><p class="admin-eyebrow">PENANGANAN REFUND</p><h1>Pengajuan Refund</h1><p>Tinjau detail booking dan alasan refund, lalu terima atau tolak pengajuan.</p></div></div><div id="refundQueue"></div></main>
@endsection

@push('scripts')

<script src="{{ asset('js/admin.js') }}"></script>

@endpush

