<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Pendekin') }}</title>
    <style>
        :root { color-scheme: light dark; }
        body { font-family: system-ui, sans-serif; max-width: 560px; margin: 40px auto; padding: 0 16px; line-height: 1.5; }
        section { border-top: 1px solid #8884; padding: 16px 0; }
        label { display: block; margin-top: 8px; }
        input:not([type=checkbox]) { width: 100%; box-sizing: border-box; padding: 6px; font: inherit; }
        button { margin-top: 10px; padding: 6px 14px; font: inherit; cursor: pointer; }
        pre { background: #8882; padding: 8px; overflow-x: auto; white-space: pre-wrap; word-break: break-all; }
        small { opacity: .7; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 6px; border-bottom: 1px solid #8884; vertical-align: middle; white-space: nowrap; }
        /* Kolom tujuan mengisi sisa lebar; URL panjang dipotong "…", URL lengkap muncul saat kursor diarahkan. */
        td.url { width: 100%; max-width: 0; overflow: hidden; text-overflow: ellipsis; }
        td button { margin: 0 4px 0 0; padding: 2px 8px; }
        .ok { color: #1a7f37; } .err { color: #cf222e; }
    </style>
</head>
<body>
    <h1>Pendekin</h1>

    <section>
        <h2>Buat short link</h2>
        <form id="create">
            <label for="url">URL tujuan</label>
            <input id="url" name="url" type="text" placeholder="https://www.google.com" required>
            <label for="alias">Alias (opsional)</label>
            <input id="alias" name="alias" type="text" placeholder="huruf, angka, atau -">
            <small>Nama kode pilihan sendiri, misalnya <code>tubes</code> → <code>/tubes</code>. Kosongkan untuk kode acak 6 karakter. Alias milikmu yang sudah ada akan diperbarui.</small>
            <label><input id="inactive" type="checkbox"> Buat sebagai nonaktif (410)</label>
            <button type="submit">Buat</button>
        </form>
        <p id="create-status" aria-live="polite"></p>
        <p id="create-link"></p>
        <pre id="create-body" hidden></pre>
    </section>

    <section>
        <h2>Link saya</h2>
        <p><small>Link dikenali lewat token pemilik yang disimpan di browser ini: <code id="token"></code>. Link tanpa pemilik (mis. <code>contoh</code> dari seeder untuk smoke test Jenkins) tidak tampil di sini.</small></p>
        <button id="load">Muat daftar</button>
        <p id="list-status" aria-live="polite"></p>
        <table id="list" hidden>
            <thead><tr><th>Kode</th><th>Tujuan</th><th>Status</th><th>Klik</th><th>Aksi</th></tr></thead>
            <tbody></tbody>
        </table>
        <pre id="stats" hidden></pre>
    </section>

    <section>
        <h2>Tes redirect</h2>
        <p>Cek status <code>/{kode}</code>: 302 ke URL tujuan, 404 kalau tidak ada atau sudah dihapus, 410 kalau nonaktif/kedaluwarsa.</p>
        <form id="open">
            <label for="code">Kode</label>
            <input id="code" type="text" list="my-codes" placeholder="pilih dari link saya atau ketik kode" autocomplete="off" required>
            <datalist id="my-codes"></datalist>
            <button type="submit">Cek status</button>
            <button type="button" id="open-tab">Buka di tab baru</button>
        </form>
        <p id="open-status" aria-live="polite"></p>
    </section>

    <section>
        <h2>Health</h2>
        <button id="health">Cek /health</button>
        <p id="health-status" aria-live="polite"></p>
    </section>

    <script>
        const $ = (id) => document.getElementById(id);

        // Token pemilik: dibuat sekali per browser. Tanpa localStorage (mis. mode privat) token hanya berlaku sampai halaman ditutup.
        function ownerToken() {
            let token = null;
            try { token = localStorage.getItem('pendekin-owner-token'); } catch {}
            if (!token) {
                token = Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('');
                try { localStorage.setItem('pendekin-owner-token', token); } catch {}
            }
            return token;
        }
        const TOKEN = ownerToken();
        $('token').textContent = TOKEN;

        const JSON_HEADERS = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Owner-Token': TOKEN };

        function setStatus(el, ok, text) {
            el.textContent = text;
            el.className = ok ? 'ok' : 'err';
        }

        // Semua request lewat sini supaya server mati / jaringan putus tampil sebagai pesan, bukan diam.
        async function request(url, options = {}) {
            try {
                const res = await fetch(url, { headers: JSON_HEADERS, ...options });
                const data = await res.json().catch(() => ({}));
                return { status: res.status, ok: res.ok, data };
            } catch (err) {
                return { status: 0, ok: false, data: { message: 'Server tidak bisa dihubungi: ' + err.message } };
            }
        }

        const createLink = (body) => request('/api/links', { method: 'POST', body: JSON.stringify(body) });

        // redirect: 'manual' -> 302 tidak diikuti; browser menyembunyikan statusnya (opaqueredirect), jadi ditulis 302.
        async function checkCode(code) {
            try {
                const res = await fetch('/' + encodeURIComponent(code), { headers: { 'Accept': 'application/json' }, redirect: 'manual' });
                if (res.type === 'opaqueredirect') return { status: 302, data: { message: 'Redirect ke URL tujuan' } };
                return { status: res.status, data: await res.json().catch(() => ({})) };
            } catch (err) {
                return { status: 0, data: { message: 'Server tidak bisa dihubungi: ' + err.message } };
            }
        }

        const label = (r) => r.status === 0 ? 'Tidak terhubung' : `HTTP ${r.status}`;
        const message = (r) => r.data.message ?? '';
        // Saat APP_DEBUG=true respons error membawa stack trace; tampilkan intinya saja.
        const brief = (r) => r.ok || r.status === 302 ? r.data : { message: r.data.message, errors: r.data.errors };

        $('create').addEventListener('submit', async (e) => {
            e.preventDefault();
            const body = { url: $('url').value.trim() };
            if ($('alias').value.trim()) body.alias = $('alias').value.trim();
            if ($('inactive').checked) body.is_active = false;

            const r = await createLink(body);
            setStatus($('create-status'), r.ok, `${label(r)} ${r.status === 201 ? 'Created' : r.ok ? 'Diperbarui (alias milikmu)' : message(r)}`);
            $('create-body').hidden = false;
            $('create-body').textContent = JSON.stringify(brief(r), null, 2);
            $('create-link').replaceChildren();
            if (r.ok) {
                const a = Object.assign(document.createElement('a'), { href: r.data.short_url, target: '_blank', textContent: r.data.short_url });
                $('create-link').append('Short link: ', a);
                $('code').value = r.data.code;
                loadList();
            }
        });

        function linkStatus(link) {
            if (!link.is_active) return 'nonaktif';
            if (link.expires_at && new Date(link.expires_at.replace(' ', 'T')) < new Date()) return 'kedaluwarsa';
            return 'aktif';
        }

        async function loadList() {
            const r = await request('/api/links');
            setStatus($('list-status'), r.ok, r.ok ? `${r.data.data.length} link` : `${label(r)} ${message(r)}`);
            const tbody = $('list').querySelector('tbody');
            tbody.replaceChildren();
            $('list').hidden = !r.ok || r.data.data.length === 0;
            if (!r.ok) return;

            // Saran kode di "Tes redirect" hanya dari link milik sendiri yang masih ada.
            $('my-codes').replaceChildren(...r.data.data.map((l) => Object.assign(document.createElement('option'), { value: l.code })));

            for (const link of r.data.data) {
                const tr = document.createElement('tr');
                const a = Object.assign(document.createElement('a'), { href: link.short_url, target: '_blank', textContent: link.code });
                const cells = [a, link.target_url, linkStatus(link), String(link.clicks)];
                for (const c of cells) {
                    const td = document.createElement('td');
                    td.append(c);
                    tr.append(td);
                }
                Object.assign(tr.children[1], { className: 'url', title: link.target_url });

                const actions = document.createElement('td');
                const statsBtn = Object.assign(document.createElement('button'), { textContent: 'Statistik' });
                statsBtn.addEventListener('click', () => showStats(link.code));
                actions.append(statsBtn);
                const toggleBtn = Object.assign(document.createElement('button'), { textContent: link.is_active ? 'Nonaktifkan' : 'Aktifkan' });
                toggleBtn.addEventListener('click', () => setActive(link.code, !link.is_active));
                const deleteBtn = Object.assign(document.createElement('button'), { textContent: 'Hapus' });
                deleteBtn.addEventListener('click', () => removeLink(link.code));
                actions.append(toggleBtn, deleteBtn);
                tr.append(actions);
                tbody.append(tr);
            }
        }

        async function showStats(code) {
            const r = await request(`/api/links/${encodeURIComponent(code)}/stats`);
            $('stats').hidden = false;
            $('stats').textContent = r.ok
                ? `Statistik /${code} — total ${r.data.total_clicks} klik\n` +
                  (r.data.per_day.map((d) => `${d.date}: ${d.clicks} klik`).join('\n') || 'Belum ada klik.')
                : `${label(r)} ${message(r)}`;
        }

        async function setActive(code, active) {
            if (!active && !confirm(`Nonaktifkan /${code}? Redirect akan membalas 410.`)) return;
            const r = await request(`/api/links/${encodeURIComponent(code)}/${active ? 'activate' : 'deactivate'}`, { method: 'PATCH' });
            setStatus($('list-status'), r.ok, r.ok ? `/${code} ${active ? 'diaktifkan' : 'dinonaktifkan'}` : `${label(r)} ${message(r)}`);
            if (r.ok) loadList();
        }

        async function removeLink(code) {
            if (!confirm(`Hapus /${code} beserta statistik kliknya? Tidak bisa dibatalkan.`)) return;
            const r = await request(`/api/links/${encodeURIComponent(code)}`, { method: 'DELETE' });
            if (r.ok) $('stats').hidden = true;
            setStatus($('list-status'), r.ok, r.ok ? `/${code} dihapus` : `${label(r)} ${message(r)}`);
            if (r.ok) loadList();
        }

        $('load').addEventListener('click', loadList);
        loadList();

        $('open').addEventListener('submit', async (e) => {
            e.preventDefault();
            const r = await checkCode($('code').value.trim());
            setStatus($('open-status'), r.status === 302, `${label(r)} ${message(r)}`);
        });

        $('open-tab').addEventListener('click', () => {
            window.open('/' + encodeURIComponent($('code').value.trim()), '_blank');
        });

        $('health').addEventListener('click', async () => {
            const r = await request('/health');
            setStatus($('health-status'), r.ok, `${label(r)} ${JSON.stringify(r.data)}`);
        });
    </script>
</body>
</html>
