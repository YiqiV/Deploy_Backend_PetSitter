@extends('layouts.app')

@section('title', 'PetCare | CCTV Dummy')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
<style>
.cctv-admin-wrap{padding:24px 20px 100px}.cctv-admin-intro{margin:0 0 22px;color:#71829a;line-height:1.6}.cctv-sitter-list{display:grid;gap:16px}.cctv-sitter-card{padding:20px;background:#fff;border:1px solid #e2eaf5;border-radius:18px;box-shadow:0 10px 28px rgba(33,74,128,.06)}.cctv-sitter-head{display:flex;align-items:center;gap:14px}.cctv-sitter-photo{width:64px;height:64px;border-radius:18px;object-fit:cover;background:#eaf2ff;display:grid;place-items:center;font-size:23px;font-weight:800;color:#2877e8;flex:none}.cctv-sitter-title{min-width:0;flex:1}.cctv-sitter-title h2{margin:0 0 4px;font-size:18px}.cctv-sitter-title p{margin:0;color:#71829a;font-size:13px;overflow-wrap:anywhere}.cctv-status{padding:7px 10px;border-radius:99px;background:#e8f7ef;color:#16865b;font-size:11px;font-weight:800}.cctv-sitter-bio{margin:14px 0;color:#52627c;line-height:1.6}.cctv-bookings{display:grid;gap:9px;margin-top:15px}.cctv-booking-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px;border:1px solid #e7edf6;border-radius:12px}.cctv-booking-info{display:grid;gap:4px}.cctv-booking-info small{color:#71829a}.cctv-demo-link{display:inline-flex;align-items:center;justify-content:center;padding:10px 13px;border-radius:10px;background:#eaf2ff;color:#2877e8;text-decoration:none;font-size:12px;font-weight:800;white-space:nowrap}.cctv-empty,.cctv-error{padding:20px;background:#fff;border-radius:14px;color:#64748b}.cctv-footnote{margin:15px 0 0;color:#71829a;font-size:12px;line-height:1.6}@media(max-width:600px){.cctv-admin-wrap{padding:16px 12px 90px}.cctv-sitter-card{padding:15px}.cctv-booking-row{align-items:flex-start;flex-direction:column}.cctv-demo-link{width:100%}}
</style>
@endpush

@section('content')
<div id="adminNavMount"></div>
<main class="shell cctv-admin-wrap">
    <header class="topline"><a href="{{ url('/admin/dashboard') }}">← Admin</a><h1>CCTV Dummy</h1></header>
    <p class="cctv-admin-intro">Daftar ini diambil langsung dari akun Pet Sitter yang aktif. Pilih booking Pet Care House untuk melihat simulasi kamera dengan data hewan dan jadwalnya.</p>
    <div id="cctvSitterList" class="cctv-sitter-list"><div class="cctv-empty">Memuat data Pet Sitter...</div></div>
    <p class="cctv-footnote">CCTV dummy adalah simulasi antarmuka, bukan siaran dari kamera sungguhan.</p>
</main>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('cctvSitterList');
    const token = localStorage.getItem('token');
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const money = value => value ? new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(value)) : 'Tarif belum diatur';

    async function getJson(url) {
        const response = await fetch(url, {headers:{'Accept':'application/json','Authorization':`Bearer ${token}`}});
        const body = await response.json().catch(() => ({}));
        if (response.status === 401) { localStorage.removeItem('token'); location.replace(@json(url('/admin/login'))); throw new Error('Sesi admin berakhir.'); }
        if (!response.ok) throw new Error(body.message || 'Data CCTV gagal dimuat.');
        return body.data || [];
    }

    async function load() {
        if (!token || localStorage.getItem('role') !== 'admin') { location.replace(@json(url('/admin/login'))); return; }
        try {
            const [sitters, bookings] = await Promise.all([getJson('/api/admin/sitters'), getJson('/api/bookings')]);
            if (!sitters.length) { root.innerHTML = '<div class="cctv-empty">Belum ada akun Pet Sitter aktif di database.</div>'; return; }
            root.innerHTML = sitters.map(sitter => {
                const profile = sitter.profile || {};
                const related = bookings.filter(booking => String(booking.sitter_id) === String(sitter.id) && String(booking.status).toLowerCase() !== 'cancelled');
                const houseBookings = related.filter(booking => String(booking.service || '').toLowerCase().includes('pet care house'));
                const photo = sitter.photo_url ? `<img class="cctv-sitter-photo" src="${esc(sitter.photo_url)}" alt="Foto ${esc(sitter.name)}" data-initial="${esc(String(sitter.name || 'S').trim().charAt(0).toUpperCase())}">` : `<div class="cctv-sitter-photo">${esc(String(sitter.name || 'S').trim().charAt(0).toUpperCase())}</div>`;
                const bookingLinks = houseBookings.length ? houseBookings.map(booking => `
                    <div class="cctv-booking-row"><div class="cctv-booking-info"><strong>${esc(booking.pet?.name || 'Pet')} · ${esc(booking.service)}</strong><small>#${esc(booking.id)} · ${esc(booking.start_date || '')} · ${esc(booking.status || '')}</small></div><a class="cctv-demo-link" href="{{ url('/cctv') }}?booking=${encodeURIComponent(booking.id)}">Buka CCTV Dummy</a></div>
                `).join('') : `<div class="cctv-booking-row"><div class="cctv-booking-info"><strong>Belum ada booking Pet Care House</strong><small>${related.length ? `${related.length} booking lain terdaftar untuk sitter ini.` : 'Simulasi tersedia untuk pratinjau.'}</small></div><a class="cctv-demo-link" href="{{ url('/cctv') }}?sitter=${encodeURIComponent(sitter.id)}">Pratinjau Dummy</a></div>`;
                return `<article class="cctv-sitter-card"><div class="cctv-sitter-head">${photo}<div class="cctv-sitter-title"><h2>${esc(sitter.name)}</h2><p>${esc(sitter.email)} · ${esc(profile.city || 'Kota belum diatur')}</p></div><span class="cctv-status">${profile.is_available ? 'Tersedia' : 'Tidak tersedia'}</span></div><p class="cctv-sitter-bio">${esc(profile.bio || 'Bio belum ditambahkan.')}<br><strong>${money(profile.price_per_day)}</strong> · Rating ${esc(profile.rating ?? 0)} / 5</p><div class="cctv-bookings">${bookingLinks}</div></article>`;
            }).join('');
            root.querySelectorAll('img[data-initial]').forEach(image => image.addEventListener('error', () => {
                const fallback = document.createElement('div'); fallback.className = 'cctv-sitter-photo'; fallback.textContent = image.dataset.initial; image.replaceWith(fallback);
            }, {once:true}));
        } catch (error) { root.innerHTML = `<div class="cctv-error">${esc(error.message)}</div>`; }
    }
    load();
})();
</script>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
@endpush