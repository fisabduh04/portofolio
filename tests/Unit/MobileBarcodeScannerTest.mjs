import test from 'node:test';
import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';
import { ScanQueue, barcodeNis, retryDelay, sendBatch, createDetector, initializeBarcodeScanner } from '../../public/js/mobile-barcode-scanner.js';

class MemoryStorage {
    data = new Map();
    get length() { return this.data.size; }
    key(index) { return [...this.data.keys()][index] ?? null; }
    getItem(key) { return this.data.get(key) ?? null; }
    setItem(key, value) { this.data.set(key, value); }
    removeItem(key) { this.data.delete(key); }
}
const scan = id => ({ local_id: id, barcode: `00123|${'a'.repeat(32)}`, actor_id: 1, device_id: 'phone-a', type: 'masuk', scanned_at: '2026-10-01T03:00:00.000Z' });
const ok = payload => ({ ok: true, json: async () => payload });

test('format parsing preserves leading zeros and rejects forged shapes', () => {
    assert.equal(barcodeNis(`00123|${'a'.repeat(32)}`), '00123');
    assert.equal(barcodeNis('00123|abcd1234'), null);
    assert.equal(barcodeNis(`<script>|${'a'.repeat(32)}`), null);
    assert.equal(barcodeNis(`00123|${'a'.repeat(32)}\n`), null);
});

test('pending scans survive reloads and simultaneous tabs without mixing operators', () => {
    const storage = new MemoryStorage();
    const first = new ScanQueue(storage, 1), second = new ScanQueue(storage, 1);
    first.enqueue(scan('first')); second.enqueue(scan('second'));
    const reloaded = new ScanQueue(storage, 1);
    assert.equal(reloaded.pending().length, 2);
    assert.equal(new ScanQueue(storage, 2).pending().length, 0);
    first.applyResponse([scan('first')], { synced_local_ids: ['first'], rejected: [] });
    assert.deepEqual(second.pending().map(row => row.local_id), ['second']);
});

test('a batch contains at most twenty scans and only acknowledged IDs are removed', async () => {
    const queue = new ScanQueue(new MemoryStorage(), 1);
    for (let index = 0; index < 25; index++) queue.enqueue(scan(`id-${index}`));
    await sendBatch({ queue, endpoint: '/batch', csrf: 'token', fetcher: async (url, request) => {
        assert.equal(url, '/batch');
        assert.equal(request.headers['X-CSRF-TOKEN'], 'token');
        assert.equal(request.credentials, 'same-origin');
        const batch = JSON.parse(request.body).scans;
        assert.equal(batch.length, 20);
        return ok({ synced_local_ids: [batch[0].local_id, 'id-24'], rejected: [] });
    } });
    assert.equal(queue.pending().length, 24);
    assert.equal(queue.pending().some(row => row.local_id === 'id-24'), true);
});

test('network and server failures retain persistent scans for later retry', async () => {
    for (const status of [401, 403, 419, 422, 429, 503]) {
        const queue = new ScanQueue(new MemoryStorage(), 1); queue.enqueue(scan('pending'));
        await assert.rejects(sendBatch({ queue, endpoint: '/batch', csrf: 'token', fetcher: async () => ({ ok: false, status, json: async () => ({ message: 'Retry' }), headers: { get: () => '15' } }) }), error => error.status === status);
        assert.equal(queue.pending().length, 1);
    }
    const queue = new ScanQueue(new MemoryStorage(), 1); queue.enqueue(scan('offline'));
    await assert.rejects(sendBatch({ queue, endpoint: '/batch', csrf: 'token', fetcher: async () => { throw new Error('offline'); } }));
    assert.equal(queue.pending().length, 1);
});

test('permanent rejections are visible after reload and are not retried indefinitely', async () => {
    const storage = new MemoryStorage(); const queue = new ScanQueue(storage, 1);
    queue.enqueue(scan('bad')); queue.enqueue(scan('good'));
    await sendBatch({ queue, endpoint: '/batch', csrf: 'token', fetcher: async () => ok({ synced_local_ids: ['good'], rejected: [{ local_id: 'bad', message: 'Tanda tangan tidak sah' }] }) });
    const reloaded = new ScanQueue(storage, 1);
    assert.equal(reloaded.pending().length, 0);
    assert.equal(reloaded.all()[0].message, 'Tanda tangan tidak sah');
});

test('corrupt responses never silently clear scans', async () => {
    const queue = new ScanQueue(new MemoryStorage(), 1); queue.enqueue(scan('pending'));
    await assert.rejects(sendBatch({ queue, endpoint: '/batch', csrf: 'token', fetcher: async () => ok({ message: 'login' }) }));
    assert.equal(queue.pending().length, 1);
});

test('quota errors prevent accepting a scan that was not durably stored', () => {
    const storage = new MemoryStorage(); const queue = new ScanQueue(storage, 1);
    storage.setItem = () => { throw new Error('QuotaExceededError'); };
    assert.throws(() => queue.enqueue(scan('lost')), /QuotaExceededError/);
    assert.equal(queue.pending().length, 0);
});

test('jitter and exponential backoff increase retries with bounded delays', () => {
    assert.equal(retryDelay(0, () => 0), 4500);
    assert.equal(retryDelay(0, () => 0.999), 6997);
    assert.equal(retryDelay(1, () => 0), 9000);
    assert.equal(retryDelay(8, () => 0), 60000);
});

test('supported native detector avoids loading fallback code', async () => {
    class Native {
        static getSupportedFormats = async () => ['qr_code'];
        detect = async () => [{ rawValue: 'card' }];
    }
    const detector = await createDetector({ BarcodeDetector: Native }, '/unused', { createElement: () => { throw new Error('Must not load fallback'); } });
    assert.deepEqual(await detector.read({}), ['card']);
});

test('unsupported native QR format uses the preloaded fallback', async () => {
    class MissingCode extends Error {}
    class Native { static getSupportedFormats = async () => ['ean_13']; }
    class Reader { decode(video) { if (video.empty) throw new MissingCode(); return { getText: () => 'fallback-card' }; } }
    const ZXing = { DecodeHintType: { POSSIBLE_FORMATS: 1 }, BarcodeFormat: { QR_CODE: 1, CODE_128: 2 }, BrowserMultiFormatReader: Reader, NotFoundException: MissingCode, ChecksumException: MissingCode, FormatException: MissingCode };
    const detector = await createDetector({ BarcodeDetector: Native, ZXing }, '/unused', {});
    assert.deepEqual(await detector.read({}), ['fallback-card']);
    assert.deepEqual(await detector.read({ empty: true }), []);
});

test('page-exit sends keepalive but does not clear unacknowledged scans', async () => {
    const queue = new ScanQueue(new MemoryStorage(), 1); queue.enqueue(scan('exit'));
    await sendBatch({ queue, endpoint: '/batch', csrf: 'token', keepalive: true, fetcher: async (url, request) => {
        assert.equal(request.keepalive, true);
        return ok({ synced_local_ids: [], rejected: [] });
    } });
    assert.equal(queue.pending().length, 1);
});

function mobilePage() {
    const element = () => ({ handlers: {}, children: [], checked: true, textContent: '',
        addEventListener(name, handler) { this.handlers[name] = handler; },
        prepend(item) { this.children.unshift(item); item.remove = () => { this.children = this.children.filter(child => child !== item); }; },
        get lastElementChild() { return this.children.at(-1); },
    });
    const fields = new Map();
    const get = name => { if (!fields.has(name)) fields.set(name, element()); return fields.get(name); };
    const storage = new MemoryStorage();
    const doc = { ...element(), hidden: false, querySelector: () => ({ content: 'csrf' }), createElement: element };
    const root = { ownerDocument: doc, dataset: { actor: '1', type: 'masuk', date: new Date().toISOString().slice(0, 10), timezone: 'UTC', rosterUrl: '/students', endpoint: '/batch' }, querySelector: selector => get(selector.slice(6, -1)) };
    const state = { codes: [`00123|${'a'.repeat(32)}`], posts: [], cameras: [], tracks: [], vibrations: 0, status: 200 };
    class Native {
        static getSupportedFormats = async () => ['qr_code'];
        detect = async () => state.codes.map(rawValue => ({ rawValue }));
    }
    const environment = { ...element(), localStorage: storage, crypto: { randomUUID }, isSecureContext: true, BarcodeDetector: Native,
        navigator: { onLine: true, vibrate: () => { state.vibrations++; }, mediaDevices: { getUserMedia: async constraints => {
            state.cameras.push(constraints);
            const track = { ...element(), stopped: false, stop() { this.stopped = true; } };
            state.tracks.push(track);
            return { getTracks: () => [track], getVideoTracks: () => [track] };
        } } },
        fetch: async (url, options) => {
            if (url === '/students') return ok({ version: 'v1', students: [{ nis: '00123', nama: '<script>Nama aman</script>', kelas: 'X A' }] });
            const scans = JSON.parse(options.body).scans;
            state.posts.push(scans);
            if (state.status !== 200) return { ok: false, status: state.status, headers: { get() { return '0'; } }, json: async () => ({ message: 'Akses berubah' }) };
            return ok({ synced_local_ids: scans.map(scan => scan.local_id), rejected: [], results: scans.map(scan => ({ local_id: scan.local_id, student: 'Nama server', status: 'Hadir', method: 'Barcode', already_recorded: false })) });
        },
    };
    Object.assign(get('video'), { readyState: 2, play: async () => {} });
    initializeBarcodeScanner(root, environment);
    return { get, state, storage, environment, doc, click: name => get(name).handlers.click() };
}
const settle = async () => { for (let index = 0; index < 20; index++) await Promise.resolve(); };

test('mobile scan shows cached identity immediately and cooldown prevents duplicate queue entries before sync', async context => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const page = mobilePage(); await settle();
    page.click('start'); await settle();
    assert.equal(page.state.cameras[0].video.facingMode.ideal, 'environment');
    assert.equal(page.state.cameras[0].video.width.ideal, 640);
    assert.equal(page.get('result-name').textContent, '<script>Nama aman</script>');
    assert.match(page.get('result-status').textContent, /Masuk antrean/);
    assert.equal(page.state.posts.length, 0);
    assert.equal(page.state.vibrations, 1);
    context.mock.timers.tick(150); await settle();
    assert.equal(new ScanQueue(page.storage, 1).pending().length, 1);
    page.click('sync'); await settle();
    assert.equal(page.state.posts.length, 1);
    assert.equal(new ScanQueue(page.storage, 1).pending().length, 0);
    assert.match(page.get('result-status').textContent, /Terkirim/);
    page.environment.handlers.pagehide(); await settle();
});

test('offline mobile scans survive navigation and synchronize when the connection returns', async context => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const page = mobilePage(); page.environment.navigator.onLine = false; await settle();
    page.click('start'); await settle();
    page.doc.hidden = true; page.doc.handlers.visibilitychange(); await settle();
    assert.equal(page.state.tracks[0].stopped, true);
    assert.equal(page.state.posts.length, 0);
    assert.equal(new ScanQueue(page.storage, 1).pending().length, 1);
    page.environment.navigator.onLine = true; page.doc.hidden = false;
    page.click('sync'); await settle();
    assert.equal(new ScanQueue(page.storage, 1).pending().length, 0);
    page.environment.handlers.pagehide(); await settle();
});

test('camera switching releases the old track and session expiry pauses scanning without losing the queue', async context => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const page = mobilePage(); await settle();
    page.click('start'); await settle();
    page.click('switch'); await settle();
    assert.equal(page.state.tracks[0].stopped, true);
    assert.equal(page.state.cameras[1].video.facingMode.ideal, 'user');
    page.state.status = 419; page.click('sync'); await settle();
    assert.equal(page.state.tracks[1].stopped, true);
    assert.equal(new ScanQueue(page.storage, 1).pending().length, 1);
    assert.match(page.get('sync-status').textContent, /Muat ulang/);
    page.click('start'); await settle();
    assert.equal(page.state.cameras.length, 2);
    page.environment.handlers.pagehide(); await settle();
});
