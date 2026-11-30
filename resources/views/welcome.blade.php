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
            <small>Nama kode pilihan sendiri, misalnya <code>tubes</code> → <code>/tubes</code>. Kosongkan untuk kode acak 6 karakter.</small>
            <label for="expires">Kedaluwarsa (opsional)</label>
            <input id="expires" type="datetime-local">
            <small>Isi waktu yang sudah lewat untuk menguji link kedaluwarsa (410).</small>
            <label><input id="inactive" type="checkbox"> Buat sebagai nonaktif (410)</label>
            <button type="submit">Buat</button>
        </form>
        <p id="create-status" aria-live="polite"></p>
        <p id="create-link"></p>
        <pre id="create-body" hidden></pre>
    </section>

    <section>
        <h2>Tes redirect</h2>
        <p>Cek status <code>/{kode}</code>: 302 ke URL tujuan, 404 kalau tidak ada, 410 kalau nonaktif/kedaluwarsa. Contoh dari seeder: <code>contoh</code>.</p>
        <form id="open">
            <label for="code">Kode</label>
            <input id="code" type="text" value="contoh" required>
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
        const JSON_HEADERS = { 'Content-Type': 'application/json', 'Accept': 'application/json' };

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
            if ($('expires').value) body.expires_at = $('expires').value.replace('T', ' ');
            if ($('inactive').checked) body.is_active = false;

            const r = await createLink(body);
            setStatus($('create-status'), r.ok, `${label(r)} ${r.ok ? 'Created' : message(r)}`);
            $('create-body').hidden = false;
            $('create-body').textContent = JSON.stringify(brief(r), null, 2);
            $('create-link').replaceChildren();
            if (r.ok) {
                const a = Object.assign(document.createElement('a'), { href: r.data.short_url, target: '_blank', textContent: r.data.short_url });
                $('create-link').append('Short link: ', a);
                $('code').value = r.data.code;
            }
        });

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
