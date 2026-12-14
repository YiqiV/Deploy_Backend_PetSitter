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
        let out = [];
        for (let i = 0; i < localStorage.length; i++) {
            let k = localStorage.key(i);
            if (k?.startsWith('petcareBookings_')) {
                read(k).forEach(b => out.push({ ...b, _key: k }));
            }
        }
        return out.sort((a, b) => String(b.createdAt || b.date || '').localeCompare(String(a.createdAt || a.date || '')));
    }

    function bstatus(b) {
        if (b.refundRequest && ['Refund In Progress', 'Refund Approved'].includes(b.refundRequest.status)) return 'Refund';
        if (b.status === 'Cancelled') return 'Cancelled';
        if (b.status === 'Completed') return 'Completed';
        let start = new Date(`${b.date}T${b.time || '07:00'}:00`), end = new Date(`${b.endDate || b.date}T${b.endTime || b.time || '19:00'}:00`), now = new Date();
        return now >= end ? 'Completed' : now >= start ? 'Active' : 'Upcoming';
    }

    function sitters() { return accounts().filter(a => String(a.role || '').toLowerCase() === 'pet_sitter'); }
    function owners() { return accounts().filter(a => !['admin', 'pet_sitter'].includes(String(a.role || '').toLowerCase())); }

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
    
    function tableEmpty(cols, msg) {
        return `<tr><td colspan="${cols}" class="admin-empty">${msg}</td></tr>`;
    }

    function renderDashboard() {
        let bs = bookings(), ss = databaseSitters, os = databaseOwners;
        let paid = bs.filter(b => String(b.paymentStatus || '').toLowerCase().includes('paid'));
        let refund = bs.filter(b => b.refundRequest && ['Refund In Progress', 'Refund Approved'].includes(b.refundRequest.status));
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

        const ownersRows = $('#ownersRows');
        if (ownersRows) {
            const search = ($('#ownerSearch')?.value || '').trim().toLowerCase();
            const filtered = databaseOwners.filter(user =>
                `${user.name} ${user.email}`.toLowerCase().includes(search)
            );
            ownersRows.innerHTML = filtered.length
                ? filtered.map(user => `<tr><td>${esc(user.name)}</td><td>${esc(user.email)}</td><td>${badge('Aktif')}</td><td>—</td></tr>`).join('')
                : tableEmpty(4, 'Belum ada akun Pet Owner di database.');
        }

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
                    return `<article class="admin-card"><div class="admin-card-head">${avatar}${badge(available ? 'Tersedia' : 'Tidak tersedia')}</div><h2>${esc(sitter.name)}</h2><p class="admin-muted">${esc(sitter.email)}</p>${profile.bio ? `<p>${esc(profile.bio)}</p>` : ''}<p>${esc(profile.city || 'Lokasi belum diatur')}</p><p class="admin-muted">Rating: ${esc(profile.rating ?? '—')} · ${profile.price_per_day ? money(profile.price_per_day) + ' / hari' : 'Tarif belum diatur'}</p><button type="button" class="admin-button light" data-edit-sitter="${sitter.id}">Edit</button></article>`;
                }).join('')
                : '<article class="admin-card"><p class="admin-muted">Belum ada akun Pet Sitter di database.</p></article>';
        }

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
        rows.innerHTML = services.length
            ? services.map(service => `<tr><td>${esc(service.name)}</td><td>${money(service.price)}</td><td>${esc(service.facilities || '—')}</td><td>${esc(service.terms || '—')}</td><td>${badge(service.is_active ? 'Aktif' : 'Nonaktif')}</td><td>—</td></tr>`).join('')
            : tableEmpty(6, 'Belum ada layanan. Tekan “Tambah Layanan” untuk membuat layanan pertama.');
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!protect()) return;
        mount();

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

        $('#ownerSearch')?.addEventListener('input', () => {
            const rows = $('#ownersRows');
            if (!rows) return;
            const search = $('#ownerSearch').value.trim().toLowerCase();
            const filtered = databaseOwners.filter(user => `${user.name} ${user.email}`.toLowerCase().includes(search));
            rows.innerHTML = filtered.length
                ? filtered.map(user => `<tr><td>${esc(user.name)}</td><td>${esc(user.email)}</td><td>${badge('Aktif')}</td><td>—</td></tr>`).join('')
                : tableEmpty(4, 'Tidak ada Pet Owner yang cocok.');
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

        loadAdminServices().catch(error => {
            console.error('Gagal memuat layanan:', error);
            if ($('#servicesRows')) $('#servicesRows').innerHTML = tableEmpty(6, 'Gagal memuat layanan. Pastikan migration sudah dijalankan dan login sebagai Admin.');
        });

        loadAdminAccounts().catch(error => {
            console.error('Gagal memuat akun Admin:', error);
            if ($('#ownersRows')) $('#ownersRows').innerHTML = tableEmpty(4, 'Gagal memuat daftar Pet Owner. Periksa token dan role akun Admin.');
            if ($('#sittersGrid')) $('#sittersGrid').innerHTML = '<article class="admin-card"><p class="admin-muted">Gagal memuat daftar Pet Sitter. Periksa token dan role akun Admin.</p></article>';
        });
        
    });

})();
