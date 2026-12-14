@extends('layouts.app')

@section('title', 'PetCare | Pet Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pet-profile.css') }}">
@endpush

@section('content')
<main class="shell">
    <div class="topline">
        <a class="back" href="{{ url('/pets') }}" aria-label="Back to My Pets">‹</a>
        <h2 style="margin:0">Pet Profile</h2>
        <a class="small" href="{{ url('/pets') }}">My Pets</a>
    </div>

    <section id="petProfileContent" class="pet-profile-content">
        <div class="card center">Loading pet profile...</div>
    </section>

    <a id="bookPetButton" class="btn full" href="{{ route('bookings') }}" hidden>
        Book a Service
    </a>
</main>

<nav class="bottom-nav">
    <a href="{{ route('home') }}"><span class="navicon">⌂</span>Home</a>
    <a href="{{ route('bookings') }}#bookings"><span class="navicon">▣</span>Booking</a>
    <a class="active" href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>
    <a href="{{ route('messages') }}"><span class="navicon">✉</span>Message</a>
    <a href="{{ route('profile') }}"><span class="navicon">♙</span>Profile</a>
</nav>
@endsection

@push('scripts')
<script>
(() => {
    const token = localStorage.getItem('token');
    const loginUrl = @json(route('login'));
    const content = document.getElementById('petProfileContent');
    const bookButton = document.getElementById('bookPetButton');
    const petId = new URLSearchParams(window.location.search).get('id');

    if (!token) {
        window.location.href = loginUrl;
        return;
    }

    if (!petId) {
        content.innerHTML = `
            <div class="card center">
                <h2>Pet not found</h2>
                <p class="sub">Choose a pet from My Pets first.</p>
                <a class="btn" href="{{ url('/pets') }}">Back to My Pets</a>
            </div>`;
        return;
    }

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]));

    async function loadPet() {
        try {
            const response = await fetch(`/api/pets/${encodeURIComponent(petId)}`, {
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 401) {
                localStorage.removeItem('token');
                window.location.href = loginUrl;
                return;
            }

            if (!response.ok) {
                throw new Error(result.message || 'Could not load this pet profile.');
            }

            const pet = result.data;
            const icons = {
                Dog: '🐶',
                Cat: '🐱',
                Bird: '🐦',
                Rabbit: '🐰',
                Other: '🐾'
            };

            const photo = pet.photo_url
                ? `<img class="photo" src="${escapeHtml(pet.photo_url)}" alt="${escapeHtml(pet.name)}" data-species="${escapeHtml(pet.species)}">`
                : `<div class="pet-profile-emoji">${icons[pet.species] || '🐾'}</div>`;

            content.innerHTML = `
                <div class="center card pet-profile-hero">
                    ${photo}
                    <h1>${escapeHtml(pet.name)}</h1>
                    <p class="sub">
                        ${escapeHtml(pet.breed || pet.species)} · ${escapeHtml(pet.age)}
                    </p>
                    <span class="pill">${escapeHtml(pet.species)}</span>
                </div>

                <div class="card pet-profile-details">
                    <h3>Pet Information</h3>
                    <div class="summary-line">
                        <span class="muted">Animal type</span>
                        <strong>${escapeHtml(pet.species)}</strong>
                    </div>
                    <div class="summary-line">
                        <span class="muted">Breed</span>
                        <strong>${escapeHtml(pet.breed)}</strong>
                    </div>
                    <div class="summary-line">
                        <span class="muted">Age</span>
                        <strong>${escapeHtml(pet.age)}</strong>
                    </div>
                    <div class="summary-line">
                        <span class="muted">Weight</span>
                        <strong>${escapeHtml(pet.weight)} kg</strong>
                    </div>

                    <div class="divider"></div>
                    <h3>Health, Allergies &amp; Medication</h3>
                    <p>${escapeHtml(pet.health || 'No information provided.')}</p>

                    <div class="divider"></div>
                    <h3>Behavior &amp; Care Routine</h3>
                    <p>${escapeHtml(pet.behavior || 'No information provided.')}</p>
                </div>
            `;

content.querySelector('.photo')?.addEventListener('error', event => {
                const icon = {Dog:'🐶', Cat:'🐱', Bird:'🐦', Rabbit:'🐰', Other:'🐾'}[pet.species] || '🐾';
                const fallback = document.createElement('div');
                fallback.className = 'pet-profile-emoji'; fallback.textContent = icon;
                event.currentTarget.replaceWith(fallback);
            }, { once: true });
            document.title = `PetCare | ${pet.name}`;
            bookButton.textContent = `Book a Service for ${pet.name}`;
            bookButton.hidden = false;
        } catch (error) {
            content.innerHTML = `
                <div class="card center" role="alert">
                    <h2>Could not load pet</h2>
                    <p class="sub">${escapeHtml(error.message)}</p>
                    <a class="btn" href="{{ url('/pets') }}">Back to My Pets</a>
                </div>`;
        }
    }

    loadPet();
})();
</script>
@endpush