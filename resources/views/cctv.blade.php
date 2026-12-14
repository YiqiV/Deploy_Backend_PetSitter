@extends('layouts.app')
@section('title', 'PetCare | CCTV Simulation')
@push('styles')
<style>
.cctv-shell{max-width:1050px;margin:26px auto 110px;padding:26px;background:#f4f8ff;border-radius:26px;min-height:75vh;color:#182b4d}.cctv-back{display:inline-flex;color:#2877e8;text-decoration:none;font-weight:700;margin-bottom:18px}.cctv-card{background:#fff;border:1px solid #e1eaf7;border-radius:22px;padding:24px;box-shadow:0 12px 35px #17365d0d}.cctv-titlebar{display:flex;justify-content:space-between;align-items:center;gap:14px}.cctv-titlebar h1{margin:0;font-size:26px}.sim-badge{display:flex;align-items:center;gap:8px;border-radius:99px;background:#fff4e8;color:#b86120;padding:9px 13px;font-size:12px;font-weight:900;letter-spacing:.04em}.sim-dot{width:9px;height:9px;background:#ed7650;border-radius:50%;animation:pulse 1.3s infinite}.cctv-stage{height:470px;margin-top:20px;position:relative;overflow:hidden;border-radius:18px;background:linear-gradient(180deg,#b6d2e7 0%,#d8e8ea 42%,#c4dabd 43%,#9eb98f 100%);display:grid;place-items:center}.cctv-stage[data-view="Area istirahat"]{background:linear-gradient(180deg,#c5d7eb 0%,#edf0f8 46%,#d7c8bc 47%,#aa998a 100%)}.cctv-stage[data-view="Area makan"]{background:linear-gradient(180deg,#c4dfec 0%,#f2f6f4 48%,#d8d2b6 49%,#b3a47a 100%)}.cctv-stage:before,.cctv-stage:after{content:'';position:absolute;inset:0;pointer-events:none}.cctv-stage:before{opacity:.23;background:repeating-linear-gradient(0deg,transparent 0 4px,#fff 5px 6px)}.cctv-stage:after{inset:10% 6%;border:1px solid #ffffff70;border-radius:12px;box-shadow:0 0 0 999px #12243a12}.cctv-scene{position:absolute;inset:0;display:grid;place-items:center}.cctv-sun{position:absolute;right:12%;top:12%;width:62px;height:62px;border-radius:50%;background:#fff5c6a8;filter:blur(1px)}.cctv-window{position:absolute;left:10%;top:13%;width:22%;height:40%;border:9px solid #fff9;border-radius:10px;background:linear-gradient(135deg,#95c9e4,#d9eef1)}.cctv-sofa{position:absolute;bottom:19%;left:18%;width:34%;height:19%;background:#a88378;border-radius:22px 22px 12px 12px;box-shadow:inset 0 12px #c7a498}.cctv-pet{position:relative;z-index:2;font-size:120px;filter:drop-shadow(0 14px 8px #26374a50);animation:petIdle 3.5s ease-in-out infinite}.cctv-clock{position:absolute;z-index:4;top:18px;left:20px;color:#fff;text-shadow:0 2px 5px #12243a;font:700 13px monospace}.cctv-camname{position:absolute;z-index:4;bottom:18px;left:20px;color:white;text-shadow:0 2px 5px #12243a;font-weight:800}.cctv-overlay{position:absolute;z-index:4;top:18px;right:20px;color:white;text-shadow:0 2px 5px #12243a;font:700 12px monospace}.cctv-controls{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:16px}.cctv-views{display:flex;gap:8px;flex-wrap:wrap}.cctv-view,.cctv-action{border:1px solid #dce7f5;background:#f6f9fe;color:#345078;padding:10px 13px;border-radius:10px;font-weight:700;cursor:pointer}.cctv-view.active,.cctv-action.primary{background:#2675e7;color:#fff;border-color:#2675e7}.cctv-meta{display:flex;gap:12px;flex-wrap:wrap;color:#71809a;font-size:12px;margin-top:15px}.cctv-note{background:#edf5ff;border-radius:12px;padding:13px 15px;color:#506a8b;font-size:12px;line-height:1.6;margin-top:18px}.cctv-error{padding:18px;background:#fff;border-radius:14px}.cctv-stage.fullscreen{position:fixed;inset:12px;height:auto;z-index:1000;border:3px solid white}.cctv-stage.fullscreen .cctv-pet{font-size:min(25vw,220px)}@keyframes pulse{50%{opacity:.35;transform:scale(.8)}}@keyframes petIdle{50%{transform:translateY(-8px) rotate(2deg)}}
@media(max-width:650px){.cctv-shell{margin:10px;padding:14px}.cctv-card{padding:16px}.cctv-titlebar h1{font-size:21px}.cctv-stage{height:340px}.cctv-controls{align-items:stretch;flex-direction:column}.cctv-window{border-width:5px}}
</style>
@endpush
@section('content')
<main class="cctv-shell">
  <a class="cctv-back" href="{{ url('/my-booking') }}">← Back to booking</a>
  <section id="cctvContent" class="cctv-error">Loading camera simulation…</section>
</main>
@endsection
@push('scripts')
<script>
(() => {
  const root = document.getElementById('cctvContent');
  const token = localStorage.getItem('token');
  let user = {};
  try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) {}
  const role = localStorage.getItem('role') || user.role;
  const params = new URLSearchParams(location.search);
  const bookingId = params.get('booking');
  const sitterId = params.get('sitter');
  const loginUrl = @json(url('/login'));
  const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const icons = {Dog:'🐶',Cat:'🐱',Bird:'🐦',Rabbit:'🐰',Other:'🐾'};
  async function getData(url) {
    const response = await fetch(url, {headers:{'Accept':'application/json','Authorization':`Bearer ${token}`}});
    const result = await response.json().catch(() => ({}));
    if (response.status === 401) { localStorage.removeItem('token'); location.replace(loginUrl); throw new Error('Sesi login berakhir.'); }
    if (!response.ok) throw new Error(result.message || 'Data CCTV dummy gagal dimuat.');
    return result.data;
  }
  function render({sitter, booking = null}) {
    const pet = booking?.pet || {};
    const petIcon = icons[pet.type || pet.species] || '🐾';
    const title = booking ? `${pet.name || 'Pet'} · ${booking.service || 'PetCare'}` : `Pratinjau CCTV · ${sitter.name}`;
    const location = sitter?.profile?.city || sitter?.city || 'PetCare House';
    root.className = 'cctv-card';
    root.innerHTML = `<div class="cctv-titlebar"><div><p style="margin:0 0 5px;color:#71809a;font-size:12px;font-weight:800;letter-spacing:.1em">PETCARE CAMERA · ${esc(sitter.name || 'Pet Sitter')}</p><h1>${esc(title)}</h1></div><span class="sim-badge"><i class="sim-dot"></i> CCTV DUMMY</span></div><div class="cctv-stage" id="cctvStage"><div class="cctv-scene"><div class="cctv-sun"></div><div class="cctv-window"></div><div class="cctv-sofa"></div><div class="cctv-pet" id="cctvPet">${petIcon}</div></div><span class="cctv-clock" id="cctvClock"></span><span class="cctv-overlay">CAM 01 · DEMO</span><span class="cctv-camname" id="cameraName">Ruang bermain</span></div><div class="cctv-controls"><div class="cctv-views"><button class="cctv-view active" data-camera="Ruang bermain">Ruang bermain</button><button class="cctv-view" data-camera="Area istirahat">Area istirahat</button><button class="cctv-view" data-camera="Area makan">Area makan</button></div><button class="cctv-action" id="fullscreenButton" type="button">⛶ Layar penuh</button></div><div class="cctv-meta"><span>${booking ? `Booking #${esc(booking.id)}` : `Pratinjau sitter #${esc(sitter.id)}`}</span><span>${esc(location)}</span><span>${booking ? `${esc(pet.name || 'Pet')} · ${esc(booking.status || 'Upcoming')}` : 'Tidak terikat ke booking tertentu'}</span></div><div class="cctv-note"><strong>Mode dummy:</strong> ini animasi simulasi untuk demo aplikasi, bukan video kamera sungguhan. Data nama sitter, lokasi, hewan, dan booking diambil dari database saat tersedia.</div>`;
    const clock = document.getElementById('cctvClock');
    const updateClock = () => { clock.textContent = new Date().toLocaleString('id-ID',{dateStyle:'medium',timeStyle:'medium'}); };
    updateClock(); window.setInterval(updateClock, 1000);
    root.querySelectorAll('[data-camera]').forEach(button => button.addEventListener('click', () => {
      root.querySelectorAll('[data-camera]').forEach(item => item.classList.toggle('active', item === button));
      document.getElementById('cameraName').textContent = button.dataset.camera;
      document.getElementById('cctvStage').dataset.view = button.dataset.camera;
      document.getElementById('cctvPet').style.animationDuration = `${2.5 + Math.random() * 2}s`;
    }));
    document.getElementById('fullscreenButton').addEventListener('click', () => {
      const stage = document.getElementById('cctvStage');
      stage.classList.toggle('fullscreen');
      document.getElementById('fullscreenButton').textContent = stage.classList.contains('fullscreen') ? '× Keluar layar penuh' : '⛶ Layar penuh';
    });
  }
  async function load() {
    if (!token) { location.replace(loginUrl); return; }
    if (!bookingId && !sitterId) { root.textContent = 'Pilih booking atau sitter untuk membuka CCTV dummy.'; return; }
    try {
      if (bookingId) {
        const booking = await getData(`/api/bookings/${encodeURIComponent(bookingId)}`);
        if (role !== 'admin' && String(booking.owner_id) !== String(user.id)) throw new Error('Booking ini bukan milik akun yang sedang login.');
        render({sitter: booking.sitter || {name:'Pet Sitter'}, booking});
      } else {
        if (role !== 'admin') throw new Error('Pratinjau sitter hanya dapat dibuka dari akun admin.');
        const sitters = await getData('/api/admin/sitters');
        const sitter = sitters.find(item => String(item.id) === String(sitterId));
        if (!sitter) throw new Error('Pet Sitter tidak ditemukan. Muat ulang halaman CCTV admin.');
        render({sitter});
      }
    } catch (error) { root.className = 'cctv-error'; root.textContent = error.message; }
  }
  load();
})();
</script>
@endpush