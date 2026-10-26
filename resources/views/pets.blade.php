@extends('layouts.app')

@section('title', 'PetCare | Pets')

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
            <span class="pill" id="petCount">0 pets</span>
        </header>
        <section id="petList" class="pet-list" aria-live="polite"></section>
        <button class="btn full" id="showPetForm" type="button">＋ Add New Pet</button>
        <form id="addPetForm" class="card add-pet-form" hidden>
            <h2>Add your pet</h2>
            <p class="sub">Add your pet here, then choose them directly when making a booking.</p>
            <div class="field">
                <label for="newPetName">Pet name</label>
                <input id="newPetName" name="name" placeholder="e.g. Mochi" required maxlength="40">
            </div>
            <div class="field">
                <label for="newPetType">Animal</label>
                <select id="newPetType" name="type" required>
                    <option value="Dog">Dog</option>
                    <option value="Cat">Cat</option>
                    <option value="Bird">Bird</option>
                    <option value="Rabbit">Rabbit</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="field">
                <label for="newPetBreed">Breed (optional)</label>
                <input id="newPetBreed" name="breed" placeholder="e.g. Pomeranian" maxlength="50">
            </div>
            <div class="field">
                <label for="newPetAge">Age (optional)</label>
                <input id="newPetAge" name="age" placeholder="e.g. 8 months" maxlength="30">
            </div>
            <div class="field">
                <label for="newPetPhoto">Pet photo (optional)</label>
                <label class="photo-upload" for="newPetPhoto">
                    <img id="petPhotoPreview" alt="Pet photo preview" hidden>
                    <span id="photoUploadPrompt">
                        <strong>＋ Add a photo</strong>
                        <small>JPG, PNG or WEBP · max 2 MB</small>
                    </span>
                </label>
                <input id="newPetPhoto" name="photo" type="file" accept="image/*" class="visually-hidden">
            </div>
            <div class="pet-form-actions">
                <button class="btn secondary" id="cancelPetForm" type="button">Cancel</button>
                <button class="btn" type="submit">Save Pet</button>
            </div>
        </form>
        <p class="pet-storage-note">Your pet list is saved in this browser so it can be selected on the Booking page.</p>
    </main>
        <nav class="bottom-nav">
          <a href="{{ route('home') }}"><span class="navicon">⌂</span>Home</a>
          <a href="{{ route('bookings') }}"><span class="navicon">▣</span>Booking</a>
          <a class="active" href="{{ route('pets') }}"><span class="navicon">🐾</span>My Pets</a>
          <a href="{{ route('messages') }}"><span class="navicon">✉</span>Message</a>
          <a href="{{ route('profile') }}"><span class="navicon">♙</span>Profile</a>
        </nav>
@endsection

@push('scripts')
<script>
(() => {
  const KEY = "petcarePets";
  const PROFILE_URL = "{{ route('pet-profile') }}";
  const defaults = [
    {
        id:"pet-milo",
        name:"Milo",
        type:"Dog",
        breed:"Golden Retriever",
        age:"2 years",
        emoji:"🐶"
    },
    {
        id:"pet-luna",
        name:"Luna",
        type:"Cat",
        breed:"Domestic Short Hair",
        age:"3 years",
        emoji:"🐱"
    },
    {
        id:"pet-coco",
        name:"Coco",
        type:"Bird",
        breed:"Cockatiel",
        age:"1 year",
        emoji:"🐦"
    }
  ];
  const $ = id => document.getElementById(id);
  function readPets() {
    try {
      const value = localStorage.getItem(KEY);
      if (value != null) {
        const pets = JSON.parse(value);
        if (Array.isArray(pets)) return pets;
      }
    } catch (e) {}
    return defaults.slice();
  }
    function savePets(pets) {
    try {
      localStorage.setItem(KEY, JSON.stringify(pets));
    } catch (e) {
      alert("Browser storage is unavailable. Pet data may not be saved.");
    }
  }

  function esc(v) {
    return String(v || "").replace(/[&<>"']/g, c => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;"
    }[c]));
  }

  const emojiFor = type => ({
    Dog: "🐶",
    Cat: "🐱",
    Bird: "🐦",
    Rabbit: "🐰",
    Other: "🐾"
  }[type] || "🐾");

  let pendingPhoto = "";
  const photoInput = $("newPetPhoto");

  photoInput.addEventListener("change", () => {
    const file = photoInput.files && photoInput.files[0];

    if (!file) {
      pendingPhoto = "";
      return;
    }
    if (!file.type.startsWith("image/")) {
      alert("Please choose an image file.");
      photoInput.value = "";
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      alert("Photo must be 2 MB or smaller.");
      photoInput.value = "";
      return;
    }

    const reader = new FileReader();
    reader.onload = () => {
      pendingPhoto = String(reader.result || "");
      $("petPhotoPreview").src = pendingPhoto;
      $("petPhotoPreview").hidden = false;
      $("photoUploadPrompt").hidden = true;
    };
    reader.readAsDataURL(file);
  });

  function resetPhoto() {
    pendingPhoto = "";
    photoInput.value = "";
    $("petPhotoPreview").removeAttribute("src");
    $("petPhotoPreview").hidden = true;
    $("photoUploadPrompt").hidden = false;
  }

  function petCardHtml(p) {
    const avatar = p.photo
      ? `<img class="pet-card-photo" src="${p.photo}" alt="${esc(p.name)}">`
      : (p.emoji || emojiFor(p.type));
    const detail = esc(p.breed || p.type) + (p.age ? " · " + esc(p.age) : "");

    return `
    <article class="card pet-card" data-href="${PROFILE_URL}?pet=${esc(p.id)}" style="cursor:pointer">
        <div class="pet-card-emoji">${avatar}</div>
        <div class="pet-card-info">
          <h3>${esc(p.name)}</h3>
          <p class="sub">${detail}</p>
          <span class="pill">${esc(p.type || "Pet")}</span>
        </div>
        <button class="remove-pet" type="button" data-remove="${esc(p.id)}" aria-label="Remove ${esc(p.name)}">×</button>
      </article>`;
  }

  const emptyHtml = `
    <div class="card empty-pets">
      <div>🐾</div>
      <h3>No pets yet</h3>
      <p class="sub">Add your first pet to start booking a sitter.</p>
    </div>`;

  function render() {
    const pets = readPets();
    $("petCount").textContent = `${pets.length} pet${pets.length === 1 ? "" : "s"}`;
    $("petList").innerHTML = pets.length ? pets.map(petCardHtml).join("") : emptyHtml;

    document.querySelectorAll("[data-remove]").forEach(btn => {
      btn.addEventListener("click", () => {
        const pet = readPets().find(p => p.id === btn.dataset.remove);
        if (pet && confirm(`Remove ${pet.name} from My Pets?`)) {
          savePets(readPets().filter(p => p.id !== btn.dataset.remove));
          render();
        }
      });
    });

    document.querySelectorAll(".pet-card").forEach(card => {
      card.addEventListener("click", e => {
        if (e.target.closest("[data-remove]")) return;
        location.href = card.dataset.href;
      });
    });
  }

  $("showPetForm").addEventListener("click", () => {
    $("addPetForm").hidden = false;
    $("newPetName").focus();
  });

  $("cancelPetForm").addEventListener("click", () => {
    $("addPetForm").reset();
    resetPhoto();
    $("addPetForm").hidden = true;
  });

  $("addPetForm").addEventListener("submit", e => {
    e.preventDefault();

    const name = $("newPetName").value.trim();
    if (!name) return;

    const pets = readPets();
    if (pets.some(p => p.name.toLowerCase() === name.toLowerCase())) {
      alert("A pet with this name is already in My Pets.");
      return;
    }

    const type = $("newPetType").value;
    pets.push({
      id: `pet-${Date.now()}`,
      name,
      type,
      breed: $("newPetBreed").value.trim(),
      age: $("newPetAge").value.trim(),
      photo: pendingPhoto,
      emoji: emojiFor(type)
    });

    savePets(pets);
    $("addPetForm").reset();
    resetPhoto();
    $("addPetForm").hidden = true;
    render();
  });

  render();
})();
</script>
@endpush