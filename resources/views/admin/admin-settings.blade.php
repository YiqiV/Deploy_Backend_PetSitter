@extends('layouts.app')

@section('title', 'PetCare | Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div id="adminNavMount"></div>
<main class="admin-page">
    <div class="admin-heading">
        <div>
            <p class="admin-eyebrow">PREFERENCES</p>
            <h1>Settings</h1>
            <p>Admin tools and project information.</p>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-head"><h2>Language</h2></div>
        <div class="admin-sitter-row">
            <div style="flex:1">
                <strong>Choose the app language</strong>
                <div class="admin-muted">The selected language is used across PetCare on this browser.</div>
            </div>
            <select class="admin-select" id="adminLanguage" aria-label="Choose the app language">
                <option value="en">English</option>
                <option value="id">Bahasa Indonesia</option>
            </select>
        </div>
    </section>

    <section class="admin-card" style="margin-top:18px">
        <div class="admin-card-head"><h2>Admin utilities</h2></div>
        <div class="admin-sitter-row">
            <div style="flex:1"><strong>Sitter CCTV links</strong><div class="admin-muted">Configure authorized external links for Pet Care House sitters.</div></div>
            <a class="admin-button light" href="{{ url('/admin/sitter-links') }}">Manage links</a>
        </div>
        <div class="admin-sitter-row">
            <div style="flex:1"><strong>Refund requests</strong><div class="admin-muted">Review, approve, reject, or mark refund as returned.</div></div>
            <a class="admin-button light" href="{{ url('/admin/refunds') }}">Open refunds</a>
        </div>
        <div class="admin-sitter-row">
            <div style="flex:1"><strong>Admin session</strong><div class="admin-muted">Sign out from this browser.</div></div>
            <button class="admin-button" id="adminLogout">Sign out</button>
        </div>
    </section>
    <p class="admin-note">PetCare frontend mockup data is stored in this browser using localStorage.</p>
</main>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const languageSelect = document.getElementById('adminLanguage');
            if (!languageSelect) return;

            languageSelect.value = localStorage.getItem('petcareLanguage') || 'en';
            languageSelect.addEventListener('change', () => {
                if (window.PetCareLanguage) {
                    window.PetCareLanguage.set(languageSelect.value);
                } else {
                    localStorage.setItem('petcareLanguage', languageSelect.value);
                    window.location.reload();
                }
            });
        });
    </script>
@endpush
