@extends('layouts.app')

@section('title', 'PetCare | My Pets')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pets.css') }}">
@endpush

@section('content')
<main class="shell pets-shell">
    <header class="topline">
        <div>
            <h1>My Pets</h1>
            <p class="sub">Manage your lovely companions</p>
        </div>
        <span id="petCount" class="pill">0 pets</span>
    </header>

    <div id="petMessage" class="card" role="status" hidden></div>

    <section id="petList" class="pet-list" aria-live="polite">
        <div class="card center">Loading pets...</div>
    </section>

    <button class="btn full" id="showPetForm" type="button">
        ＋ Add New Pet
    </button>

    <form id="addPetForm" class="card add-pet-form"
          enctype="multipart/form-data" hidden>
        <h2 id="petFormTitle">Add your pet</h2>

        <div class="field">
            <label for="newPetName">Pet name</label>
            <input id="newPetName" name="name" maxlength="40" required>
        </div>

        <div class="field">
            <label for="newPetSpecies">Animal</label>
            <select id="newPetSpecies" name="species" required>
                <option value="" selected disabled>Choose animal</option>
                <option value="Dog">Dog</option>
                <option value="Cat">Cat</option>
                <option value="Bird">Bird</option>
                <option value="Rabbit">Rabbit</option>
                <option value="Other">Other</option>
            </select>
        </div>

        <div class="field">
            <label for="newPetBreed">Breed</label>
            <input id="newPetBreed" name="breed" maxlength="50" required>
        </div>

        <div class="field">
            <label for="newPetAge">Age</label>
            <input id="newPetAge" name="age" maxlength="30"
                   placeholder="e.g. 1 Year" required>
        </div>

        <div class="field">
            <label for="newPetWeight">Weight (kg)</label>
            <input id="newPetWeight" name="weight" type="number"
                   min="0.1" max="200" step="0.1" required>
        </div>

        <div class="field">
            <label for="newPetHealth">Health, allergies &amp; medication</label>
            <textarea id="newPetHealth" name="health" rows="3" maxlength="1000" placeholder="Write None if not applicable" required></textarea>
        </div>

        <div class="field">
            <label for="newPetBehavior"> Behavior &amp; care routine </label>
            <textarea id="newPetBehavior" name="behavior" rows="3" maxlength="1000" placeholder="Describe behavior and care routine" required></textarea>
        </div>

        <div class="field">
            <label for="newPetPhoto">Pet photo (optional)</label>
            <input id="newPetPhoto" name="photo" type="file"
                   accept="image/jpeg,image/png,image/webp">
            <small id="petPhotoHint">Choose a new image to replace the current photo (JPG, PNG, or WEBP; max 2 MB).</small>

            <img id="petPhotoPreview"
                 alt="Pet photo preview"
                 hidden
                 style="width:120px;height:120px;object-fit:cover;border-radius:12px;margin-top:10px">
        </div>

        <div class="pet-form-actions">
            <button class="btn secondary" id="cancelPetForm" type="button">
                Cancel
            </button>
            <button class="btn" id="savePetButton" type="submit">
                Save Pet
            </button>
        </div>
    </form>

    <p class="pet-storage-note">Your pets are saved to your PetCare account.</p>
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
    let sessionUser = {};
    try { sessionUser = JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) {}
    const role = localStorage.getItem('role') || sessionUser.role;
    if (role === 'admin') { window.location.replace(@json(url('/admin/dashboard'))); return; }
    if (role === 'pet_sitter') { window.location.replace(@json(url('/sitter/dashboard'))); return; }
    const list = document.getElementById('petList');
    const count = document.getElementById('petCount');
    const message = document.getElementById('petMessage');
    const form = document.getElementById('addPetForm');
    const photoInput = document.getElementById('newPetPhoto');
    const photoPreview = document.getElementById('petPhotoPreview');
    const saveButton = document.getElementById('savePetButton');
    const formTitle = document.getElementById('petFormTitle');
    let editingPetId = null;
    let currentPets = [];

    if (!token) {
        window.location.href = loginUrl;
        return;
    }

    const headers = {
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`
    };

    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));

    async function api(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: { ...headers, ...(options.headers || {}) }
        });

        const result = await response.json().catch(() => ({}));

        if (response.status === 401) {
            localStorage.removeItem('token');
            window.location.href = loginUrl;
            throw new Error('Please log in again.');
        }

        if (!response.ok) {
            const firstError = result.errors
                ? Object.values(result.errors)[0]?.[0]
                : null;
            throw new Error(firstError || result.message || 'Request failed.');
        }

        return result;
    }

    function showMessage(text) {
        message.textContent = text;
        message.hidden = false;
    }

    function renderPets(pets) {
        currentPets = pets;
        count.textContent = `${pets.length} ${pets.length === 1 ? 'pet' : 'pets'}`;

        if (!pets.length) {
            list.innerHTML = `
                <div class="card empty-pets">
                    <div>🐾</div>
                    <h3>No pets yet</h3>
                    <p class="sub">Add your first pet to start booking a sitter.</p>
                </div>`;
            return;
        }

        const icons = { Dog: '🐶', Cat: '🐱', Bird: '🐦', Rabbit: '🐰', Other: '🐾' };

        list.innerHTML = pets.map(pet => `
            <article class="card pet-card">
                <a class="pet-card-open"
                   href="{{ url('/pet-profile') }}?id=${encodeURIComponent(pet.id)}">
                    <div class="pet-card-emoji">
                        ${pet.photo_url
                            ? `<img class="pet-card-photo"
                                    src="${esc(pet.photo_url)}"
                                    alt="${esc(pet.name)}" data-species="${esc(pet.species)}">`
                            : (icons[pet.species] || '🐾')}
                    </div>
                    <div class="pet-card-info">
                        <h3>${esc(pet.name)}</h3>
                        <p class="sub">${esc(pet.breed || pet.species)} · ${esc(pet.age)}</p>
                        <span class="pill">${esc(pet.species)}</span>
                        <small class="pet-view-hint">Lihat detail hewan →</small>
                    </div>
                </a>
                <button class="edit-pet" type="button" data-edit-id="${esc(pet.id)}">Edit</button>
                <button class="remove-pet" type="button"
                        data-delete-id="${esc(pet.id)}"
                        data-pet-name="${esc(pet.name)}">×</button>
            </article>
        `).join('');

list.querySelectorAll('.pet-card-photo').forEach(image => image.addEventListener('error', () => {
            const icon = {Dog:'🐶', Cat:'🐱', Bird:'🐦', Rabbit:'🐰', Other:'🐾'}[image.dataset.species] || '🐾';
            image.replaceWith(document.createTextNode(icon));
        }, { once: true }));

        list.querySelectorAll('[data-delete-id]').forEach(button => {
            button.addEventListener('click', async () => {
                if (!confirm(`Remove ${button.dataset.petName}?`)) return;

                try {
                    await api(`/api/pets/${button.dataset.deleteId}`, {
                        method: 'DELETE'
                    });
                    await loadPets();
                    showMessage('Pet removed.');
                } catch (error) {
                    showMessage(error.message);
                }
            });
        });

        list.querySelectorAll('[data-edit-id]').forEach(button => {
            button.addEventListener('click', () => {
                const pet = currentPets.find(item => String(item.id) === button.dataset.editId);
                if (!pet) return;
                editingPetId = pet.id;
                formTitle.textContent = `Edit ${pet.name}`;
                saveButton.textContent = 'Save Changes';
                form.elements.name.value = pet.name || '';
                form.elements.species.value = pet.species || '';
                form.elements.breed.value = pet.breed || '';
                form.elements.age.value = pet.age || '';
                form.elements.weight.value = pet.weight || '';
                form.elements.health.value = pet.health || '';
                form.elements.behavior.value = pet.behavior || '';
                photoInput.value = '';
                if (pet.photo_url) {
                    photoPreview.src = pet.photo_url;
                    photoPreview.hidden = false;
                } else {
                    photoPreview.hidden = true;
                    photoPreview.removeAttribute('src');
                }
                form.hidden = false;
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                form.elements.name.focus();
            });
        });
    }

    async function loadPets() {
        try {
            const result = await api('/api/pets');
            renderPets(result.data || []);
        } catch (error) {
            list.innerHTML = `<div class="card">${esc(error.message)}</div>`;
        }
    }

    photoInput.addEventListener('change', () => {
        const file = photoInput.files?.[0];

        if (!file) {
            photoPreview.hidden = true;
            photoPreview.removeAttribute('src');
            return;
        }

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            showMessage('Choose a JPG, PNG, or WEBP image.');
            photoInput.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showMessage('The photo must be 2 MB or smaller.');
            photoInput.value = '';
            return;
        }

        photoPreview.src = URL.createObjectURL(file);
        photoPreview.hidden = false;
    });

    document.getElementById('showPetForm').addEventListener('click', () => {
        editingPetId = null;
        form.reset();
        formTitle.textContent = 'Add your pet';
        saveButton.textContent = 'Save Pet';
        photoPreview.hidden = true;
        photoPreview.removeAttribute('src');
        form.hidden = false;
        document.getElementById('newPetName').focus();
    });

    document.getElementById('cancelPetForm').addEventListener('click', () => {
        editingPetId = null;
        form.reset();
        formTitle.textContent = 'Add your pet';
        saveButton.textContent = 'Save Pet';
        photoPreview.hidden = true;
        photoPreview.removeAttribute('src');
        form.hidden = true;
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        message.hidden = true;
        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {
            const formData = new FormData(form);
            if (editingPetId !== null) formData.append('_method', 'PUT');
            await api(editingPetId !== null ? `/api/pets/${encodeURIComponent(editingPetId)}` : '/api/pets', {
                method: 'POST',
                body: formData
            });

            const wasEditing = editingPetId !== null;
            editingPetId = null;
            form.reset();
            formTitle.textContent = 'Add your pet';
            photoPreview.hidden = true;
            photoPreview.removeAttribute('src');
            form.hidden = true;

            await loadPets();
            showMessage(wasEditing ? 'Pet updated successfully.' : 'Pet added successfully.');
        } catch (error) {
            showMessage(error.message);
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = editingPetId !== null ? 'Save Changes' : 'Save Pet';
        }
    });

    loadPets();
})();
</script>
@endpush
