@extends('layouts.app')

@section('title', 'PetCare Login')

@section('content')
    <main class="admin-page">
        <p>Mengarahkan ke <a href="{{ url('/login') }}">Login PetCare</a>...</p>
    </main>
@endsection

@push('scripts')
    <script>window.location.replace(@json(url('/login')));</script>
@endpush
