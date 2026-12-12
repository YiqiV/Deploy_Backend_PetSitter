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
            ['/admin/reports', 'Laporan']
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
                    ${fields.map(f => `<label>${esc(f.label)}
                        ${f.type === 'select' 
                            ? `<select name="${f.name}" ${f.required ? 'required' : ''}>
                                ${f.options.map(o => `<option value="${esc(o.value)}" ${String(values[f.name] ?? f.default ?? '') === String(o.value) ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}
                               </select>`
                            : `<input name="${f.name}" type="${f.type || 'text'}" value="${esc(values[f.name] ?? '')}" ${f.required ? 'required' : ''} ${f.min !== undefined ? `min="${f.min}"` : ''} ${f.placeholder ? `placeholder="${esc(f.placeholder)}"` : ''}>`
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
        dlg.addEventListener('click', e => { if (e.target === dlg) close() });
        host.querySelector('form').onsubmit = e => {
            e.preventDefault();
            let data = Object.fromEntries(new FormData(e.currentTarget).entries());
            onSave(data);
            close();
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
        let bs = bookings(), ss = sitters(), os = owners();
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

        if ($('#statBookings')) renderDashboard();
        
    });

})();