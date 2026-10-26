@extends('layouts.app')

@section('title', 'PetCare | Pet Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pet-profile.css') }}">
@endpush

@section('content')
    <main class="shell ">
        <div class="topline">
            <a class="back" href={{ route('pets') }}>‹</a>
            <h2 style="margin:0">Pet Profile</h2>
            <a class="small" href="#">Edit</a>
        </div>
        <div class="center">
        <img class="photo" style="height:220px;max-width:270px"
            src="{{ asset('assets/milo-lands.jpg') }}" alt="Milo"
            onerror="this.onerror=null;this.src='{{ asset('assets/milo.jpg') }}'">
        <h1 style="margin-top:16px">Milo</h1>
        <p class="sub">Golden Retriever · 2 years</p>
        <span class="pill">Currently in care</span>
        </div>
            <div class="tabbar">
                <span class="active">About</span>
                <span>Care Needs</span>
            </div>
            <div class="card">
                <div class="summary-line">
                    <span class="muted">Weight</span>
                    <strong>28 kg</strong>
                </div>
                <div class="divider"></div>
                <div class="summary-line">
                    <span class="muted">Personality</span>
                    <strong>Friendly, active</strong>
                </div>
                <div class="divider"></div>
                <div class="summary-line">
                    <span class="muted">Special Needs</span>
                    <strong>None</strong>
                </div>
                <div class="divider"></div>
                <h3>Notes</h3>
                <p class="sub">Loves playing with balls and gets anxious with loud noises.</p>
            </div>
            <a class="btn full" href={{ route('find-sitter') }}>Find a Pet Sitter</a>
    </main>
        <nav class="bottom-nav">
            <a href="{{ route('home') }}"><span class="navicon">⌂</span>Home</a>
            <a href="{{ route('bookings') }}"><span class="navicon">▣</span>Booking</a>
            <a class="active" href="{{ route('pets') }}"><span class="navicon">🐾</span>My Pets</a>
            <a href="{{ route('messages') }}"><span class="navicon">✉</span>Message</a>
            <a href="{{ route('profile') }}"><span class="navicon">♙</span>Profile</a>
        </nav>
@endsection
