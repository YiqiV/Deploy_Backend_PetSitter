@extends('layouts.app')
@section('title', 'PetCare | Daftar Pesanan Sitter')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sitter.css') }}">
@endpush
@section('content')
    <div id="sitter-app"></div>
@endsection
@push('scripts')
    <script src="{{ asset('js/sitter.js') }}"></script>
@endpush