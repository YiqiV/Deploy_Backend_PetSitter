@extends('layouts.app')

@section('title', 'PetCare | Dashboard Pet Sitter')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sitter.css') }}">
@endpush

@section('content')
    <div id="sitter-app">
        <div style="padding:30px;color:#71809a;text-align:center;">Memuat tampilan Pet Sitter...</div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/sitter.js') }}"></script>
    
    <script>
        const token = localStorage.getItem('token');
        const role = localStorage.getItem('role');
        if (!token || role !== 'pet_sitter') {
            window.location.replace("{{ url('/login') }}");
        }
    </script>
@endpush