(() => {
    const $ = s => document.querySelector(s);
    const $$ = s => [...document.querySelectorAll(s)];

    const KEYS = {
        accounts: 'petcareMockupAccounts',
        legacy: 'petcareAccounts',
        services: 'petcareServices',
        schedules: 'petcareAdminSchedules',
        capacity: 'petcareHouseCapacity',
        session: 'petcareAdminSession'
    };

    const adminUser = JSON.parse(localStorage.getItem('user') || '{}');
    const ADMIN = {
        id: adminUser.id || 'ADM-001',
        name: adminUser.name || 'Admin PetCare',
        email: adminUser.email || 'admin@petcare.com',
        role: 'admin',
        status: 'Approved'
    };
    let databaseOwners = [];
    let databaseSitters = [];
    let databaseBookings = [];
    let databaseScheduleBookings = null;
    let databaseServices = [];
    let databaseRefunds = [];
    let paymentRowsCache = [];

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = n => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0);
    
    const read = (k, d = []) => {
        try { let v = JSON.parse(localStorage.getItem(k) || JSON.stringify(d)); return v ?? d } catch { return d }
    };
    const write = (k, v) => localStorage.setItem(k, JSON.stringify(v));

    function accounts() {
        let a = read(KEYS.accounts), b = read(KEYS.legacy);
        let map = new Map();
        [...a, ...b].forEach(x => { if (x?.email) map.set(x.email.toLowerCase(), x) });
        return [...map.values()];
    }
    function saveAccounts(a) { write(KEYS.accounts, a); write(KEYS.legacy, a) }
    
    function bookings() {
        const byId = new Map(databaseBookings.map(booking => [String(booking.id), booking]));
        for (let i = 0; i < localStorage.length; i++) {
            let k = localStorage.key(i);
            if (k?.startsWith('petcareBookings_')) {
                read(k).forEach(b => {
                    const id = String(b?.id ?? '');
                    // Database records are authoritative when the same booking is
                    // also still present in this browser's legacy cache.
                    if (!byId.has(id)) byId.set(id, { ...b, _key: k });
                });
            }
        }
        return [...byId.values()].sort((a, b) => String(b.createdAt || b.date || '').localeCompare(String(a.createdAt || a.date || '')));
    }

    function bstatus(b) {
        if (b.refundRequest?.status === 'Refund In Progress' || b.refundRequest?.status === 'Refund Approved') return 'Refund';
        if (b.refundRequest?.status === 'Refund Rejected') return 'Refund Rejected';
        if (b.refundRequest?.status === 'Refund Returned') return 'Cancelled';
        if (b.status === 'Cancelled') return 'Cancelled';
        if (b.status === 'Completed') return 'Completed';
        let start = new Date(`${b.date}T${b.time || '07:00'}:00`), end = new Date(`${b.endDate || b.date}T${b.endTime || b.time || '19:00'}:00`), now = new Date();
        return now >= end ? 'Completed' : now >= start ? 'Active' : 'Upcoming';
    }

    async function loadDatabaseBookings() {
        const response = await fetch('/api/bookings', {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Accept': 'application/json'
            }
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Booking database gagal dimuat.');
        databaseBookings = (result.data || []).map(record => {
            const startDate = String(record.start_date || '').slice(0, 10);
            const endDate = String(record.end_date || '').slice(0, 10);
            const startTime = String(record.start_time || '').slice(0, 5);
            const endTime = String(record.end_time || '').slice(0, 5);
            const payment = record.payment || {};
            const refund = payment.refund || null;
            const refundStatus = refund ? ({ pending: 'Refund In Progress', approved: 'Refund Approved', rejected: 'Refund Rejected', refunded: 'Refund Returned', cancelled: 'Refund Cancelled' }[String(refund.status || '').toLowerCase()] || refund.status) : null;
            return {
                id: String(record.id), date: startDate, endDate, time: startTime, endTime,
                createdAt: record.created_at, pet: record.pet?.name || '—',
                sitterName: record.sitter?.name || '—', userId: record.owner?.email || record.owner_id,
                ownerName: record.owner?.name || '—', ownerPhone: record.owner?.phone || '', ownerAddress: record.owner?.address || '',
                sitterId: String(record.sitter_id || ''), rating: record.rating == null ? null : Number(record.rating),
                review: record.review || '', ratedAt: record.rated_at || '', completedAt: record.completed_at || '',
                service: record.service, status: record.status || 'Upcoming',
                paymentStatus: payment.status || 'Menunggu Pembayaran',
                refundRequest: refund ? { id: refund.id, status: refundStatus } : null,
                paymentMethod: payment.method || '', amount: Number(record.total_price || payment.amount || 0),
                _database: true
            };
        });
        renderBookingRows();
        renderDashboard();
        renderReports();
    }

    function sitters() { return accounts().filter(a => String(a.role || '').toLowerCase() === 'pet_sitter'); }
    function owners() { return accounts().filter(a => !['admin', 'pet_sitter'].includes(String(a.role || '').toLowerCase())); }

    function renderOwnerRows(message = 'Belum ada akun Pet Owner di database.') {
        const rows = $('#ownersRows');
        if (!rows) return;
        const search = ($('#ownerSearch')?.value || '').trim().toLowerCase();
        const filtered = databaseOwners.filter(user => `${user.name} ${user.email} ${user.phone || ''} ${user.address || ''}`.toLowerCase().includes(search));
        rows.innerHTML = filtered.length
            ? filtered.map(user => {
                const isActive = user.is_active !== false && String(user.is_active) !== '0';
                return `<tr>
                    <td>${esc(user.name)}</td>
                    <td>${esc(user.email)}</td>
                    <td>${esc(user.phone || 'Belum diatur')}</td>
                    <td>${esc(user.address || 'Belum diatur')}</td>
                    <td>${badge(isActive ? 'Active' : 'Inactive')}</td>
                    <td><button type="button" class="admin-button ${isActive ? 'light' : ''}" data-toggle-owner="${esc(user.id)}" data-next-active="${isActive ? '0' : '1'}">${isActive ? 'Nonaktifkan' : 'Aktifkan'}</button></td>
                </tr>`;
            }).join('')
            : tableEmpty(6, search ? 'Tidak ada Pet Owner yang cocok.' : message);
    }

    function protect() {
        const token = localStorage.getItem('token');
        const role = localStorage.getItem('role');
        if (!token || role !== 'admin') {
            window.location.replace('/login');
            return false;
        }
        return true;
    }

    function nav() {
        let path = window.location.pathname; 
        let links = [
            ['/admin/dashboard', 'Ringkasan'],
            ['/admin/bookings', 'Booking'],
            ['/admin/users', 'Pet Owner'],
            ['/admin/sitters', 'Pet Sitter'],
            ['/admin/services', 'Layanan'],
            ['/admin/schedule', 'Jadwal'],
            ['/admin/payments', 'Transaksi'],
            ['/admin/refunds', 'Refund'],
            ['/admin/sitter-links', 'CCTV Links'],
            ['/admin/reports', 'Laporan'],
            ['/admin/settings', 'Settings']
        ];
        
        return `<header class="admin-topbar">
            <a class="admin-brand" href="/admin/dashboard">Pet<span>Care</span></a>
            <nav class="admin-nav">
                ${links.map(([url, label]) => `<a class="${path === url ? 'active' : ''}" href="${url}">${label}</a>`).join('')}
            </nav>
            <div class="admin-user">
                <div class="admin-avatar">${ADMIN.name[0]}</div>
                <div><strong>${ADMIN.name}</strong><small>${ADMIN.id} · ${ADMIN.status}</small></div>
            </div>
        </header>`;
    }

    function mount() {
        if (!protect()) return;
        let slot = $('#adminNavMount');
        if (slot) slot.outerHTML = nav();
    }

    function modal(title, fields, values, onSave) {
        let host = $('#adminModalHost');
        if (!host) {
            host = document.createElement('div');
            host.id = 'adminModalHost';
            document.body.appendChild(host);
        }
        
        host.innerHTML = `<dialog class="admin-dialog">
            <form class="admin-dialog-form">
                <div class="admin-card-head">
                    <h2>${esc(title)}</h2>
                    <button type="button" class="admin-close" aria-label="Tutup">×</button>
                </div>
                <div class="admin-form-grid">
                    ${fields.map(f => `<label class="admin-form-field ${f.type === 'textarea' ? 'admin-field-wide' : ''}">${esc(f.label)}
                        ${f.type === 'select' 
                            ? `<select name="${f.name}" ${f.required ? 'required' : ''}>
                                ${f.options.map(o => `<option value="${esc(o.value)}" ${String(values[f.name] ?? f.default ?? '') === String(o.value) ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}
                               </select>`
                            : f.type === 'textarea'
                            ? `<textarea name="${f.name}" rows="${f.rows || 4}" ${f.required ? 'required' : ''} ${f.maxlength ? `maxlength="${f.maxlength}"` : ''} ${f.placeholder ? `placeholder="${esc(f.placeholder)}"` : ''}>${esc(values[f.name] ?? '')}</textarea>`
                            : `<input name="${f.name}" type="${f.type || 'text'}" ${f.type !== 'file' ? `value="${esc(values[f.name] ?? '')}"` : ''} ${f.accept ? `accept="${esc(f.accept)}"` : ''} ${f.required ? 'required' : ''} ${f.min !== undefined ? `min="${f.min}"` : ''} ${f.placeholder ? `placeholder="${esc(f.placeholder)}"` : ''}>${f.preview ? `<img class="admin-upload-preview" id="${f.name}Preview" alt="Pratinjau ${esc(f.label)}" src="${esc(f.previewSrc || '')}" ${f.previewSrc ? '' : 'hidden'}>` : ''}`
                        }
                    </label>`).join('')}
                </div>
                <div class="admin-actions">
                    <button type="button" class="admin-button light admin-cancel">Batal</button>
                    <button class="admin-button" type="submit">Simpan</button>
                </div>
            </form>
        </dialog>`;
        
        let dlg = host.querySelector('dialog');
        const close = () => dlg.close();
        host.querySelector('.admin-close').onclick = close;
        host.querySelector('.admin-cancel').onclick = close;
        host.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', () => {
                const preview = host.querySelector(`#${input.name}Preview`);
                const file = input.files?.[0];
                if (!preview) return;
                if (!file) {
                    preview.hidden = true;
                    preview.removeAttribute('src');
                    return;
                }
                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
            });
        });
        dlg.addEventListener('click', e => { if (e.target === dlg) close() });
        host.querySelector('form').onsubmit = async e => {
            e.preventDefault();
            let data = Object.fromEntries(new FormData(e.currentTarget).entries());
            const submit = e.currentTarget.querySelector('[type="submit"]');
            submit.disabled = true;
            try {
                const result = await onSave(data);
                if (result !== false) close();
            } catch (error) {
                alert(error.message || 'Data gagal disimpan. Coba lagi.');
                submit.disabled = false;
            }
        };
        dlg.showModal();
    }

    function badge(s) {
        return `<span class="admin-status ${String(s).toLowerCase().replace(/[^a-z]+/g, '-')}">${esc(s)}</span>`;
    }

    function refundStatusLabel(status) {
        return ({ pending: 'Menunggu Admin', approved: 'Disetujui', rejected: 'Ditolak', refunded: 'Dikembalikan', cancelled: 'Dibatalkan' })[String(status || '').toLowerCase()] || 'Tidak ada refund';
    }
    
    function tableEmpty(cols, msg) {
        return `<tr><td colspan="${cols}" class="admin-empty">${msg}</td></tr>`;
    }

    function renderDashboard() {
        let bs = bookings(), ss = databaseSitters, os = databaseOwners;
        let paid = bs.filter(b => String(b.paymentStatus || '').toLowerCase().includes('paid'));
        let refund = databaseRefunds.filter(item => String(item.status || '').toLowerCase() === 'pending');
        let issues = bs.filter(b => /failed|expired|pending/i.test(String(b.paymentStatus || '')));
        
        if ($('#statBookings')) $('#statBookings').textContent = bs.length;
        if ($('#statActive')) $('#statActive').textContent = bs.filter(b => bstatus(b) === 'Active').length;
        if ($('#statSitters')) $('#statSitters').textContent = ss.length;
        if ($('#statRefunds')) $('#statRefunds').textContent = refund.length;
        if ($('#statOwners')) $('#statOwners').textContent = os.length;
        if ($('#bookingTotalNote')) $('#bookingTotalNote').textContent = `${bs.filter(b => bstatus(b) === 'Upcoming').length} booking mendatang`;
        
        if ($('#paymentNote')) $('#paymentNote').textContent = `${money(paid.reduce((n, b) => n + Number(b.amount || 0), 0))} · ${paid.length} transaksi berhasil`;
        
        if ($('#recentBookings')) {
            $('#recentBookings').innerHTML = bs.length 
                ? bs.slice(0, 6).map(b => `<tr><td><strong>${esc(b.pet || 'Hewan')}</strong><div class="admin-muted">${esc(b.id || '—')}</div></td><td>${esc(b.service || '—')}</td><td>${esc(b.date || '—')}</td><td>${badge(bstatus(b))}</td><td>${money(b.amount)}</td></tr>`).join('')
                : tableEmpty(5, 'Belum ada data booking dari Pet Owner.');
        }

        if ($('#sitterOverview')) {
            $('#sitterOverview').innerHTML = ss.slice(0, 6).map(s => `<div class="admin-sitter-row"><div class="admin-mini-avatar">${esc((s.name || 'PS').split(' ').map(x => x[0]).join('').slice(0, 2))}</div><div style="flex:1"><strong>${esc(s.name)}</strong><div class="admin-muted">${esc(s.email)}</div></div>${badge(s.status || 'Active')}</div>`).join('') || '<p class="admin-muted">Belum ada akun Pet Sitter.</p>';
        }
        
        if ($('#issueCount')) $('#issueCount').textContent = issues.length;
        if ($('#issueRows')) $('#issueRows').innerHTML = issues.length ? issues.slice(0, 4).map(b => `<p>${esc(b.id)} · ${esc(b.pet)} — ${badge(b.paymentStatus || 'Perlu ditinjau')}</p>`).join('') : '<p class="admin-muted">Tidak ada transaksi bermasalah.</p>';
        
        if ($('#dashboardChart')) drawBars($('#dashboardChart'), bs);
    }

    function renderBookingRows() {
        const rows = $('#bookingsRows');
        if (!rows) return;

        const search = ($('#bookingSearch')?.value || '').trim().toLowerCase();
        const selectedStatus = $('#bookingFilter')?.value || 'All';
        const filtered = bookings().filter(booking => {
            const status = bstatus(booking);
            const matchesStatus = selectedStatus === 'All' || status === selectedStatus;
            const searchable = [booking.id, booking.pet, booking.service, booking.sitterName, booking.ownerName, booking.ownerPhone, booking.ownerAddress]
                .map(value => String(value || '').toLowerCase())
                .join(' ');
            return matchesStatus && searchable.includes(search);
        });

        if (!filtered.length) {
            rows.innerHTML = tableEmpty(8, 'Belum ada booking yang cocok.');
            return;
        }

        rows.innerHTML = filtered.map(booking => {
            const date = booking.date
                ? new Date(`${booking.date}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
                : '—';
            const time = [booking.time, booking.endTime].filter(Boolean).join('–');
            return `<tr>
                <td>${esc(booking.id || '—')}</td>
                <td>${esc(booking.pet || '—')}</td>
                <td>${esc(booking.service || '—')}</td>
                <td>${esc(booking.sitterName || '—')}</td>
                <td><strong>${esc(booking.ownerName || '—')}</strong><div class="admin-muted">${esc(booking.ownerPhone || 'Nomor belum diatur')}</div><div class="admin-muted">${esc(booking.ownerAddress || 'Alamat belum diatur')}</div></td>
                <td>${esc(date)}${time ? `<div class="admin-muted">${esc(time)}</div>` : ''}</td>
                <td>${badge(bstatus(booking))}</td>
                <td>${money(booking.amount || 0)}</td>
            </tr>`;
        }).join('');
    }

    function drawBars(el, bs) {
        if (!el) return;
        let months = Array.from({ length: 6 }, (_, i) => {
            let d = new Date(); d.setMonth(d.getMonth() - 5 + i);
            return { label: d.toLocaleDateString('id-ID', { month: 'short' }), count: 0, amount: 0, month: d.getMonth(), year: d.getFullYear() };
        });
        bs.forEach(b => {
            let d = new Date(b.date || b.createdAt);
            let m = months.find(x => x.month === d.getMonth() && x.year === d.getFullYear());
            if (m) { m.count++; if (String(b.paymentStatus || '').toLowerCase().includes('paid')) m.amount += Number(b.amount || 0); }
        });
        let max = Math.max(1, ...months.map(x => x.count));
        el.innerHTML = months.map(x => `<div class="bar-col"><div class="bar-value">${x.count}</div><div class="bar-track"><span style="height:${Math.max(4, x.count / max * 100)}%"></span></div><small>${x.label}</small></div>`).join('');
    }

    function renderSitterAvailability() {
        const container = $('#sitterAvailability');
        if (!container) return;
        if (!databaseSitters.length) {
            container.innerHTML = '<p class="admin-muted">Belum ada akun Pet Sitter di database.</p>';
            return;
        }

        container.innerHTML = databaseSitters.map(sitter => {
            const available = sitter.profile?.is_available === null || sitter.profile?.is_available === undefined
                ? true
                : Boolean(Number(sitter.profile.is_available));
            return `<div class="availability-row">
                <div><strong>${esc(sitter.name)}</strong><small>${esc(sitter.email)}</small></div>
                <label class="admin-muted" for="availability-${esc(sitter.id)}">Status</label>
                <select id="availability-${esc(sitter.id)}" data-sitter-availability="${esc(sitter.id)}" aria-label="Ketersediaan ${esc(sitter.name)}">
                    <option value="1" ${available ? 'selected' : ''}>Tersedia</option>
                    <option value="0" ${!available ? 'selected' : ''}>Tidak tersedia</option>
                </select>
            </div>`;
        }).join('');
    }

    function renderScheduleRows() {
        const rows = $('#scheduleRows');
        if (!rows) return;

        // Keep the existing browser demo bookings visible when the database has
        // not received any bookings yet, and use database records as the source
        // once real bookings exist.
        const databaseRows = (databaseScheduleBookings || []).map(booking => ({
            id: booking.id,
            date: booking.start_date,
            time: booking.start_time,
            endDate: booking.end_date,
            endTime: booking.end_time,
            sitterName: booking.sitter?.name,
            pet: booking.pet?.name,
            service: booking.service,
            status: booking.status || 'Upcoming',
            _database: true,
        }));
        const schedule = databaseRows.length ? databaseRows : bookings();

        if (!schedule.length) {
            rows.innerHTML = tableEmpty(6, 'Belum ada jadwal booking.');
            updateCapacityUsage(schedule);
            return;
        }

        schedule.sort((a, b) => `${a.date || ''} ${a.time || ''}`.localeCompare(`${b.date || ''} ${b.time || ''}`));
        rows.innerHTML = schedule.map(booking => {
            const date = booking.date
                ? new Date(`${booking.date}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
                : '—';
            const status = booking._database ? booking.status : bstatus(booking);
            const statusLabel = status === 'Complete' ? 'Completed' : status;
            const time = [booking.time, booking.endTime].filter(Boolean).join('–');
            return `<tr>
                <td>${esc(date)}</td>
                <td>${esc(time || '—')}</td>
                <td>${esc(booking.sitterName || 'Belum ditugaskan')}</td>
                <td>${esc(booking.pet || '—')}</td>
                <td>${esc(booking.service || '—')}</td>
                <td>${badge(statusLabel)}</td>
            </tr>`;
        }).join('');
        updateCapacityUsage(schedule);
    }

    function updateCapacityUsage(schedule) {
        const note = $('#capacityUsage');
        if (!note) return;
        const raw = read(KEYS.capacity, { total: 12 });
        const capacity = Number(raw?.total || raw?.capacity || $('#houseCapacity')?.value || 12);
        const houseBookings = schedule.filter(booking =>
            String(booking.service || '').includes('Pet Care House')
            && !['Cancelled', 'Completed', 'Complete', 'Expired'].includes(String(booking.status || ''))
        ).length;
        note.textContent = `${houseBookings} booking Pet Care House aktif/mendatang · kapasitas ${capacity} hewan.`;
    }

    async function loadAdminSchedule() {
        const headers = {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
            'Accept': 'application/json'
        };
        const [scheduleResponse, capacityResponse] = await Promise.all([
            fetch('/api/admin/schedule', { headers }),
            fetch('/api/admin/settings/house-capacity', { headers })
        ]);

        if (!scheduleResponse.ok) throw new Error('Jadwal gagal dimuat. Pastikan login sebagai Admin.');
        const scheduleResult = await scheduleResponse.json();
        databaseScheduleBookings = scheduleResult.data || [];

        if (capacityResponse.ok) {
            const capacityResult = await capacityResponse.json();
            const capacity = Number(capacityResult.data?.capacity || 12);
            if ($('#houseCapacity')) $('#houseCapacity').value = capacity;
            write(KEYS.capacity, { total: capacity });
        }
        renderScheduleRows();
    }

    async function saveSitterAvailability(select) {
        const sitter = databaseSitters.find(item => String(item.id) === select.dataset.sitterAvailability);
        if (!sitter) return;
        const profile = sitter.profile || {};
        const previousValue = select.value === '1' ? '0' : '1';
        select.disabled = true;
        try {
            const response = await fetch(`/api/admin/sitters/${sitter.id}`, {
                method: 'PUT',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    name: sitter.name,
                    email: sitter.email,
                    bio: profile.bio || '',
                    city: profile.city || '',
                    price_per_day: profile.price_per_day || 0,
                    is_available: select.value
                })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Status ketersediaan gagal disimpan.');
            await loadAdminAccounts();
        } catch (error) {
            select.value = previousValue;
            alert(error.message || 'Status ketersediaan gagal disimpan.');
        } finally {
            select.disabled = false;
        }
    }

    async function loadAdminAccounts() {
        const headers = {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
            'Accept': 'application/json'
        };

        const [ownerResponse, sitterResponse] = await Promise.all([
            fetch('/api/admin/users', { headers }),
            fetch('/api/admin/sitters', { headers })
        ]);

        if (ownerResponse.ok) databaseOwners = (await ownerResponse.json()).data || [];
        if (sitterResponse.ok) databaseSitters = (await sitterResponse.json()).data || [];

        renderOwnerRows();

        const sittersGrid = $('#sittersGrid');
        if (sittersGrid) {
            sittersGrid.innerHTML = databaseSitters.length
                ? databaseSitters.map(sitter => {
                    const profile = sitter.profile || {};
                    const available = profile.is_available === null || profile.is_available === undefined
                        ? true
                        : Boolean(Number(profile.is_available));
                    const avatar = sitter.photo_url
                        ? `<img class="admin-sitter-photo" src="${esc(sitter.photo_url)}" alt="Foto ${esc(sitter.name)}">`
                        : `<div class="admin-mini-avatar">${esc((sitter.name || 'PS').split(' ').map(part => part[0]).join('').slice(0, 2))}</div>`;
                    return `<article class="admin-card"><div class="admin-card-head">${avatar}${badge(available ? 'Tersedia' : 'Tidak tersedia')}</div><h2>${esc(sitter.name)}</h2><p class="admin-muted">${esc(sitter.email)}</p>${profile.bio ? `<p>${esc(profile.bio)}</p>` : ''}<p>${esc(profile.city || 'Lokasi belum diatur')}</p><p class="admin-muted">Rating: ${esc(profile.rating ?? '—')} · ${profile.price_per_day ? money(profile.price_per_day) + ' / hari' : 'Tarif belum diatur'}</p><div class="admin-actions"><button type="button" class="admin-button light" data-edit-sitter="${sitter.id}">Edit</button><button type="button" class="admin-button danger" data-delete-sitter="${sitter.id}">Hapus</button></div></article>`;
                }).join('')
                : '<article class="admin-card"><p class="admin-muted">Belum ada akun Pet Sitter di database.</p></article>';
        }

        renderSitterAvailability();

        if ($('#statBookings')) renderDashboard();
    }

    async function loadAdminServices() {
        const rows = $('#servicesRows');
        if (!rows) return;

        const response = await fetch('/api/admin/services', {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Accept': 'application/json'
            }
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Gagal memuat layanan.');

        const services = result.data || [];
        databaseServices = services;
        rows.innerHTML = services.length
            ? services.map(service => `<tr><td><strong>${esc(service.name)}</strong>${service.description ? `<div class="admin-muted">${esc(service.description)}</div>` : ''}</td><td>${money(service.price)}</td><td>${esc(service.facilities || '—')}</td><td>${esc(service.terms || '—')}</td><td>${badge(service.is_active ? 'Aktif' : 'Nonaktif')}</td><td><div class="admin-actions"><button class="admin-button light" type="button" data-edit-service="${esc(service.id)}">Ubah</button><button class="admin-button danger" type="button" data-delete-service="${esc(service.id)}">Hapus</button></div></td></tr>`).join('')
            : tableEmpty(6, 'Belum ada layanan. Tekan “Tambah Layanan” untuk membuat layanan pertama.');
    }

    async function loadAdminPayments() {
        const rows = $('#paymentsRows');

        let payments = [];
        try {
            const response = await fetch('/api/admin/payments', {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    'Accept': 'application/json'
                }
            });
            const result = await response.json();
            if (response.ok) payments = result.data || [];
        } catch (error) {
            console.warn('Data transaksi server belum tersedia; menampilkan transaksi demo lokal.', error);
        }

        const databasePaymentRows = payments.map(payment => ({
            id: payment.id,
            bookingId: payment.booking_id,
            pet: payment.pet_name || '—',
            method: payment.method || 'QRIS',
            amount: payment.amount,
            status: payment.status || 'pending',
            refundStatus: payment.refund_status || '',
            date: payment.paid_at || payment.created_at,
            owner: payment.owner_name || '—',
            transactionCode: payment.transaction_code || '—',
            source: 'database'
        }));
        const localPaymentRows = bookings().filter(booking => booking.paymentStatus || booking.paymentMethod).map(booking => ({
            id: booking.id,
            bookingId: booking.id,
            pet: booking.pet || '—',
            method: booking.paymentMethod || '—',
            amount: booking.amount || 0,
            status: booking.paymentStatus || 'Menunggu Pembayaran',
            refundStatus: booking.refundRequest?.status || '',
            date: booking.paidAt || booking.createdAt || booking.date,
            owner: booking.userEmail || booking.userId || 'Demo lokal',
            transactionCode: booking.id,
            source: 'local'
        }));
        const transactionsByBooking = new Map(databasePaymentRows.map(payment => [String(payment.bookingId), payment]));
        localPaymentRows.forEach(payment => {
            if (!transactionsByBooking.has(String(payment.bookingId))) {
                transactionsByBooking.set(String(payment.bookingId), payment);
            }
        });
        paymentRowsCache = [...transactionsByBooking.values()].sort((a, b) => String(b.date || '').localeCompare(String(a.date || '')));

        if (rows) rows.innerHTML = paymentRowsCache.length
            ? paymentRowsCache.map(payment => `<tr>
                <td>${esc(payment.bookingId)}</td>
                <td>${esc(payment.pet)}</td>
                <td>${esc(payment.method)}</td>
                <td>${money(payment.amount)}</td>
                <td>${badge(payment.status)}</td>
                <td>${esc(payment.date ? new Date(payment.date).toLocaleDateString('id-ID') : '—')}</td>
                <td><button class="admin-button light" type="button" data-payment-detail="${esc(payment.id)}">Detail</button></td>
            </tr>`).join('')
            : tableEmpty(7, 'Belum ada transaksi pembayaran.');

        renderReports();
        return paymentRowsCache;
    }

    function reportRows() {
        const start = $('#reportStart')?.value || '';
        const end = $('#reportEnd')?.value || '';
        return paymentRowsCache.filter(payment => {
            const date = String(payment.date || '').slice(0, 10);
            return (!start || date >= start) && (!end || date <= end);
        });
    }

    function renderReports() {
        if (!$('#reportTransactions')) return;
        const rows = reportRows();
        const successful = rows.filter(payment => /paid|success|berhasil|completed/i.test(String(payment.status || '')));
        $('#reportTransactions').textContent = String(successful.length);
        $('#reportRevenue').textContent = money(successful.reduce((sum, payment) => sum + Number(payment.amount || 0), 0));

        const start = $('#reportStart')?.value || '';
        const end = $('#reportEnd')?.value || '';
        const inDateRange = booking => (!start || booking.date >= start) && (!end || booking.date <= end);
        const filteredBookings = databaseBookings.filter(inDateRange);
        const ratingsBySitter = new Map();
        filteredBookings.filter(booking => booking.rating !== null).forEach(booking => {
            const key = booking.sitterId || booking.sitterName;
            const entry = ratingsBySitter.get(key) || { name: booking.sitterName, ratings: [] };
            entry.ratings.push(booking.rating);
            ratingsBySitter.set(key, entry);
        });
        const ratingRows = $('#ratingRows');
        if (ratingRows) {
            const ratings = [...ratingsBySitter.values()].sort((a, b) => a.name.localeCompare(b.name));
            ratingRows.innerHTML = ratings.length
                ? ratings.map(entry => `<tr><td>${esc(entry.name)}</td><td>${entry.ratings.length}</td><td>${(entry.ratings.reduce((sum, value) => sum + value, 0) / entry.ratings.length).toFixed(2)} / 5</td></tr>`).join('')
                : tableEmpty(3, 'Belum ada rating pada rentang tanggal ini.');
        }

        const completed = filteredBookings.filter(booking => bstatus(booking) === 'Completed');
        const completedRows = $('#completedScheduleRows');
        if (completedRows) {
            completedRows.innerHTML = completed.length
                ? completed.map(booking => `<tr><td>${esc(booking.date || '—')}</td><td>${esc(booking.sitterName || '—')}</td><td>${esc(booking.pet || '—')}</td><td>${esc(booking.service || '—')}</td><td>${badge('Completed')}</td></tr>`).join('')
                : tableEmpty(5, 'Belum ada jadwal selesai pada rentang tanggal ini.');
        }

        const transactionRows = $('#reportPaymentRows');
        if (transactionRows) {
            transactionRows.innerHTML = rows.length
                ? rows.map(payment => `<tr><td>${esc(payment.bookingId || '—')}</td><td>${esc(payment.pet || '—')}</td><td>${esc(payment.owner || '—')}</td><td>${esc(payment.method || '—')}</td><td>${money(payment.amount)}</td><td>${badge(payment.status || '—')}</td><td>${badge(refundStatusLabel(payment.refundStatus))}</td><td>${esc(payment.date ? new Date(payment.date).toLocaleDateString('id-ID') : '—')}</td></tr>`).join('')
                : tableEmpty(7, 'Belum ada transaksi pada rentang tanggal ini.');
        }
    }

    function reportRatingRows() {
        const start = $('#reportStart')?.value || '';
        const end = $('#reportEnd')?.value || '';
        const grouped = new Map();
        databaseBookings.filter(booking => booking.rating !== null && (!start || booking.date >= start) && (!end || booking.date <= end)).forEach(booking => {
            const key = booking.sitterId || booking.sitterName;
            const item = grouped.get(key) || { name: booking.sitterName, ratings: [] };
            item.ratings.push(booking.rating);
            grouped.set(key, item);
        });
        return [...grouped.values()].map(item => [item.name, item.ratings.length, (item.ratings.reduce((sum, rating) => sum + rating, 0) / item.ratings.length).toFixed(2)]);
    }

    function reportCompletedRows() {
        const start = $('#reportStart')?.value || '';
        const end = $('#reportEnd')?.value || '';
        return databaseBookings.filter(booking => bstatus(booking) === 'Completed' && (!start || booking.date >= start) && (!end || booking.date <= end));
    }

    function refundRequests() {
        return databaseRefunds.map(refund => {
            const booking = refund.payment?.booking || {};
            const status = ({ pending: 'Refund In Progress', approved: 'Refund Approved', rejected: 'Refund Rejected', refunded: 'Refund Returned' })[String(refund.status || '').toLowerCase()] || refund.status;
            return {
                id: refund.id,
                bookingId: booking.id,
                userEmail: booking.owner?.email || '—',
                pet: booking.pet?.name || '—',
                date: booking.start_date || '—',
                amount: refund.amount,
                refund: { ...refund, status }
            };
        });
    }

    async function loadAdminRefunds() {
        const response = await fetch('/api/admin/refunds', {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}`, 'Accept': 'application/json' }
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Pengajuan refund gagal dimuat.');
        databaseRefunds = result.data || [];
        renderRefundQueue();
        renderDashboard();
    }

    function renderRefundQueue() {
        const rows = $('#refundRows');
        if (!rows) return;
        const requests = refundRequests();
        rows.innerHTML = requests.length ? requests.map(booking => {
            const refund = booking.refund;
            const pending = refund.status === 'Refund In Progress';
            const reason = [refund.reason, refund.explanation].filter(Boolean).join(': ');
            return `<tr>
                <td>${esc(booking.bookingId || '—')}</td>
                <td>${esc(booking.userEmail || booking.userId || 'Demo lokal')}</td>
                <td>${esc(booking.pet || '—')}</td>
                <td>${esc(booking.date || '—')}</td>
                <td>${money(booking.amount || 0)}</td>
                <td>${esc(reason || '—')}${refund.proof ? `<div><button class="admin-button light" type="button" data-refund-proof="${esc(booking.id)}">Lihat bukti</button></div>` : ''}</td>
                <td>${badge(refund.status || 'Refund In Progress')}</td>
                <td>${esc(refund.created_at ? new Date(refund.created_at).toLocaleString('id-ID') : '—')}</td>
                <td>${pending ? `<div class="admin-actions"><button class="admin-button" type="button" data-refund-action="approve" data-refund-id="${esc(refund.id)}">Setujui</button><button class="admin-button danger" type="button" data-refund-action="reject" data-refund-id="${esc(refund.id)}">Tolak</button></div>` : '—'}</td>
            </tr>`;
        }).join('') : tableEmpty(9, 'Belum ada pengajuan refund di database.');
    }

    function showRefundProof(refundId) {
        const request = refundRequests().find(item => String(item.id) === String(refundId));
        if (!request?.refund?.proof) {
            alert('Bukti refund tidak ditemukan. Muat ulang daftar refund lalu coba lagi.');
            return;
        }

        let dialog = $('#refundProofDialog');
        if (!dialog) {
            dialog = document.createElement('dialog');
            dialog.id = 'refundProofDialog';
            dialog.className = 'admin-dialog';
            dialog.innerHTML = `<form method="dialog" class="admin-dialog-form"><div class="admin-card-head"><h2>Bukti Pengajuan Refund</h2><button type="submit" class="admin-close" aria-label="Tutup">×</button></div><img alt="Bukti pengajuan refund" style="display:block;max-width:100%;max-height:70vh;margin:0 auto;object-fit:contain;border-radius:12px"></form>`;
            dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
            document.body.appendChild(dialog);
        }

        dialog.querySelector('img').src = request.refund.proof;
        if (!dialog.open) dialog.showModal();
    }

    async function decideRefund(refundId, decision) {
        const adminNote = decision === 'reject' ? (window.prompt('Catatan penolakan (opsional):') || '') : '';
        const response = await fetch(`/api/refunds/${encodeURIComponent(refundId)}/${decision}`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ admin_note: adminNote })
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.message || 'Pengajuan refund gagal diperbarui.');
        await loadAdminRefunds();
    }

    function downloadCsv(filename, records) {
        if (!records.length) {
            alert('Tidak ada data untuk diunduh pada rentang tanggal ini.');
            return;
        }
        const csv = records.map(row => row.map(value => `"${String(value ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }));
        link.download = filename;
        link.click();
        URL.revokeObjectURL(link.href);
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!protect()) return;
        mount();

        renderBookingRows();
        $('#bookingSearch')?.addEventListener('input', renderBookingRows);
        $('#bookingFilter')?.addEventListener('change', renderBookingRows);
        loadDatabaseBookings().catch(error => {
            console.error('Gagal memuat booking dari database:', error);
            if ($('#bookingsRows')) $('#bookingsRows').innerHTML = tableEmpty(8, esc(error.message));
        });

        $('#capacityForm')?.addEventListener('submit', async event => {
            event.preventDefault();
            const input = $('#houseCapacity');
            const capacity = Number(input.value);
            if (!Number.isInteger(capacity) || capacity < 1 || capacity > 500) {
                alert('Masukkan kapasitas antara 1 dan 500 hewan.');
                return;
            }
            const button = event.currentTarget.querySelector('[type="submit"]');
            button.disabled = true;
            try {
                const response = await fetch('/api/admin/settings/house-capacity', {
                    method: 'PUT',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ capacity })
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Kapasitas gagal disimpan.');
                write(KEYS.capacity, { total: capacity });
                updateCapacityUsage(databaseScheduleBookings || []);
                alert(result.message || 'Kapasitas berhasil disimpan.');
            } catch (error) {
                alert(error.message || 'Kapasitas gagal disimpan.');
            } finally {
                button.disabled = false;
            }
        });

        $('#sitterAvailability')?.addEventListener('change', event => {
            const select = event.target.closest('[data-sitter-availability]');
            if (select) saveSitterAvailability(select);
        });
        $('#refreshSchedule')?.addEventListener('click', () => {
            loadAdminSchedule().catch(error => alert(error.message));
            loadAdminAccounts().catch(error => console.error('Gagal memuat ketersediaan sitter:', error));
        });
        loadAdminSchedule().catch(error => {
            console.error('Gagal memuat jadwal admin:', error);
            if ($('#scheduleRows')) $('#scheduleRows').innerHTML = tableEmpty(6, esc(error.message));
            if ($('#capacityUsage')) $('#capacityUsage').textContent = error.message;
        });
        let scheduleRefreshInProgress = false;
        if (window.location.pathname.replace(/\/$/, '') === '/admin/schedule') {
            window.setInterval(async () => {
                if (document.visibilityState !== 'visible' || scheduleRefreshInProgress) return;
                scheduleRefreshInProgress = true;
                try { await loadAdminSchedule(); }
                catch (error) { console.error('Gagal memperbarui jadwal admin:', error); }
                finally { scheduleRefreshInProgress = false; }
            }, 15000);
        }

        // Logout API
        $('#adminLogout')?.addEventListener('click', () => {
            fetch('/api/logout', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    'Accept': 'application/json'
                }
            }).finally(() => {
                localStorage.removeItem('token');
                localStorage.removeItem('role');
                localStorage.removeItem('user');
                window.location.replace('/login');
            });
        });

        $('#ownerSearch')?.addEventListener('input', () => renderOwnerRows());
        $('#ownersRows')?.addEventListener('click', async event => {
            const button = event.target.closest('[data-toggle-owner]');
            if (!button) return;
            const owner = databaseOwners.find(item => String(item.id) === button.dataset.toggleOwner);
            if (!owner) return;
            const nextActive = button.dataset.nextActive === '1';
            const verb = nextActive ? 'mengaktifkan' : 'menonaktifkan';
            if (!window.confirm(`Yakin ingin ${verb} akun ${owner.name}?`)) return;

            button.disabled = true;
            try {
                const response = await fetch(`/api/admin/owners/${owner.id}/status`, {
                    method: 'PUT',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ is_active: nextActive })
                });
                const result = await response.json();
                if (!response.ok) {
                    const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validation || result.message || 'Status Pet Owner gagal diperbarui.');
                }
                await loadAdminAccounts();
                alert(result.message || 'Status Pet Owner diperbarui.');
            } catch (error) {
                button.disabled = false;
                alert(error.message || 'Status Pet Owner gagal diperbarui.');
            }
        });

        $('#addSitter')?.addEventListener('click', () => {
            modal('Tambah Pet Sitter', [
                { name: 'name', label: 'Nama lengkap', required: true },
                { name: 'email', label: 'Email login', type: 'email', required: true },
                { name: 'password', label: 'Password awal (minimal 8 karakter)', type: 'password', required: true },
                { name: 'photo', label: 'Foto profil (opsional)', type: 'file', accept: 'image/jpeg,image/png,image/webp', preview: true },
                { name: 'city', label: 'Kota', placeholder: 'Opsional' },
                { name: 'price_per_day', label: 'Tarif per hari (Rp)', type: 'number', min: 0, placeholder: 'Opsional' },
                { name: 'bio', label: 'Bio Pet Sitter', type: 'textarea', rows: 4, maxlength: 2000, placeholder: 'Ceritakan pengalaman dan keahlian merawat hewan' }
            ], {}, async data => {
                const formData = new FormData();
                Object.entries(data).forEach(([key, value]) => {
                    if (value instanceof File) {
                        if (value.size > 0) formData.append(key, value);
                    } else {
                        formData.append(key, value);
                    }
                });

                const response = await fetch('/api/admin/sitters', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const result = await response.json();
                if (!response.ok) {
                    const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validation || result.message || 'Gagal membuat akun Pet Sitter.');
                }
                await loadAdminAccounts();
                alert(result.message || 'Akun Pet Sitter berhasil dibuat.');
            });
        });

        $('#sittersGrid')?.addEventListener('click', event => {
            const deleteButton = event.target.closest('[data-delete-sitter]');
            if (deleteButton) {
                const sitter = databaseSitters.find(item => String(item.id) === deleteButton.dataset.deleteSitter);
                if (!sitter || !window.confirm(`Hapus akun Pet Sitter ${sitter.name} dari daftar aktif? Riwayat booking tetap disimpan.`)) return;
                deleteButton.disabled = true;
                fetch(`/api/admin/sitters/${sitter.id}`, {
                    method: 'DELETE',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json'
                    }
                }).then(async response => {
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Akun Pet Sitter gagal dihapus.');
                    await loadAdminAccounts();
                    alert(result.message || 'Akun Pet Sitter berhasil dihapus.');
                }).catch(error => {
                    deleteButton.disabled = false;
                    alert(error.message || 'Akun Pet Sitter gagal dihapus.');
                });
                return;
            }

            const button = event.target.closest('[data-edit-sitter]');
            if (!button) return;

            const sitter = databaseSitters.find(item => String(item.id) === button.dataset.editSitter);
            if (!sitter) return;
            const profile = sitter.profile || {};

            modal('Edit Pet Sitter', [
                { name: 'name', label: 'Nama lengkap', required: true },
                { name: 'email', label: 'Email login', type: 'email', required: true },
                { name: 'password', label: 'Password baru (kosongkan jika tidak diubah)', type: 'password', placeholder: 'Opsional' },
                { name: 'is_available', label: 'Status ketersediaan', type: 'select', options: [{ value: '1', label: 'Tersedia' }, { value: '0', label: 'Tidak tersedia' }] },
                { name: 'city', label: 'Kota', placeholder: 'Opsional' },
                { name: 'price_per_day', label: 'Tarif per hari (Rp)', type: 'number', min: 0, placeholder: 'Opsional' },
                { name: 'bio', label: 'Bio Pet Sitter', type: 'textarea', rows: 4, maxlength: 2000, placeholder: 'Ceritakan pengalaman dan keahlian merawat hewan' },
                { name: 'photo', label: 'Ganti foto profil (opsional)', type: 'file', accept: 'image/jpeg,image/png,image/webp', preview: true, previewSrc: sitter.photo_url }
            ], {
                name: sitter.name,
                email: sitter.email,
                city: profile.city || '',
                price_per_day: profile.price_per_day ?? '',
                bio: profile.bio || '',
                is_available: profile.is_available === false || String(profile.is_available) === '0' ? '0' : '1'
            }, async data => {
                const formData = new FormData();
                formData.append('_method', 'PUT');
                Object.entries(data).forEach(([key, value]) => {
                    if (value instanceof File) {
                        if (value.size > 0) formData.append(key, value);
                    } else {
                        formData.append(key, value);
                    }
                });

                const response = await fetch(`/api/admin/sitters/${sitter.id}`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const result = await response.json();
                if (!response.ok) {
                    const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validation || result.message || 'Gagal memperbarui akun Pet Sitter.');
                }
                await loadAdminAccounts();
                alert(result.message || 'Akun Pet Sitter berhasil diperbarui.');
            });
        });

        $('#addService')?.addEventListener('click', () => {
            modal('Tambah Layanan', [
                { name: 'name', label: 'Nama layanan', required: true },
                { name: 'description', label: 'Deskripsi', type: 'textarea', rows: 3, maxlength: 2000 },
                { name: 'price', label: 'Harga (Rp)', type: 'number', min: 0, required: true },
                { name: 'facilities', label: 'Fasilitas' },
                { name: 'terms', label: 'Ketentuan' }
            ], {}, async data => {
                const response = await fetch('/api/admin/services', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (!response.ok) {
                    const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validation || result.message || 'Gagal menambahkan layanan.');
                }
                await loadAdminServices();
                alert(result.message || 'Layanan berhasil ditambahkan.');
            });
        });

        $('#servicesRows')?.addEventListener('click', async event => {
            const editButton = event.target.closest('[data-edit-service]');
            const deleteButton = event.target.closest('[data-delete-service]');
            if (!editButton && !deleteButton) return;

            const serviceId = (editButton || deleteButton).dataset[editButton ? 'editService' : 'deleteService'];
            const service = databaseServices.find(item => String(item.id) === String(serviceId));
            if (!service) return;

            if (deleteButton) {
                if (!window.confirm(`Hapus layanan “${service.name}”?`)) return;
                deleteButton.disabled = true;
                try {
                    const response = await fetch(`/api/admin/services/${service.id}`, {
                        method: 'DELETE',
                        headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}`, 'Accept': 'application/json' }
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Layanan gagal dihapus.');
                    await loadAdminServices();
                    alert(result.message || 'Layanan berhasil dihapus.');
                } catch (error) {
                    deleteButton.disabled = false;
                    alert(error.message || 'Layanan gagal dihapus.');
                }
                return;
            }

            modal('Ubah Layanan', [
                { name: 'name', label: 'Nama layanan', required: true },
                { name: 'description', label: 'Deskripsi', type: 'textarea', rows: 3, maxlength: 2000 },
                { name: 'price', label: 'Harga (Rp)', type: 'number', min: 0, required: true },
                { name: 'facilities', label: 'Fasilitas' },
                { name: 'terms', label: 'Ketentuan' },
                { name: 'is_active', label: 'Status layanan', type: 'select', options: [{ value: '1', label: 'Aktif' }, { value: '0', label: 'Nonaktif' }] }
            ], {
                name: service.name,
                description: service.description || '',
                price: service.price,
                facilities: service.facilities || '',
                terms: service.terms || '',
                is_active: service.is_active ? '1' : '0'
            }, async data => {
                data.is_active = data.is_active === '1';
                const response = await fetch(`/api/admin/services/${service.id}`, {
                    method: 'PUT',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (!response.ok) {
                    const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validation || result.message || 'Layanan gagal diperbarui.');
                }
                await loadAdminServices();
                alert(result.message || 'Layanan berhasil diperbarui.');
            });
        });

        $('#paymentsRows')?.addEventListener('click', event => {
            const button = event.target.closest('[data-payment-detail]');
            if (!button) return;
            const payment = paymentRowsCache.find(item => String(item.id) === button.dataset.paymentDetail);
            if (!payment) return;
            alert([
                `Booking: ${payment.bookingId}`,
                `Hewan: ${payment.pet}`,
                `Pemilik: ${payment.owner}`,
                `Metode: ${payment.method}`,
                `Nominal: ${money(payment.amount)}`,
                `Status: ${payment.status}`,
                `Kode transaksi: ${payment.transactionCode}`
            ].join('\n'));
        });
        $('#refreshPayments')?.addEventListener('click', () => loadAdminPayments());

        renderRefundQueue();
        loadAdminRefunds().catch(error => {
            console.error('Gagal memuat pengajuan refund:', error);
            if ($('#refundRows')) $('#refundRows').innerHTML = tableEmpty(9, esc(error.message));
        });
        $('#refreshRefunds')?.addEventListener('click', () => loadAdminRefunds().catch(error => alert(error.message)));
        $('#refundRows')?.addEventListener('click', event => {
            const proofButton = event.target.closest('[data-refund-proof]');
            if (proofButton) {
                showRefundProof(proofButton.dataset.refundProof);
                return;
            }

            const actionButton = event.target.closest('[data-refund-action]');
            if (!actionButton) return;
            const decision = actionButton.dataset.refundAction;
            const verb = decision === 'approve' ? 'menyetujui' : 'menolak';
            if (!window.confirm(`Yakin ${verb} pengajuan refund ini?`)) return;
            decideRefund(actionButton.dataset.refundId, decision).catch(error => {
                alert(error.message || 'Pengajuan refund gagal diperbarui.');
            });
        });

        $('#applyReportFilter')?.addEventListener('click', renderReports);
        $('#reportStart')?.addEventListener('change', renderReports);
        $('#reportEnd')?.addEventListener('change', renderReports);
        $('#downloadTransactions')?.addEventListener('click', () => {
            const rows = reportRows();
            downloadCsv('petcare-transaksi.csv', [
                ['Booking ID', 'Hewan', 'Pemilik', 'Metode', 'Nominal', 'Status Pembayaran', 'Status Refund', 'Tanggal', 'Kode Transaksi'],
                ...rows.map(payment => [payment.bookingId, payment.pet, payment.owner, payment.method, payment.amount, payment.status, refundStatusLabel(payment.refundStatus), payment.date, payment.transactionCode])
            ]);
        });
        $('#downloadRatings')?.addEventListener('click', () => downloadCsv('petcare-rating-sitter.csv', [
            ['Pet Sitter', 'Jumlah Rating', 'Rata-rata Rating'],
            ...reportRatingRows()
        ]));
        $('#downloadSchedules')?.addEventListener('click', () => downloadCsv('petcare-jadwal-selesai.csv', [
            ['Tanggal', 'Pet Sitter', 'Hewan', 'Layanan', 'Status'],
            ...reportCompletedRows().map(booking => [booking.date, booking.sitterName, booking.pet, booking.service, 'Completed'])
        ]));

        loadAdminServices().catch(error => {
            console.error('Gagal memuat layanan:', error);
            if ($('#servicesRows')) $('#servicesRows').innerHTML = tableEmpty(6, 'Gagal memuat layanan. Pastikan migration sudah dijalankan dan login sebagai Admin.');
        });

        loadAdminPayments().catch(error => {
            console.error('Gagal memuat transaksi:', error);
            if ($('#paymentsRows')) $('#paymentsRows').innerHTML = tableEmpty(7, 'Gagal memuat transaksi.');
        });

        loadAdminAccounts().catch(error => {
            console.error('Gagal memuat akun Admin:', error);
            if ($('#ownersRows')) $('#ownersRows').innerHTML = tableEmpty(6, 'Gagal memuat daftar Pet Owner. Periksa token dan role akun Admin.');
            if ($('#sittersGrid')) $('#sittersGrid').innerHTML = '<article class="admin-card"><p class="admin-muted">Gagal memuat daftar Pet Sitter. Periksa token dan role akun Admin.</p></article>';
        });

        const adminPath = window.location.pathname.replace(/\/$/, '');
        let liveRefreshInProgress = false;
        if (['/admin/dashboard', '/admin/reports'].includes(adminPath)) {
            window.setInterval(async () => {
                if (document.visibilityState !== 'visible' || liveRefreshInProgress) return;
                liveRefreshInProgress = true;
                try {
                    await Promise.all([loadDatabaseBookings(), loadAdminPayments(), loadAdminRefunds()]);
                } catch (error) {
                    console.error('Gagal memperbarui rekap admin:', error);
                } finally {
                    liveRefreshInProgress = false;
                }
            }, 15000);
        }
        
    });

})();
