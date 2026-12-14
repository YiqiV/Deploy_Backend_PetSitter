@extends('layouts.app')
@section('title', 'PetCare | Sitter Profile')
@push('styles')
<style>
.sitter-detail-shell{max-width:980px;margin:28px auto 110px;padding:28px;background:#f4f8ff;border-radius:26px;min-height:75vh;color:#182b4d}.sd-back{display:inline-flex;color:#2877e8;text-decoration:none;font-weight:700;margin-bottom:18px}.sd-card{background:#fff;border:1px solid #e1eaf7;border-radius:22px;padding:28px;box-shadow:0 12px 35px #17365d0d}.sd-head{display:flex;align-items:center;gap:20px}.sd-photo{width:112px;height:112px;border-radius:24px;object-fit:cover;background:#eaf2ff;display:grid;place-items:center;font-size:42px;color:#2877e8}.sd-name{margin:0 0 5px;font-size:28px}.sd-muted{color:#71809a}.sd-bio{white-space:pre-line;line-height:1.7;margin:24px 0}.sd-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.sd-stat{border:1px solid #e5edf8;border-radius:14px;padding:15px}.sd-stat small{display:block;color:#71809a;margin-bottom:6px}.sd-stat strong{font-size:16px}.sd-actions{display:flex;gap:12px;margin-top:24px}.sd-button{flex:1;text-align:center;text-decoration:none;border-radius:12px;padding:14px;font-weight:800;background:#2374e8;color:#fff}.sd-button.light{background:#edf4ff;color:#2374e8}.sd-error{padding:18px;background:#fff;border-radius:14px;color:#334}@media(max-width:640px){.sitter-detail-shell{margin:12px 12px 100px;padding:16px}.sd-card{padding:18px}.sd-head{align-items:flex-start}.sd-photo{width:78px;height:78px}.sd-name{font-size:22px}.sd-stats{grid-template-columns:1fr}.sd-actions{flex-direction:column}}
</style>
@endpush
@section('content')
<main class="sitter-detail-shell">
  <a class="sd-back" href="{{ url('/my-booking') }}">← Back to booking</a>
  <div id="sitterProfileContent" class="sd-error">Loading sitter profile…</div>
</main>
@endsection
@push('scripts')
<script>
(() => {
  const root = document.getElementById('sitterProfileContent');
  const token = localStorage.getItem('token');
  let user = {};
  try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) {}
  const bookingId = new URLSearchParams(location.search).get('booking');
  const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const photoUrl = value => {
    const path = String(value || '').trim();
    if (!path) return '';
    if (/^https?:/i.test(path) || path.startsWith('/')) return path;
    return `/storage/${path.replace(/^storage\//, '')}`;
  };
  async function load() {
    if (!token || !bookingId) { root.textContent = 'Booking or login information is missing.'; return; }
    try {
      const response = await fetch(`/api/bookings/${encodeURIComponent(bookingId)}`, {headers:{'Accept':'application/json','Authorization':`Bearer ${token}`}});
      const result = await response.json().catch(() => ({}));
      if (response.status === 401) { localStorage.removeItem('token'); location.replace(@json(url('/login'))); return; }
      if (!response.ok) throw new Error(result.message || 'Sitter profile could not be loaded.');
      const booking = result.data || {};
      if (String(booking.owner_id) !== String(user.id)) throw new Error('This booking does not belong to the signed-in Pet Owner.');
      const sitter = booking.sitter || {}, profile = booking.sitter_profile || {};
      const photo = photoUrl(profile.photo_url || sitter.photo);
      const rate = Number(profile.price_per_day || 0);
      const savedRating = Number(profile.rating) || 0;
      const displayRating = savedRating > 0 ? savedRating : 5;
      const ratingStars = '★'.repeat(Math.round(displayRating)) + '☆'.repeat(5 - Math.round(displayRating));
      root.className = 'sd-card';
      root.innerHTML = `<div class="sd-head">${photo ? `<img class="sd-photo" src="${esc(photo)}" alt="${esc(sitter.name || 'Pet Sitter')}" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'sd-photo',textContent:'🐾'}))">` : '<div class="sd-photo">🐾</div>'}<div><p class="sd-muted" style="margin:0 0 7px">PETCARE SITTER</p><h1 class="sd-name">${esc(sitter.name || 'Pet Sitter')}</h1><div class="sd-muted">${esc(profile.city || 'Lokasi belum diatur')}</div></div></div><p class="sd-bio">${esc(profile.bio || 'Bio sitter belum ditambahkan.')}</p><div class="sd-stats"><div class="sd-stat"><small>${savedRating > 0 ? 'Rating' : 'Rating demo'}</small><strong><span style="color:#e5a521;letter-spacing:2px">${ratingStars}</span><br>${displayRating.toFixed(1)} / 5${savedRating > 0 ? '' : ' · Simulasi demo'}</strong></div><div class="sd-stat"><small>Tarif per hari</small><strong>${rate ? new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(rate) : 'Belum diatur'}</strong></div><div class="sd-stat"><small>Booking</small><strong>#${esc(booking.id)}</strong></div></div><div class="sd-actions"><a class="sd-button light" href="{{ url('/my-booking') }}">Kembali ke pesanan</a>${String(booking.service || '').toLowerCase().includes('pet care house') ? `<a class="sd-button" href="{{ url('/cctv') }}?booking=${encodeURIComponent(booking.id)}">Buka CCTV simulasi</a>` : ''}</div>`;
    } catch (error) { root.className = 'sd-error'; root.textContent = error.message; }
  }
  load();
})();
</script>
@endpush
