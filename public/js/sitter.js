const user = JSON.parse(localStorage.getItem('user') || '{}');
const token = localStorage.getItem('token');

if (!token) {
    window.location.replace('/login');
} else if (localStorage.getItem('role') !== 'pet_sitter') {
    const role = localStorage.getItem('role');
    window.location.replace(role === 'admin' ? '/admin/dashboard' : '/home');
}

let sitterName = user.name || 'Pet Sitter';
let sitterEmail = user.email || 'sitter@petcare.id';
let sitterProfile = {};
let sitterLoadError = '';

let pets = []; 

let currentFilter = 'Semua';
const $ = s => document.querySelector(s);
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
const statusClass = s => s === 'Active' ? 'active' : s === 'Complete' ? 'complete' : s === 'Cancelled' ? 'cancelled' : 'upcoming';
const statusLabel = s => s === 'Active' ? 'Sedang Berlangsung' : s === 'Complete' ? 'Selesai' : s === 'Cancelled' ? 'Dibatalkan' : 'Akan Datang';
const petPhotoMarkup = pet => pet.photo
    ? `<img src="${escapeHtml(pet.photo)}" alt="Foto ${escapeHtml(pet.pet)}" style="width:100%;height:100%;object-fit:cover;border-radius:inherit" onerror="this.replaceWith(document.createTextNode('${escapeHtml(pet.emoji || '🐾')}'))">`
    : escapeHtml(pet.emoji || '🐾');

async function loadSitterData() {
    try {
        const res = await fetch('/api/bookings/sitter', {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });
        const json = await res.json().catch(() => ({}));
        if (res.status === 401) {
            localStorage.removeItem('token');
            window.location.replace('/login');
            return;
        }
        if (!res.ok) throw new Error(json.message || 'Daftar pesanan gagal dimuat.');
        {
            pets = (json.data || []).map(b => {
                const rawStatus = String(b.status || 'Upcoming').toLowerCase();
                const status = ['complete', 'completed'].includes(rawStatus) ? 'Complete'
                    : rawStatus === 'active' ? 'Active'
                    : rawStatus === 'cancelled' ? 'Cancelled' : 'Upcoming';
                const photo = b.pet?.photo_url || b.pet?.photo || '';
                const photoUrl = !photo || /^(https?:|data:|blob:|\/)/i.test(photo)
                    ? photo
                    : `/storage/${String(photo).replace(/^storage\//, '')}`;
                return ({
                id: b.id,
                pet: b.pet ? b.pet.name : 'Hewan',
                kind: b.pet ? (b.pet.type || b.pet.species || '-') : '-',
                breed: b.pet ? b.pet.breed : '-',
                age: b.pet ? b.pet.age : '-',
                weight: b.pet ? b.pet.weight : '-',
                photo: photoUrl,
                health: b.pet ? b.pet.health : '',
                behavior: b.pet ? b.pet.behavior : '',
                emoji: '🐾',
                service: b.service,
                date: b.start_date,
                time: b.start_time + ' - ' + b.end_time,
                status,
                owner: b.owner ? b.owner.name : '-',
                phone: b.owner?.phone || 'Nomor belum diatur',
                location: b.owner?.address || (String(b.service).includes('Pet Care House') ? 'Pet Care House' : 'Alamat belum diatur'),
                needs: b.pet?.health || 'Tidak ada kebutuhan khusus yang dicatat.',
                paymentStatus: b.payment?.status || 'Menunggu Pembayaran',
                notes: b.notes || '-'
            });
            });
            sitterLoadError = '';
        }
    } catch (e) {
        sitterLoadError = e.message || 'Daftar pesanan gagal dimuat.';
        console.error("Gagal mengambil data:", e);
    }
}

async function loadSitterProfile() {
    try {
        const response = await fetch('/api/sitter/profile', {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });

        if (!response.ok) throw new Error('Profil Pet Sitter gagal dimuat.');
        const result = await response.json();
        sitterProfile = result.data || {};
        sitterName = sitterProfile.name || sitterName;
        sitterEmail = sitterProfile.email || sitterEmail;
    } catch (error) {
        console.error('Gagal mengambil profil Pet Sitter:', error);
    }
}

async function updateStatus(id, newStatus) {
    try {
        const res = await fetch(`/api/bookings/${id}/status`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ status: newStatus })
        });
        if (res.ok) {
            await loadSitterData();
            detail(); 
        } else {
            alert('Gagal memperbarui status');
        }
    } catch (e) { console.error(e); }
}

function nav(active) {
    let items = [
        ['/sitter/dashboard', '⌂', 'Dashboard'],
        ['/sitter/bookings', '▣', 'Daftar Pesanan'],
        ['/sitter/schedule', '▦', 'Jadwal'],
        ['/sitter/care-notes', '✎', 'Catatan Perawatan'],
        ['/sitter/messages', '✉', 'Message'],
        ['/sitter/profile', '◎', 'Profile']
    ];
    return `<aside class="sidebar">
        <div class="brand">Pet<span>Care</span></div>
        <div class="sitter-tag">Ruang kerja pet sitter</div>
        <nav class="nav">
            ${items.map(([url, ico, label]) => `<a class="${active === url ? 'active' : ''}" href="${url}"><span class="ico">${ico}</span>${label}</a>`).join('')}
        </nav>
        <div class="side-bottom">
            <div class="mini-user">
                <div class="avatar">${sitterName[0]}</div>
                <div><b>${sitterName}</b><small>Pet Sitter</small></div>
            </div>
            <button class="logout" id="logout">↪ Keluar</button>
        </div>
    </aside>`;
}

function shell(active, title, sub, body) {
    const app = document.getElementById('sitter-app');
    app.innerHTML = `<div class="app">
        ${nav(active)}
        <main class="main">
            <header class="topbar">
                <div>
                    <div class="eyebrow">PetCare / Pet Sitter</div>
                    <h1 class="page-title">${title}</h1>
                    <div class="muted">${sub}</div>
                </div>
                <div class="top-actions">
                    <span class="date-chip">◷ Sabtu, 12 Desember 2026</span>
                    <div class="avatar">${sitterName[0]}</div>
                </div>
            </header>
            <div class="content">${body}</div>
        </main>
    </div>`;
    
    $('#logout').onclick = () => {
        fetch('/api/logout', {
            method: 'POST',
            headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
        }).finally(() => {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            localStorage.removeItem('role');
            window.location.replace('/login');
        });
    };
}

function bookingCard(b) {
    return `<article class="booking-card">
        <div class="pet-thumb">${b.photo ? `<img src="${escapeHtml(b.photo)}" alt="${escapeHtml(b.pet)}" style="width:100%;height:100%;object-fit:cover;border-radius:inherit" onerror="this.replaceWith(document.createTextNode('🐾'))">` : b.emoji}</div>
        <div class="booking-main">
            <h4>${b.pet} <span class="muted">· ${b.kind}</span></h4>
            <div class="booking-meta">
                <span>▣ ${b.service}</span><span>◷ ${b.date}, ${b.time}</span><span>⌁ ${b.id}</span>
            </div>
        </div>
        <div class="booking-right">
            <span class="status ${statusClass(b.status)}">${statusLabel(b.status)}</span>
            <a class="btn secondary" href="/sitter/booking-detail?id=${b.id}">Detail →</a>
        </div>
    </article>`;
}

function dashboard() {
    let upcoming = pets.filter(x => x.status === 'Upcoming').length;
    let active = pets.filter(x => x.status === 'Active').length;
    let complete = pets.filter(x => x.status === 'Complete').length;
    
    shell('/sitter/dashboard', 'Dashboard', 'Ringkasan aktivitas dan jadwal perawatan Anda.', `
        <section class="welcome">
            <div>
                <h2>Halo, ${sitterName}! 👋</h2>
                <p>Terima kasih sudah merawat setiap hewan dengan sepenuh hati.<br>Berikut ringkasan tugas perawatan Anda hari ini.</p>
            </div>
            <div class="welcome-art">🐾</div>
        </section>
        <section class="stats">
            <div class="stat"><div class="stat-top">Total Upcoming <span class="stat-icon">◷</span></div><strong>${upcoming}</strong><small>Pesanan yang akan datang</small></div>
            <div class="stat"><div class="stat-top">Sedang Active <span class="stat-icon">♥</span></div><strong>${active}</strong><small>Perawatan berlangsung</small></div>
            <div class="stat"><div class="stat-top">Complete <span class="stat-icon">✓</span></div><strong>${complete}</strong><small>Perawatan diselesaikan</small></div>
            <div class="stat"><div class="stat-top">Total Pesanan <span class="stat-icon">▣</span></div><strong>${pets.length}</strong><small>Booking ditugaskan ke Anda</small></div>
        </section>
        <section class="two-col">
            <div class="panel">
                <div class="panel-head"><h3>Jadwal Perawatan Terdekat</h3><a class="text-link" href="/sitter/schedule">Lihat jadwal →</a></div>
                ${pets.filter(x => x.status !== 'Complete').map(b => `
                    <div class="task">
                        <div class="pet-thumb">${petPhotoMarkup(b)}</div>
                        <div class="task-info"><b>${b.pet} · ${b.service}</b><small>${b.date} · ${b.time}</small></div>
                        <div class="task-time"><span class="status ${statusClass(b.status)}">${statusLabel(b.status)}</span></div>
                    </div>
                `).join('')}
            </div>
            <div class="panel">
                <div class="panel-head"><h3>Informasi Penugasan</h3><span class="stat-icon">✦</span></div>
                <p class="muted">Pesanan ditugaskan otomatis oleh sistem berdasarkan jadwal dan kapasitas yang tersedia.</p>
                <div class="notice"><span>ⓘ</span><span>Anda hanya dapat melihat dan memperbarui booking yang menjadi tanggung jawab akun Anda.</span></div>
                <a class="btn secondary" style="margin-top:14px;width:100%" href="/sitter/bookings">Lihat semua pesanan</a>
            </div>
        </section>
    `);
}

function bookings() {
    let tabs = ['Semua', 'Upcoming', 'Active', 'Complete', 'Cancelled'];
    shell('/sitter/bookings', 'Daftar Pesanan', 'Kelola booking yang telah ditugaskan kepada Anda.', `
        <section class="panel">
            <div class="toolbar">
                <div class="tabs">
                    ${tabs.map(t => `<button class="tab ${currentFilter === t ? 'active' : ''}" data-filter="${t}">${t === 'Semua' ? 'Semua' : t === 'Upcoming' ? 'Akan Datang' : t === 'Active' ? 'Berlangsung' : t === 'Cancelled' ? 'Dibatalkan' : 'Selesai'} <span>${t === 'Semua' ? pets.length : pets.filter(p => p.status === t).length}</span></button>`).join('')}
                </div>
                <input class="search" id="search" placeholder="Cari nama hewan atau ID booking...">
            </div>
            ${sitterLoadError ? `<div class="notice">${escapeHtml(sitterLoadError)}</div>` : ''}
            <div class="booking-list" id="booking-list">${renderBookingList()}</div>
        </section>
    `);
    document.querySelectorAll('[data-filter]').forEach(b => b.onclick = () => { currentFilter = b.dataset.filter; bookings() });
    $('#search').oninput = () => renderIntoList();
}

function renderBookingList() {
    let q = ($('#search')?.value || '').toLowerCase();
    let arr = pets.filter(p => (currentFilter === 'Semua' || p.status === currentFilter) && (p.pet.toLowerCase().includes(q) || String(p.id).toLowerCase().includes(q)));
    return arr.map(bookingCard).join('') || '<div class="empty">Tidak ada pesanan pada kategori ini.</div>';
}
function renderIntoList() { $('#booking-list').innerHTML = renderBookingList(); }

function detail() {
    let id = new URLSearchParams(location.search).get('id') || (pets.length ? pets[0].id : null);
    let b = pets.find(x => String(x.id) === String(id)) || pets[0];
    if (!b) return shell('/sitter/bookings', 'Detail Pesanan', 'Data tidak ditemukan', '<div class="empty">Data booking tidak ditemukan.</div>');
    
    shell('/sitter/bookings', 'Detail Pesanan', `Informasi lengkap booking ${b.id}.`, `
        <div><a class="text-link" href="/sitter/bookings">← Kembali ke daftar pesanan</a></div>
        <section class="detail-grid">
            <div class="panel">
                <div class="panel-head"><h3>Informasi Hewan</h3><span class="status ${statusClass(b.status)}">${statusLabel(b.status)}</span></div>
                <div class="pet-profile"><div class="pet-thumb">${b.photo ? `<img src="${escapeHtml(b.photo)}" alt="${escapeHtml(b.pet)}" style="width:100%;height:100%;object-fit:cover;border-radius:inherit" onerror="this.replaceWith(document.createTextNode('🐾'))">` : b.emoji}</div><div><h3 style="margin:0 0 5px">${escapeHtml(b.pet)}</h3><div class="muted">${escapeHtml(b.kind)} · ${escapeHtml(b.breed)} · ${escapeHtml(b.age)}</div></div></div>
                <h4 class="section-title">Detail Perawatan</h4>
                <div class="info-grid">
                    <div class="info-item"><small>Jenis layanan</small><b>${b.service}</b></div>
                    <div class="info-item"><small>Tanggal</small><b>${b.date}</b></div>
                    <div class="info-item"><small>Waktu / Durasi</small><b>${escapeHtml(b.time)}</b></div>
                    <div class="info-item"><small>Lokasi</small><b>${escapeHtml(b.location)}</b></div>
                </div>
                <h4 class="section-title">Berat</h4><p class="muted">${escapeHtml(b.weight ? `${b.weight} kg` : '-')}</p>
                <h4 class="section-title">Kesehatan, alergi &amp; obat</h4><p class="muted">${escapeHtml(b.needs)}</p>
                <h4 class="section-title">Perilaku &amp; rutinitas</h4><p class="muted">${escapeHtml(b.behavior || 'Tidak ada catatan.')}</p>
                <h4 class="section-title">Catatan Pet Owner</h4><p class="muted">${escapeHtml(b.notes)}</p>
            </div>
            <div class="panel">
                <h3>Informasi Pet Owner</h3>
                <h4 style="margin:17px 0 5px;font-size:14px">${escapeHtml(b.owner)}</h4>
                <div class="muted">Pet Owner</div>
                <div class="notice">☎ &nbsp; ${escapeHtml(b.phone)}</div>
                <div class="notice">⌖ &nbsp; ${b.location}</div>
                <h4 class="section-title">Perbarui Status Perawatan</h4>
                <p class="muted">Perubahan status akan terlihat pada monitoring booking.</p>
                <div style="display:grid;gap:8px">
                    <button class="btn ${b.status === 'Upcoming' ? '' : 'secondary'}" id="set-active" ${b.status !== 'Upcoming' ? 'disabled' : ''}>Mulai Perawatan · Active</button>
                    <button class="btn ${b.status === 'Active' ? '' : 'secondary'}" id="set-complete" ${b.status !== 'Active' ? 'disabled' : ''}>Tandai Selesai · Complete</button>
                </div>
                <div class="notice">Status saat ini: <b>${statusLabel(b.status)}</b></div>
                <a class="btn outline" style="width:100%;margin-top:12px" href="/sitter/care-notes?id=${b.id}">✎ Tambah Catatan Perawatan</a>
            </div>
        </section>
    `);
    $('#set-active').onclick = () => updateStatus(b.id, 'Active');
    $('#set-complete').onclick = () => updateStatus(b.id, 'Complete');
}

function schedule() {
    shell('/sitter/schedule', 'Jadwal Perawatan', 'Jadwal ditampilkan berdasarkan penugasan dan pengaturan Admin.', `
        <section class="panel">
            <div class="calendar-head">
                <div><h3>Desember 2026</h3><span class="muted">Tampilan kalender · Jadwal hanya dapat dilihat</span></div>
                <span class="status active">Kapasitas dikelola Admin</span>
            </div>
            <div class="calendar-wrap">
                <div class="calendar">
                    ${['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'].map(d => `<div class="day day-name">${d}</div>`).join('')}
                    ${Array.from({ length: 35 }, (_, i) => {
                        let n = i - 1;
                        return `<div class="day"><b>${n > 0 && n <= 31 ? n : ''}</b></div>`
                    }).join('')}
                </div>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h3>Daftar Jadwal</h3><span class="muted">${pets.length} penugasan</span></div>
            ${pets.map(b => `
                <div class="task">
                    <div class="pet-thumb">${petPhotoMarkup(b)}</div>
                    <div class="task-info"><b>${b.pet} · ${b.service}</b><small>${b.date} · ${b.time}</small></div>
                    <span class="status ${statusClass(b.status)}">${statusLabel(b.status)}</span>
                </div>
            `).join('')}
            <div class="notice">ⓘ Jadwal, kapasitas Pet Care House, dan ketersediaan operasional ditetapkan oleh Admin. Hubungi Admin jika terdapat ketidaksesuaian.</div>
        </section>
    `);
}

function careNotes() {
    let id = new URLSearchParams(location.search).get('id') || (pets.length ? pets[0].id : null);
    let b = pets.find(p => String(p.id) === String(id)) || pets[0];
    if (!b) return;

    shell('/sitter/care-notes', 'Catatan Perawatan', 'Bagikan perkembangan dan kondisi hewan kepada Pet Owner.', `
        <section class="detail-grid">
            <div class="panel">
                <div class="panel-head"><h3>Booking yang Dipilih</h3><a class="text-link" href="/sitter/bookings">Ganti booking</a></div>
                <div class="pet-profile"><div class="pet-thumb">${petPhotoMarkup(b)}</div><div><b>${escapeHtml(b.pet)} · ${escapeHtml(b.service)}</b><div class="muted">${escapeHtml(b.id)} · ${escapeHtml(b.date)}</div></div></div>
                <h4 class="section-title">Riwayat Catatan</h4>
                <div id="notes-list"><div class="notice" style="white-space: pre-wrap;">${b.notes}</div></div>
            </div>
            <div class="panel">
                <h3>Tambah Catatan Baru</h3>
                <form class="note-form" id="note-form">
                    <div class="field"><label>Kondisi hewan</label><select id="condition" class="search" style="width:100%"><option>Baik dan aktif</option><option>Perlu perhatian</option><option>Kurang sehat</option></select></div>
                    <div class="field"><label>Catatan perkembangan</label><textarea id="note-text" placeholder="Tuliskan aktivitas, kondisi, makanan, atau perkembangan hewan..." required></textarea></div>
                    <button class="btn" type="submit">Kirim Catatan</button>
                </form>
            </div>
        </section>
    `);

    $('#note-form').onsubmit = async (e) => {
        e.preventDefault(); 
        let text = $('#note-text').value.trim(); 
        if (!text) return;
        
        let finalNote = `[${$('#condition').value}] ${text}`;
        $('#note-form').querySelector('button').textContent = 'Mengirim...';

        try {
            const res = await fetch(`/api/bookings/${b.id}/notes`, {
                method: 'PUT',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ notes: finalNote })
            });

            if (res.ok) {
                $('#notes-list').insertAdjacentHTML('beforeend', `<div class="notice">${finalNote} <br><small>Baru saja · ${sitterName}</small></div>`);
                $('#note-form').reset(); 
            } else {
                alert('Gagal menyimpan catatan');
            }
        } catch (e) {
            console.error(e);
        } finally {
            $('#note-form').querySelector('button').textContent = 'Kirim Catatan';
        }
    };
}

function messages() {
    const activeBookings = pets.filter(booking => booking.status === 'Active');
    shell('/sitter/messages', 'Message', 'Percakapan tersimpan pada booking yang sedang berlangsung.', `
        <section class="panel">
            <div class="panel-head"><h3>Percakapan aktif</h3><span class="muted">${activeBookings.length} chat</span></div>
            ${sitterLoadError ? `<div class="notice">${escapeHtml(sitterLoadError)}</div>` : ''}
            ${activeBookings.length ? `<div class="booking-list">${activeBookings.map(booking => `
                <article class="booking-card">
                    <div class="pet-thumb">${escapeHtml(booking.owner.slice(0, 1).toUpperCase())}</div>
                    <div class="booking-main"><h4>${escapeHtml(booking.owner)}</h4>
                        <div class="booking-meta"><span>${escapeHtml(booking.pet)} · ${escapeHtml(booking.service)}</span><span>Booking #${escapeHtml(booking.id)}</span></div>
                    </div>
                    <a class="btn secondary" href="/chat-room?booking=${encodeURIComponent(booking.id)}">Buka chat →</a>
                </article>`).join('')}</div>` : '<div class="empty">Belum ada chat. Percakapan muncul saat booking berstatus Berlangsung.</div>'}
        </section>
    `);
}

function profile() {
    const isAvailable = sitterProfile.is_available === null || sitterProfile.is_available === undefined
        ? true
        : Boolean(Number(sitterProfile.is_available));
    const photo = sitterProfile.photo_url
        ? `<img src="${escapeHtml(sitterProfile.photo_url)}" alt="Foto ${escapeHtml(sitterName)}">`
        : escapeHtml(sitterName.charAt(0).toUpperCase());
    const storedRating = Number(sitterProfile.rating) || 0;
    const rating = storedRating > 0 ? storedRating : 5;
    const ratingStars = '★'.repeat(Math.round(rating)) + '☆'.repeat(5 - Math.round(rating));

    shell('/sitter/profile', 'Profile', 'Informasi akun Pet Sitter Anda.', `
        <section class="profile-layout">
            <div class="profile-card">
                <div class="profile-big">${photo}</div>
                <h3>${escapeHtml(sitterName)}</h3>
                <div class="muted">Pet Sitter</div>
                <span class="status ${isAvailable ? 'complete' : 'upcoming'}" style="margin-top:14px">${isAvailable ? 'Tersedia untuk booking' : 'Tidak tersedia'}</span>
            </div>
            <div class="panel">
                <div class="panel-head"><h3>Informasi Akun</h3><span class="muted">Dikelola oleh Admin</span></div>
                <div class="info-grid sitter-profile-info">
                    <div class="info-item"><small>Nama Pet Sitter</small><b>${escapeHtml(sitterName)}</b></div>
                    <div class="info-item"><small>Email</small><b>${escapeHtml(sitterEmail)}</b></div>
                    <div class="info-item"><small>Kota</small><b>${escapeHtml(sitterProfile.city || 'Belum diatur')}</b></div>
                    <div class="info-item"><small>Tarif per hari</small><b>${sitterProfile.price_per_day ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(sitterProfile.price_per_day)) : 'Belum diatur'}</b></div>
                    <div class="info-item"><small>${storedRating > 0 ? 'Rating' : 'Rating demo'}</small><b style="color:#e5a521;letter-spacing:2px">${ratingStars}</b><small>${rating.toFixed(1)} / 5${storedRating > 0 ? '' : ' · Simulasi demo'}</small></div>
                    <div class="info-item"><small>Status ketersediaan</small><b>${isAvailable ? 'Tersedia' : 'Tidak tersedia'}</b></div>
                </div>
                <h4 class="section-title">Bio</h4>
                <p class="muted sitter-bio">${escapeHtml(sitterProfile.bio || 'Bio belum diisi oleh Admin.')}</p>
            </div>
        </section>
    `);
}

const path = window.location.pathname;
const page = path.split('/').pop() || 'dashboard';

const routes = {
    'dashboard': dashboard,
    'bookings': bookings,
    'booking-detail': detail,
    'schedule': schedule,
    'care-notes': careNotes,
    'messages': messages,
    'profile': profile
};

async function init() {
    await Promise.all([loadSitterData(), loadSitterProfile()]);
    (routes[page] || dashboard)();
}

init();

// Keep booking lists and active chats aligned with owner/admin changes without
// refreshing the whole page. Chat messages themselves are polled by chat-room.
let sitterRefreshInProgress = false;
window.setInterval(async () => {
    if (document.visibilityState !== 'visible' || sitterRefreshInProgress
        || !['dashboard', 'bookings', 'schedule', 'messages'].includes(page)) return;
    sitterRefreshInProgress = true;
    try {
        await loadSitterData();
        (routes[page] || dashboard)();
    } finally {
        sitterRefreshInProgress = false;
    }
}, 10000);
