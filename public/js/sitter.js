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

// Data akan diisi dari API
let pets = []; 

let currentFilter = 'Semua';
const $ = s => document.querySelector(s);
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
const statusClass = s => s === 'Active' ? 'active' : s === 'Complete' ? 'complete' : 'upcoming';
const statusLabel = s => s === 'Active' ? 'Sedang Berlangsung' : s === 'Complete' ? 'Selesai' : 'Akan Datang';

// ==========================================
// FUNGSI UNTUK MENGAMBIL DATA DARI DATABASE
// ==========================================
async function loadSitterData() {
    try {
        const res = await fetch('/api/bookings/sitter', {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json'
            }
        });
        if (res.ok) {
            const json = await res.json();
            // Sesuaikan data dari database ke format UI
            pets = json.data.map(b => ({
                id: b.id,
                pet: b.pet ? b.pet.name : 'Hewan',
                kind: b.pet ? b.pet.species : '-',
                breed: b.pet ? b.pet.breed : '-',
                age: b.pet ? b.pet.age : '-',
                emoji: '🐾', // Emoji default karena DB biasanya ga nyimpen emoji
                service: b.service,
                date: b.start_date,
                time: b.start_time + ' - ' + b.end_time,
                status: b.status,
                owner: b.owner ? b.owner.name : '-',
                phone: b.owner ? b.owner.phone : '-',
                location: 'Pet Care House',
                needs: '-',
                notes: b.notes || '-'
            }));
        }
    } catch (e) {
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

// ==========================================
// FUNGSI UNTUK UPDATE STATUS KE DATABASE
// ==========================================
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
            // Jika berhasil, ambil data terbaru dan gambar ulang halamannya
            await loadSitterData();
            detail(); 
        } else {
            alert('Gagal memperbarui status');
        }
    } catch (e) {
        console.error(e);
    }
}

// ==========================================
// UI & ROUTING (Sama seperti sebelumnya)
// ==========================================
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
        <div class="pet-thumb">${b.emoji}</div>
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
                        <div class="pet-thumb">${b.emoji}</div>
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
    let tabs = ['Semua', 'Upcoming', 'Active', 'Complete'];
    shell('/sitter/bookings', 'Daftar Pesanan', 'Kelola booking yang telah ditugaskan kepada Anda.', `
        <section class="panel">
            <div class="toolbar">
                <div class="tabs">
                    ${tabs.map(t => `<button class="tab ${currentFilter === t ? 'active' : ''}" data-filter="${t}">${t === 'Semua' ? 'Semua' : t === 'Upcoming' ? 'Akan Datang' : t === 'Active' ? 'Berlangsung' : 'Selesai'} <span>${t === 'Semua' ? pets.length : pets.filter(p => p.status === t).length}</span></button>`).join('')}
                </div>
                <input class="search" id="search" placeholder="Cari nama hewan atau ID booking...">
            </div>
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
                <div class="pet-profile"><div class="pet-thumb">${b.emoji}</div><div><h3 style="margin:0 0 5px">${b.pet}</h3><div class="muted">${b.kind} · ${b.breed} · ${b.age}</div></div></div>
                <h4 class="section-title">Detail Perawatan</h4>
                <div class="info-grid">
                    <div class="info-item"><small>Jenis layanan</small><b>${b.service}</b></div>
                    <div class="info-item"><small>Tanggal</small><b>${b.date}</b></div>
                    <div class="info-item"><small>Waktu / Durasi</small><b>${b.time}</b></div>
                    <div class="info-item"><small>Lokasi</small><b>${b.location}</b></div>
                </div>
                <h4 class="section-title">Kebutuhan Khusus</h4><p class="muted">${b.needs}</p>
                <h4 class="section-title">Catatan Pet Owner</h4><p class="muted">${b.notes}</p>
            </div>
            <div class="panel">
                <h3>Informasi Pet Owner</h3>
                <h4 style="margin:17px 0 5px;font-size:14px">${b.owner}</h4>
                <div class="muted">Pet Owner</div>
                <div class="notice">☎ &nbsp; ${b.phone}</div>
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
    // Panggil fungsi update ke API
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
                        // Logika kalender sederhana
                        return `<div class="day"><b>${n > 0 && n <= 31 ? n : ''}</b></div>`
                    }).join('')}
                </div>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h3>Daftar Jadwal</h3><span class="muted">${pets.length} penugasan</span></div>
            ${pets.map(b => `
                <div class="task">
                    <div class="pet-thumb">${b.emoji}</div>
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
                <div class="pet-profile"><div class="pet-thumb">${b.emoji}</div><div><b>${b.pet} · ${b.service}</b><div class="muted">${b.id} · ${b.date}</div></div></div>
                <h4 class="section-title">Riwayat Catatan</h4>
                <div id="notes-list"><div class="notice">Belum ada catatan untuk booking ini.</div></div>
            </div>
            <div class="panel">
                <h3>Tambah Catatan Baru</h3>
                <form class="note-form" id="note-form">
                    <div class="field"><label>Kondisi hewan</label><select id="condition" class="search" style="width:100%"><option>Baik dan aktif</option><option>Perlu perhatian</option><option>Kurang sehat</option></select></div>
                    <div class="field"><label>Catatan perkembangan</label><textarea id="note-text" placeholder="Tuliskan aktivitas, kondisi, makanan, atau perkembangan hewan..." required></textarea></div>
                    <div class="field"><label>Foto perkembangan (opsional)</label><input id="note-photo" type="file" accept="image/*"></div>
                    <div id="photo-preview"></div>
                    <button class="btn" type="submit">Kirim Catatan</button>
                </form>
            </div>
        </section>
    `);
    $('#note-photo').onchange = e => { let f = e.target.files[0]; $('#photo-preview').innerHTML = f ? `<div class="notice">📷 ${f.name}</div>` : ''; };
    $('#note-form').onsubmit = e => {
        e.preventDefault(); let text = $('#note-text').value.trim(); if (!text) return;
        $('#notes-list').innerHTML = `<div class="notice"><b>${$('#condition').value}</b><br>${text}<br><small>Baru saja · ${sitterName}</small></div>`;
        $('#note-form').reset(); $('#photo-preview').innerHTML = '';
    };
}

function messages() {
    shell('/sitter/messages', 'Message', 'Percakapan hanya tersedia untuk Pet Owner dengan booking terkait.', `
        <section class="panel chat-layout">
            <div class="chat-list">
                <div class="panel-head"><h3>Percakapan</h3></div>
                ${pets.map((b, i) => `<div class="chat-person ${i === 0 ? 'selected' : ''}" data-chat="${i}"><div class="avatar">${b.owner[0]}</div><div><b style="font-size:12px">${b.owner}</b><div class="muted">${b.pet} · ${b.id}</div></div></div>`).join('')}
            </div>
            <div class="chat-body">
                <div class="chat-head" id="chat-title">Pilih percakapan</div>
                <div class="chat-messages" id="chat-messages"><div class="bubble">Silakan pilih kontak di sebelah kiri.</div></div>
                <form class="chat-compose" id="chat-form"><input id="chat-input" placeholder="Tulis pesan terkait perawatan..." required><button class="btn">Kirim</button></form>
            </div>
        </section>
    `);
    document.querySelectorAll('[data-chat]').forEach(el => el.onclick = () => {
        document.querySelectorAll('[data-chat]').forEach(x => x.classList.remove('selected')); el.classList.add('selected');
        let b = pets[+el.dataset.chat]; $('#chat-title').textContent = b.owner + ' · Booking ' + b.id;
        $('#chat-messages').innerHTML = `<div class="bubble">Halo, ada informasi terbaru tentang ${b.pet}?</div>`;
    });
    $('#chat-form').onsubmit = e => {
        e.preventDefault(); let v = $('#chat-input').value.trim();
        if (v) { $('#chat-messages').insertAdjacentHTML('beforeend', `<div class="bubble mine"></div>`); $('#chat-messages').lastElementChild.textContent = v; $('#chat-input').value = '' }
    }
}

function profile() {
    const isAvailable = sitterProfile.is_available === null || sitterProfile.is_available === undefined
        ? true
        : Boolean(Number(sitterProfile.is_available));
    const photo = sitterProfile.photo_url
        ? `<img src="${escapeHtml(sitterProfile.photo_url)}" alt="Foto ${escapeHtml(sitterName)}">`
        : escapeHtml(sitterName.charAt(0).toUpperCase());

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
                    <div class="info-item"><small>Rating</small><b>${escapeHtml(sitterProfile.rating ?? 0)} / 5</b></div>
                    <div class="info-item"><small>Status ketersediaan</small><b>${isAvailable ? 'Tersedia' : 'Tidak tersedia'}</b></div>
                </div>
                <h4 class="section-title">Bio</h4>
                <p class="muted sitter-bio">${escapeHtml(sitterProfile.bio || 'Bio belum diisi oleh Admin.')}</p>
            </div>
        </section>
    `);
}

// ==========================================
// INISIALISASI (JALANKAN FETCH DATA DULU)
// ==========================================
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
    (routes[page] || dashboard)(); // Baru render tampilannya
}

init();
