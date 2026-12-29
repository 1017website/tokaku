@extends('superadmin.layout')
@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Koneksi perangkat dan pengujian pengiriman')

@push('styles')
<style>
    /* Keep the pairing screen independent of third-party JavaScript, including the Tailwind CDN. */
    * { box-sizing:border-box }
    body,p,h2,h3 { margin:0 }
    body { font-size:14px; line-height:1.5; color:#142e29 }
    button,select,input { font:inherit }
    button { cursor:pointer }
    button:disabled { cursor:wait; opacity:.58 }
    button[hidden], [hidden] { display:none !important }
    .flex { display:flex }
    .h-screen { height:100vh; height:100dvh; overflow:hidden }
    .sa-sidebar { width:240px; background:white; flex:none; flex-direction:column; border-right:1px solid #f1f5f9 }
    main { flex:1; min-width:0; overflow-y:auto }
    @media(min-width:1024px){.lg\:hidden { display:none }}
    @media(max-width:639px){.hidden { display:none }}
    .notify { max-width:1050px; margin:6px auto; --muted:#596b77; --line:#e1e9eb }
    .notify h2 { font-size:18px; letter-spacing:-.4px }
    .notify h3 { font-size:16px; letter-spacing:-.35px }
    .notify p { color:var(--muted); font-size:13px; margin-top:4px }
    .notify .panel { padding:24px; border:1px solid var(--line); background:white; border-radius:16px; box-shadow:0 2px 5px #0d372405 }
    .notify .device { background:linear-gradient(110deg,#e7f7f0,#f9fdfb); border-color:#cde8df }
    .notify .row { display:flex; flex-wrap:wrap; gap:12px; align-items:center }
    .notify .spread { justify-content:space-between }
    .notify .badge { color:#425567; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:7px; border-radius:20px; padding:5px 11px; background:#eef2f6 }
    .notify .badge:before { content:''; height:7px; width:7px; border-radius:50%; background:currentColor }
    .notify [data-tone="ok"] { color:#066045; background:#cff1e2 }
    .notify [data-tone="error"] { color:#a23129; background:#fff1ee }
    .notify [data-tone="pending"] { color:#875213; background:#fff3d8 }
    .notify .icon { display:grid; place-items:center; border-radius:12px; width:40px; height:40px; color:#0f6e56; background:#e8f5f0 }
    .notify .caption { margin:30px 0 16px }
    .notify .forms { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; gap:18px }
    .notify label { display:block; margin:18px 0 6px; font-size:13px; font-weight:600 }
    .notify .form-input { height:44px; color:#20342e; background:white }
    .notify .btn-primary { margin-top:20px; justify-content:center; width:100%; min-height:44px }
    .notify .feedback:not(:empty) { margin-top:14px; border-radius:9px; padding:12px; font-size:13px; overflow-wrap:anywhere }
    .notify .pair { margin-top:20px; padding-top:20px; border-top:1px solid #cde8df; display:flex; align-items:center; gap:28px }
    .notify canvas { display:block; width:100%; max-width:300px; height:auto; image-rendering:pixelated; border-radius:10px }
    .notify ol { padding-left:20px; line-height:1.9 }
    .notify .fine { font-size:12px; margin-top:14px }
    @media(max-width:950px){
        .notify .forms { grid-template-columns:1fr }
        .notify .pair { flex-direction:column; gap:16px }
        .notify .panel { padding:18px }
    }
</style>
@endpush

@section('content')
<div class="notify">
    <section class="panel device" aria-labelledby="device-title">
        <div class="row spread">
            <div class="row">
                <h2 id="device-title">Perangkat WhatsApp</h2>
                <span class="badge" role="status" id="wa-status">Memeriksa</span>
            </div>
            <div class="row">
                <button type="button" class="btn-secondary" id="refresh">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2 6M20 4v7h-7"/></svg>
                    Periksa lagi
                </button>
                <button type="button" class="btn-secondary" id="pair" hidden>Tampilkan QR</button>
            </div>
        </div>
        <p id="wa-info" aria-live="polite">Menghubungi gateway…</p>
        <div id="pair-panel" class="pair" hidden>
            <canvas id="wa-code" role="img" aria-label="Kode QR untuk menautkan perangkat WhatsApp" hidden></canvas>
            <div>
                <h3>Tautkan ponsel Anda</h3>
                <ol>
                    <li>Buka WhatsApp di ponsel pengirim.</li>
                    <li>Pilih <strong>Perangkat tertaut → Tautkan perangkat</strong>.</li>
                    <li>Pindai kode di layar ini.</li>
                </ol>
                <p>Jangan bagikan kode ini. QR diperbarui otomatis dan ditutup setelah terhubung.</p>
            </div>
        </div>
    </section>

    <div class="caption">
        <h2>Kirim pesan uji</h2>
        <p>Pesan langsung dikirim ke tujuan yang Anda isi. Perubahan di sini tidak disimpan sebagai kontak admin.</p>
    </div>

    <div class="forms">
        <form class="panel" method="post" action="{{ route('superadmin.notifications.email') }}">
            @csrf
            <div class="row spread">
                <div class="row">
                    <span class="icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg></span>
                    <h3>Email</h3>
                </div>
                <span class="badge" data-tone="{{ $smtp ? 'ok' : 'pending' }}">{{ $smtp ? 'SMTP dipilih' : 'SMTP belum diatur' }}</span>
            </div>
            <label for="email">Email tujuan</label>
            <input id="email" type="email" name="email" class="form-input" maxlength="254" required placeholder="nama@contoh.id" value="{{ config('notifications.admin_email') }}">
            <label for="template">Tampilan email</label>
            <select id="template" name="template" class="form-input">
                <option value="admin">Admin · Pendaftaran baru</option>
                <option value="customer">Pelanggan · Pendaftaran diterima</option>
            </select>
            <button class="btn-primary" type="submit" @disabled(!$smtp)>Kirim email uji</button>
            <div class="feedback" role="status"></div>
        </form>
        <form class="panel" method="post" action="{{ route('superadmin.notifications.whatsapp') }}">
            @csrf
            <div class="row">
                <span class="icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M4 17a10 10 0 1 1 4 4l-6 1z"/><path d="M8 10h8m-8 4h5"/></svg></span>
                <h3>WhatsApp</h3>
            </div>
            <label for="phone">Nomor tujuan</label>
            <input id="phone" name="phone" class="form-input" type="tel" required maxlength="25" placeholder="0812 3456 7890" value="{{ config('notifications.admin_phone') }}">
            <label for="sample">Isi pesan</label>
            <input class="form-input" readonly id="sample" value="Ini pesan uji WhatsApp dari Super Admin Tokaku.">
            <button class="btn-primary" type="submit" id="send-wa" disabled>Kirim WhatsApp uji</button>
            <div class="feedback" role="status"></div>
        </form>
    </div>
    <p class="fine">Tes ini tidak membuat pendaftaran atau memproses antrean. Pengiriman otomatis tetap mengikuti jadwal cron.</p>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const byId = id => document.getElementById(id);
    const pair = byId('pair'), refresh = byId('refresh'), canvas = byId('wa-code');
    const states = {
        starting: ['Memulai', 'Gateway sedang dimulai.'],
        connecting: ['Menyambungkan', 'Menunggu koneksi WhatsApp.'],
        connected: ['Terhubung', 'Sesi aktif. Anda bisa mengirim pesan uji tanpa memindai QR lagi.'],
        pairing: ['Perlu dipindai', 'Tampilkan QR untuk menautkan ponsel pengirim.'],
        logged_out: ['Sesi berakhir', 'Tautkan ulang WhatsApp untuk mendapatkan QR baru.'],
        disconnected: ['Terputus', 'Gateway akan mencoba menyambung kembali.'],
        stopping: ['Berhenti', 'Menunggu gateway aktif kembali.'],
        connection_failed: ['Koneksi gagal', 'Periksa aplikasi Node.js di hosting.']
    };
    let state, timer, expiry, showing = false, busy = false, sending = false;

    async function request(url, body) {
        const options = {cache:'no-store', headers:{Accept:'application/json'}};
        if (body) {
            options.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
            Object.assign(options, {method:'POST', body});
        }
        const response = await fetch(url, options);
        if ([401, 403, 419].includes(response.status) || response.redirected) throw Error('Periksa akses atau masuk kembali.');
        if (response.status === 429) throw Error('Terlalu banyak percobaan. Tunggu satu menit.');
        const data = await response.json().catch(() => null);
        if (!data) throw Error('Respons server tidak valid.');
        if (!response.ok) throw Error(response.status === 422 && data.errors ? 'Periksa kembali alamat email atau nomor tujuan.' : data.message || 'Permintaan gagal.');
        return data;
    }

    function clearQr() {
        canvas.hidden = true;
        canvas.width = 0;
    }
    function hidePairing() {
        showing = false;
        clearTimeout(expiry);
        clearQr();
        byId('pair-panel').hidden = true;
        pair.textContent = state === 'logged_out' ? 'Tautkan ulang' : 'Tampilkan QR';
    }
    function draw(rows) {
        const size = 6, ctx = canvas.getContext('2d');
        canvas.width = canvas.height = (rows.length + 8) * size;
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = 'black';
        rows.forEach((row, y) => [...row].forEach((bit, x) => {
            if (bit === '1') ctx.fillRect((x + 4) * size, (y + 4) * size, size, size);
        }));
        canvas.hidden = false;
    }

    async function update(relink = false) {
        if (busy || document.hidden) return;
        clearTimeout(timer);
        busy = refresh.disabled = true;
        pair.disabled = !showing;
        const badge = byId('wa-status'), info = byId('wa-info');
        try {
            const data = relink
                ? await request(@json(route('superadmin.notifications.relink')), new FormData())
                : await request(@json(route('superadmin.notifications.status')) + (showing ? '?qr=1' : ''));
            state = data.status;
            const [label, hint] = states[state];
            badge.textContent = label;
            badge.dataset.tone = state === 'connected' ? 'ok' : 'pending';
            if (['connected','logged_out','connection_failed'].includes(state)) hidePairing();
            if (showing && data.rows) draw(data.rows);
            else clearQr();
            info.textContent = showing && data.rows ? 'Kode siap dipindai.' : hint;
            pair.textContent = showing ? 'Tutup QR' : state === 'logged_out' ? 'Tautkan ulang' : 'Tampilkan QR';
            pair.hidden = !showing && !['pairing','logged_out'].includes(state);
        } catch (error) {
            state = 'error';
            hidePairing();
            pair.hidden = true;
            badge.textContent = 'Tidak tersedia';
            badge.dataset.tone = 'error';
            info.textContent = error instanceof TypeError ? 'Koneksi ke server terputus.' : error.message;
        } finally {
            busy = refresh.disabled = pair.disabled = false;
            byId('send-wa').disabled = sending || state !== 'connected';
            if (!document.hidden && !['error','logged_out','connection_failed'].includes(state)) {
                timer = setTimeout(() => update(), showing || ['starting','connecting','disconnected'].includes(state) ? 3000 : 30000);
            }
        }
    }

    refresh.onclick = () => update();
    pair.onclick = () => {
        if (showing) {
            hidePairing();
        } else {
            showing = true;
            byId('pair-panel').hidden = false;
            pair.textContent = 'Tutup QR';
            expiry = setTimeout(() => { hidePairing(); update(); }, 120000);
        }
        update(showing && state === 'logged_out');
    };
    function pause() { clearTimeout(timer); hidePairing(); }
    window.addEventListener('pagehide', pause);
    window.addEventListener('pageshow', () => update());
    document.addEventListener('visibilitychange', () => document.hidden ? pause() : update());

    document.querySelectorAll('.notify form').forEach(form => {
        form.onsubmit = async event => {
            event.preventDefault();
            const button = form.querySelector('button'), feedback = form.querySelector('.feedback');
            if (button.disabled) return;
            const wa = button.id === 'send-wa';
            if (wa) sending = true;
            const original = button.textContent;
            const payload = new FormData(form);
            button.disabled = true;
            button.textContent = 'Mengirim…';
            feedback.textContent = '';
            try {
                const result = await request(form.action, payload);
                feedback.dataset.tone = 'ok';
                feedback.textContent = result.message;
            } catch (error) {
                feedback.dataset.tone = 'error';
                feedback.textContent = error instanceof TypeError ? 'Koneksi terputus. Periksa tujuan sebelum mengirim ulang.' : error.message;
            } finally {
                button.textContent = original;
                if (wa) { sending = false; update(); }
                button.disabled = wa && state !== 'connected';
            }
        };
    });
})();
</script>
@endpush
