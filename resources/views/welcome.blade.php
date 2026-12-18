<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Pendekin') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        /* Palet Bauhaus: krem + tiga warna primer + gelap, semuanya flat. */
        :root {
            color-scheme: light;
            --cream: #F6F1EA; --paper: #FFFDF9; --ink: #221A16; --navy: #263257;
            --red: #FF6845; --blue: #2470F5; --yellow: #FDD236;
            --ok: #1a7f37; --err: #b42318; --muted: #5c524c;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--cream); color: var(--ink); font-family: 'Outfit', system-ui, sans-serif; line-height: 1.5; }
        main { max-width: 960px; margin: 0 auto; padding: 40px 16px 64px; }
        a { color: var(--blue); }
        code { font-family: ui-monospace, monospace; font-size: .9em; background: #2470f514; padding: 1px 5px; border-radius: 6px; }

        /* Hero */
        .hero { display: grid; grid-template-columns: 1.1fr 1fr; gap: 40px; align-items: center; margin-bottom: 48px; }
        .hero h1 { margin: 0 0 16px; font-size: clamp(44px, 8vw, 84px); line-height: .95; font-weight: 800; letter-spacing: -.02em; text-transform: uppercase; }
        .hero h1 > span { display: block; }
        .hero h1 .light { font-weight: 400; }
        .hero h1 .dot { color: var(--red); }
        .hero p { margin: 0 0 24px; max-width: 42ch; color: var(--muted); font-size: 17px; }
        /* Huruf P: batang = 3 sel di kolom 1, lengkungan = setengah lingkaran 2x2 dengan lubang krem. */
        .shapes { display: grid; grid-template-columns: repeat(3, 1fr); grid-auto-flow: column; grid-template-rows: repeat(3, auto); width: 100%; max-width: 360px; justify-self: end; }
        .bowl { grid-column: 2 / 4; grid-row: 1 / 3; aspect-ratio: auto !important; border-radius: 0 50% 50% 0 / 0 50% 50% 0; position: relative; }
        .bowl::after { content: ""; position: absolute; top: 50%; left: 30%; width: 34%; aspect-ratio: 1; border-radius: 50%; background: var(--cream); transform: translateY(-50%); }
        .shapes i { aspect-ratio: 1; display: block; }
        .q-tl { border-radius: 100% 0 0 0; } .q-tr { border-radius: 0 100% 0 0; }
        .q-bl { border-radius: 0 0 0 100%; } .q-br { border-radius: 0 0 100% 0; }
        .round { border-radius: 50%; } .d-right { border-radius: 0 50% 50% 0; }
        .red { background: var(--red); } .blue { background: var(--blue); } .yellow { background: var(--yellow); } .black { background: var(--ink); }

        /* Kartu */
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        section { background: var(--paper); border-radius: 24px; padding: 24px; min-width: 0; }
        section.wide { grid-column: 1 / -1; }
        section.dark { background: var(--navy); color: var(--paper); }
        section.dark code { background: #ffffff1f; }
        h2 { display: flex; align-items: center; gap: 10px; margin: 0 0 16px; font-size: 22px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        h2::before { content: ""; width: 18px; height: 18px; flex: none; background: var(--mark, var(--red)); border-radius: var(--mark-r, 50%); }
        .m-blue { --mark: var(--blue); --mark-r: 0; } .m-yellow { --mark: var(--yellow); --mark-r: 100% 0 0 0; } .m-red { --mark: var(--red); }

        label { display: block; margin-top: 12px; font-weight: 500; }
        input:not([type=checkbox]) { width: 100%; margin-top: 4px; padding: 10px 14px; font: inherit; color: var(--ink); background: #fff; border: 2px solid var(--ink); border-radius: 12px; }
        input:focus-visible, button:focus-visible, a:focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }
        label:has(input[type=checkbox]) { display: flex; align-items: center; gap: 8px; }
        input[type=checkbox] { width: 18px; height: 18px; accent-color: var(--ink); }
        small { display: block; margin-top: 6px; color: var(--muted); }

        button { margin-top: 16px; padding: 10px 22px; font: inherit; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: var(--paper); background: var(--ink); border: 2px solid var(--ink); border-radius: 999px; cursor: pointer; }
        button:hover { background: var(--navy); border-color: var(--navy); }
        button.ghost { color: var(--ink); background: transparent; }
        button.ghost:hover { background: var(--ink); color: var(--paper); }
        section.dark button { color: var(--ink); background: var(--yellow); border-color: var(--yellow); }
        section.dark button:hover { background: var(--paper); border-color: var(--paper); }

        pre { background: var(--cream); padding: 12px; border-radius: 12px; overflow-x: auto; white-space: pre-wrap; word-break: break-all; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { font-size: 13px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 2px solid var(--cream); vertical-align: middle; white-space: nowrap; }
        /* Kolom tujuan mengisi sisa lebar; URL panjang dipotong "…", URL lengkap muncul saat kursor diarahkan. */
        td.url { width: 100%; max-width: 0; overflow: hidden; text-overflow: ellipsis; }
        td button { margin: 0 4px 0 0; padding: 4px 12px; font-size: 13px; color: var(--ink); background: transparent; }
        td button:hover { color: var(--paper); }
        .ok { color: var(--ok); font-weight: 500; } .err { color: var(--err); font-weight: 500; }
        section.dark .ok { color: #7ee2a0; } section.dark .err { color: #ffb4a3; }

        @media (max-width: 720px) {
            .hero, .grid { grid-template-columns: 1fr; }
            .shapes { justify-self: start; max-width: 260px; order: -1; }
        }
    </style>
</head>
<body>
<main>
    <header class="hero">
        <div>
            <h1><span>Pendekin</span><span>Link</span><span class="light">Kamu<span class="dot">.</span></span></h1>
            <p>Ubah URL panjang jadi short link, pantau kliknya per hari, dan nonaktifkan kapan saja.</p>
            <button type="button" onclick="document.getElementById('url').focus()">Mulai &rarr;</button>
        </div>
        <div class="shapes" aria-hidden="true">
            <i class="red q-tl"></i><i class="black"></i><i class="yellow q-bl"></i>
            <i class="blue bowl"></i>
        </div>
    </header>

    <div class="grid">
    <section class="wide">
        <h2 class="m-red">Buat short link</h2>
        <form id="create">
            <label for="url">URL tujuan</label>
            <input id="url" name="url" type="text" placeholder="https://www.google.com" required>
            <label for="alias">Alias (opsional)</label>
            <input id="alias" name="alias" type="text" placeholder="huruf, angka, atau -">
            <small>Nama kode pilihan sendiri, misalnya <code>tubes</code> → <code>/tubes</code>. Kosongkan untuk kode acak 6 karakter. Alias milikmu yang sudah ada akan diperbarui.</small>
            <label><input id="inactive" type="checkbox"> Buat sebagai nonaktif (410)</label>
            <button type="submit">Buat &rarr;</button>
        </form>
        <p id="create-status" aria-live="polite"></p>
        <p id="create-link"></p>
        <pre id="create-body" hidden></pre>
    </section>

    <section class="wide">
        <h2 class="m-blue">Link saya</h2>
        <button id="load" class="ghost">Muat daftar</button>
        <p id="list-status" aria-live="polite"></p>
        <div class="table-wrap">
        <table id="list" hidden>
            <thead><tr><th>Kode</th><th>Tujuan</th><th>Status</th><th>Klik</th><th>Aksi</th></tr></thead>
            <tbody></tbody>
        </table>
        </div>
        <pre id="stats" hidden></pre>
    </section>

    <section>
        <h2 class="m-yellow">Tes redirect</h2>
        <p>Cek status <code>/{kode}</code>: 302 ke URL tujuan, 404 kalau tidak ada atau sudah dihapus, 410 kalau nonaktif/kedaluwarsa.</p>
        <form id="open">
            <label for="code">Kode</label>
            <input id="code" type="text" list="my-codes" placeholder="pilih dari link saya atau ketik kode" autocomplete="off" required>
            <datalist id="my-codes"></datalist>
            <button type="submit">Cek status</button>
            <button type="button" id="open-tab" class="ghost">Buka di tab baru</button>
        </form>
        <p id="open-status" aria-live="polite"></p>
    </section>

    <section class="dark">
        <h2 class="m-yellow">Health</h2>
        <p>Cek apakah aplikasi dan database siap.</p>
        <button id="health">Cek /health</button>
        <p id="health-status" aria-live="polite"></p>
    </section>
    </div>
</main>
<footer style="text-align:center;padding:24px 0;font-size:14px;opacity:.7">Pendekin v1.1 · Kelompok 1 K01 · di-deploy otomatis lewat GitHub Actions</footer>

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
            if (r.ok) loadList(); // samakan kolom Klik dengan total statistik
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
        // Short link biasanya dibuka di tab lain; saat kembali ke tab ini, jumlah klik dimuat ulang.
        document.addEventListener('visibilitychange', () => { if (!document.hidden) loadList(); });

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
