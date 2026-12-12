// Modul mandiri: tidak mengimpor model atau skrip pengenalan wajah.
export const barcodeNis = raw => /^([A-Za-z0-9._\/-]{1,50})\|[a-f0-9]{32}$/.exec(raw)?.[1] ?? null;
export const retryDelay = (failures, random = Math.random) => Math.min(60000, 4500 * 2 ** Math.min(failures, 4)) + Math.floor(random() * 2500);

export class ScanQueue {
    constructor(storage, actor) {
        this.storage = storage;
        this.prefix = `pending_attendance_scans:${actor}:`;
    }

    all() {
        const rows = [];
        for (let index = 0; index < this.storage.length; index++) {
            const key = this.storage.key(index);
            if (!key?.startsWith(this.prefix)) continue;
            const row = JSON.parse(this.storage.getItem(key));
            if (!row?.local_id || !row.scan) throw new Error('Antrean rusak. Jangan hapus data browser; hubungi operator.');
            rows.push(row);
        }
        return rows.sort((a, b) => a.scan.scanned_at.localeCompare(b.scan.scanned_at));
    }

    pending() { return this.all().filter(row => row.state === 'pending').map(row => row.scan); }

    enqueue(scan) {
        if (this.all().length >= 1500) throw new Error('Antrean/riwayat HP penuh. Selesaikan sinkronisasi dan hubungi operator.');
        // Satu key per scan mencegah dua tab saling menimpa antrean ketika menambah data.
        this.storage.setItem(this.prefix + scan.local_id, JSON.stringify({ local_id: scan.local_id, scan, state: 'pending' }));
    }

    applyResponse(batch, response) {
        const allowed = new Set(batch.map(scan => scan.local_id));
        for (const id of response.synced_local_ids ?? []) {
            if (allowed.has(id)) this.storage.removeItem(this.prefix + id);
        }
        for (const rejection of response.rejected ?? []) {
            if (!allowed.has(rejection.local_id)) continue;
            const key = this.prefix + rejection.local_id;
            const row = JSON.parse(this.storage.getItem(key));
            if (row) this.storage.setItem(key, JSON.stringify({ ...row, state: 'rejected', message: rejection.message }));
        }
    }
}

export async function sendBatch({ queue, endpoint, csrf, fetcher = fetch, keepalive = false }) {
    const batch = queue.pending().slice(0, 20);
    if (!batch.length) return null;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 20000);
    try {
        const response = await fetcher(endpoint, {
            method: 'POST', credentials: 'same-origin', cache: 'no-store', keepalive,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ scans: batch }), signal: controller.signal,
        });
        if (!response.ok) {
            const payload = await response.json().catch(() => ({}));
            const error = new Error(payload.message || `Sinkronisasi gagal (HTTP ${response.status}).`);
            error.status = response.status;
            error.retryAfter = Number(response.headers?.get('Retry-After') || 0) * 1000;
            throw error;
        }
        const payload = await response.json();
        if (!Array.isArray(payload.synced_local_ids) || !Array.isArray(payload.rejected)) throw new Error('Respons server belum dapat dikonfirmasi. Antrean dipertahankan.');
        queue.applyResponse(batch, payload);
        return payload;
    } finally { clearTimeout(timeout); }
}

export async function createDetector(environment, fallbackUrl, documentRoot = document) {
    if (environment.BarcodeDetector) {
        try {
            const supported = await environment.BarcodeDetector.getSupportedFormats();
            if (supported.includes('qr_code')) {
                const detector = new environment.BarcodeDetector({ formats: supported.filter(format => ['qr_code', 'code_128'].includes(format)) });
                return { name: 'Detektor bawaan', read: async video => (await detector.detect(video)).map(code => code.rawValue) };
            }
        } catch { /* Browser dapat menyediakan API tanpa implementasi format QR. */ }
    }
    if (!environment.ZXing) {
        await new Promise((resolve, reject) => {
            const script = documentRoot.createElement('script');
            script.src = fallbackUrl;
            script.onload = resolve;
            script.onerror = () => { script.remove(); reject(new Error('Pemindai cadangan belum bisa dimuat. Periksa koneksi lalu coba kembali.')); };
            documentRoot.head.append(script);
        });
    }
    const hints = new Map([[environment.ZXing.DecodeHintType.POSSIBLE_FORMATS, [environment.ZXing.BarcodeFormat.QR_CODE, environment.ZXing.BarcodeFormat.CODE_128]]]);
    const reader = new environment.ZXing.BrowserMultiFormatReader(hints);
    return {
        name: 'Pemindai cadangan',
        read: async video => {
            try { return [reader.decode(video).getText()]; }
            catch (error) {
                if (error instanceof environment.ZXing.NotFoundException || error instanceof environment.ZXing.ChecksumException || error instanceof environment.ZXing.FormatException) return [];
                throw error;
            }
        },
    };
}

export function initializeBarcodeScanner(root, environment = window) {
    const get = name => root.querySelector(`[data-${name}]`);
    const doc = root.ownerDocument;
    const text = (name, value) => { get(name).textContent = value; };
    let queue, storage, device;
    try {
        storage = environment.localStorage;
        queue = new ScanQueue(storage, root.dataset.actor);
        queue.all();
        device = storage.getItem('barcode_scanner_device_id') || environment.crypto.randomUUID();
        storage.setItem('barcode_scanner_device_id', device);
    } catch (error) {
        text('sync-status', `Penyimpanan HP tidak tersedia: ${error.message}. Pemindaian dihentikan agar data tidak hilang.`);
        get('start').disabled = true;
        return;
    }
    const cacheKey = `barcode_roster:${root.dataset.actor}`;
    let students = new Map(), cache, detector, stream, audio;
    let cameraGeneration = 0, detectorTimer, workerTimer, cacheTimer;
    let facing = 'environment', starting = false, syncing = false, paused = false, failures = 0, sent = 0;
    let latestId, cameraErrors = 0, retryNotBefore = 0, lastInvalidAt = 0;
    const cooldown = new Map();
    const count = () => {
        const rows = queue.all();
        text('sync-count', `Terkirim: ${sent} | Antrean: ${rows.filter(row => row.state === 'pending').length} | Ditolak: ${rows.filter(row => row.state === 'rejected').length}`);
    };
    const history = message => {
        const row = doc.createElement('li');
        row.className = 'rounded-lg border border-gray-200 p-3 dark:border-gray-700';
        row.textContent = message;
        get('history').prepend(row);
        while (get('history').children.length > 12) get('history').lastElementChild.remove();
    };
    try {
        cache = JSON.parse(storage.getItem(cacheKey) || 'null');
        if (Array.isArray(cache?.students)) students = new Map(cache.students.map(student => [student.nis, student]));
        for (const scan of queue.pending()) {
            if (scan.type === root.dataset.type) cooldown.set(barcodeNis(scan.barcode), Date.parse(scan.scanned_at));
        }
        for (const row of queue.all().filter(row => row.state === 'rejected').slice(-5)) history(`Ditolak · ${barcodeNis(row.scan.barcode) ?? 'Kartu'} · ${row.message}`);
        count();
    } catch (error) { text('cache-status', error.message); }

    async function refreshRoster() {
        try {
            const headers = { Accept: 'application/json' };
            if (cache?.version) headers['If-None-Match'] = cache.version;
            const response = await environment.fetch(root.dataset.rosterUrl, { credentials: 'same-origin', cache: 'no-cache', headers });
            if ([401, 403, 419].includes(response.status)) { paused = true; stop(); throw new Error('Akses berubah. Muat ulang dan periksa akun piket.'); }
            if (response.status !== 304) {
                if (!response.ok) throw new Error('Daftar siswa belum dapat diperbarui.');
                const next = await response.json();
                if (!Array.isArray(next.students)) throw new Error('Daftar siswa tidak valid.');
                students = new Map(next.students.map(student => [student.nis, student]));
                cache = { ...next, cached_at: new Date().toISOString() };
                try { storage.setItem(cacheKey, JSON.stringify(cache)); }
                catch { text('cache-status', 'Daftar tersedia di memori; ruang cache HP penuh.'); return; }
            }
            text('cache-status', `${students.size} siswa · daftar diperbarui · server tetap memverifikasi kartu.`);
        } catch (error) {
            text('cache-status', `${error.message} ${students.size ? 'Menggunakan cache sebelumnya.' : 'Kartu tetap dapat diantrekan; nama menunggu server.'}`);
        }
    }

    function feedback() {
        if (!get('sound').checked) return;
        try {
            const oscillator = audio?.createOscillator();
            if (oscillator) {
                const gain = audio.createGain();
                gain.gain.value = 0.08;
                oscillator.frequency.value = 1100;
                oscillator.connect(gain); gain.connect(audio.destination);
                oscillator.start(); oscillator.stop(audio.currentTime + 0.09);
            }
            environment.navigator.vibrate?.(100);
        } catch { /* Suara/getar bersifat tambahan; antrean tetap berjalan. */ }
    }

    function scanned(raw) {
        const nis = barcodeNis(raw);
        if (!nis) {
            if (Date.now() - lastInvalidAt > 2000) {
                latestId = undefined;
                text('result-name', 'Kartu tidak valid'); text('result-class', '');
                text('result-status', 'Kode bukan format kartu siswa yang diterbitkan aplikasi.'); lastInvalidAt = Date.now();
            }
            return;
        }
        const now = Date.now();
        const day = new Intl.DateTimeFormat('sv-SE', { timeZone: root.dataset.timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(now));
        if (day !== root.dataset.date) { stop(); text('camera-status', 'Tanggal telah berubah. Selesaikan antrean lalu muat ulang halaman.'); return; }
        if (now - (cooldown.get(nis) || 0) < 60000) return;
        const scan = { local_id: environment.crypto.randomUUID(), barcode: raw, device_id: device, actor_id: Number(root.dataset.actor), type: root.dataset.type, scanned_at: new Date(now).toISOString() };
        try { queue.enqueue(scan); }
        catch (error) { stop(); text('result-status', error.message); return; }
        cooldown.set(nis, now); latestId = scan.local_id;
        const student = students.get(nis);
        text('result-name', student?.nama || `NIPD ${nis}`);
        text('result-class', student?.kelas || 'Identitas menunggu verifikasi server');
        text('result-status', 'Masuk antrean · belum dikonfirmasi server');
        feedback(); count();
        history(`${student?.nama || nis} · ${root.dataset.type} · Masuk antrean`);
    }

    function stop() {
        cameraGeneration++; starting = false;
        clearTimeout(detectorTimer);
        stream?.getTracks().forEach(track => track.stop());
        stream = undefined; get('video').srcObject = null;
        get('start').disabled = false; get('stop').disabled = true;
    }

    async function start() {
        if (starting || stream || paused) return;
        if (!environment.isSecureContext || !environment.navigator.mediaDevices?.getUserMedia) {
            text('camera-status', 'Kamera memerlukan HTTPS atau localhost serta izin kamera.'); return;
        }
        starting = true; get('start').disabled = true;
        const generation = ++cameraGeneration;
        try {
            const AudioContext = environment.AudioContext || environment.webkitAudioContext;
            if (AudioContext) { audio ||= new AudioContext(); void audio.resume().catch(() => {}); }
            text('camera-status', 'Menyiapkan kamera dan pemindai…');
            detector ||= await createDetector(environment, root.dataset.fallbackUrl, doc);
            if (generation !== cameraGeneration) return;
            const nextStream = await environment.navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: facing }, width: { ideal: 640 }, height: { ideal: 480 }, frameRate: { ideal: 15, max: 20 } } });
            if (generation !== cameraGeneration || doc.hidden) { nextStream.getTracks().forEach(track => track.stop()); return; }
            stream = nextStream; get('video').srcObject = stream;
            for (const track of stream.getVideoTracks()) track.addEventListener('ended', () => {
                if (generation === cameraGeneration) { stop(); text('camera-status', 'Kamera terputus. Aktifkan kembali untuk melanjutkan.'); }
            }, { once: true });
            await get('video').play();
            if (generation !== cameraGeneration) return;
            get('stop').disabled = false;
            text('camera-status', `${facing === 'environment' ? 'Kamera belakang' : 'Kamera depan'} · ${detector.name} · ${root.dataset.type}`);
            const read = async () => {
                if (generation !== cameraGeneration || !stream) return;
                try {
                    if (get('video').readyState >= 2) {
                        const codes = await detector.read(get('video'));
                        if (generation !== cameraGeneration) return;
                        if (codes.length === 1) scanned(codes[0]);
                        else if (codes.length > 1) text('camera-status', 'Tampilkan satu kartu saja.');
                        cameraErrors = 0;
                    }
                } catch (error) {
                    if (++cameraErrors >= 3) { stop(); text('camera-status', `Pemindai berhenti: ${error.message}`); return; }
                }
                if (generation === cameraGeneration) detectorTimer = setTimeout(read, 150);
            };
            void read();
        } catch (error) {
            if (generation === cameraGeneration) { stop(); text('camera-status', `Kamera belum tersedia: ${error.message}`); }
        } finally {
            if (generation === cameraGeneration) { starting = false; get('start').disabled = !!stream; }
        }
    }

    async function flush(keepalive = false) {
        if (syncing || paused || Date.now() < retryNotBefore || environment.navigator.onLine === false) return;
        syncing = true;
        try {
            const send = async () => {
                const result = await sendBatch({ queue, endpoint: root.dataset.endpoint, csrf: doc.querySelector('meta[name="csrf-token"]').content, fetcher: environment.fetch.bind(environment), keepalive });
                if (!result) return;
                sent += result.synced_local_ids.length;
                for (const item of result.results ?? []) {
                    const message = `${item.student} · ${item.already_recorded ? 'Sudah tercatat' : 'Terkirim'} · ${item.status} · ${item.method}`;
                    history(message);
                    if (item.local_id === latestId) { text('result-name', item.student); if (item.kelas) text('result-class', item.kelas); text('result-status', message); }
                }
                const rejectedRows = result.rejected.length ? new Map(queue.all().map(row => [row.local_id, row])) : new Map();
                for (const item of result.rejected) {
                    const nis = barcodeNis(rejectedRows.get(item.local_id)?.scan.barcode || '');
                    history(`${students.get(nis)?.nama || nis || 'Kartu'} · Ditolak · ${item.message}`);
                    if (item.local_id === latestId) text('result-status', `Ditolak · ${item.message}`);
                }
                failures = 0;
                text('sync-status', result.rejected.length ? 'Ada kartu ditolak. Lihat alasan pada riwayat.' : 'Terhubung · hasil sudah dikonfirmasi server.');
            };
            if (environment.navigator.locks) await environment.navigator.locks.request(`barcode-sync:${root.dataset.actor}`, { ifAvailable: true }, lock => lock ? send() : undefined);
            else await send();
        } catch (error) {
            failures++;
            retryNotBefore = Date.now() + Math.max(retryDelay(failures), error.retryAfter || 0);
            if ([401, 403, 419, 422].includes(error.status)) {
                paused = true; stop(); text('sync-status', `${error.message} Muat ulang halaman/periksa akun. Antrean tetap disimpan.`);
            } else text('sync-status', `Koneksi terganggu. Antrean aman; mencoba kembali otomatis. ${error.message}`);
        } finally { syncing = false; count(); }
    }

    function schedule() {
        clearTimeout(workerTimer);
        workerTimer = setTimeout(async () => { await flush(); schedule(); }, Math.max(retryDelay(failures), retryNotBefore - Date.now()));
    }
    get('start').addEventListener('click', () => void start());
    get('stop').addEventListener('click', () => { stop(); text('camera-status', 'Kamera dimatikan. Sinkronisasi antrean tetap berjalan.'); });
    get('switch').addEventListener('click', () => { const running = !!stream || starting; stop(); facing = facing === 'environment' ? 'user' : 'environment'; text('camera-status', facing === 'environment' ? 'Kamera belakang' : 'Kamera depan'); if (running) void start(); });
    get('sync').addEventListener('click', () => { if (paused) { text('sync-status', 'Muat ulang halaman untuk memperbarui sesi dan hak akses.'); return; } clearTimeout(workerTimer); void flush().then(schedule); });
    environment.addEventListener('online', () => { failures = 0; schedule(); void refreshRoster(); });
    environment.addEventListener('offline', () => text('sync-status', 'Offline · scan masuk antrean HP sampai koneksi pulih.'));
    environment.addEventListener('storage', () => { try { count(); } catch (error) { paused = true; stop(); text('sync-status', error.message); } });
    doc.addEventListener('visibilitychange', () => { if (doc.hidden) { stop(); void flush(true); } else { schedule(); void refreshRoster(); } });
    environment.addEventListener('pagehide', () => { stop(); clearTimeout(workerTimer); clearInterval(cacheTimer); void flush(true); });
    environment.addEventListener('pageshow', event => { if (event.persisted) { schedule(); void refreshRoster(); cacheTimer = setInterval(() => { if (!doc.hidden && environment.navigator.onLine) void refreshRoster(); }, 60000); } });
    void refreshRoster(); schedule();
    cacheTimer = setInterval(() => { if (!doc.hidden && environment.navigator.onLine) void refreshRoster(); }, 60000);
}

if (typeof document !== 'undefined') {
    const root = document.querySelector('[data-barcode-scanner]');
    if (root) initializeBarcodeScanner(root);
}
