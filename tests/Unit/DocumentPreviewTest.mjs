import test from 'node:test';
import assert from 'node:assert/strict';
import { DocumentPreview, localPreviewUrl } from '../../resources/js/document-preview.js';

function fixture(t, fetchFile, useBrowserFetch = false) {
    const previous = { window: globalThis.window, document: globalThis.document };
    t.after(() => {
        for (const key of Object.keys(previous)) {
            if (previous[key] === undefined) delete globalThis[key];
            else globalThis[key] = previous[key];
        }
    });
    const node = () => ({
        hidden: true, textContent: '', style: {}, listeners: {}, naturalWidth: 1000, naturalHeight: 2000, clientWidth: 1000, clientHeight: 800,
        addEventListener(name, listener) { this.listeners[name] = listener; },
        removeAttribute(name) { delete this[name]; },
        focus() { this.focused = true; },
    });
    const parts = new Map();
    const info = { ...node(), dataset: { previewInfo: 'owner' } };
    const element = {
        querySelector(selector) { if (!parts.has(selector)) parts.set(selector, node()); return parts.get(selector); },
        querySelectorAll: () => [info], addEventListener() {},
    };
    const revoked = [];
    let allocated = 0;
    const urls = { createObjectURL() { return `blob:private-preview-${++allocated}`; }, revokeObjectURL(url) { revoked.push(url); } };
    const Modal = class {
        constructor(element, options) { this.options = options; }
        show() { this.visible = true; this.options.onShow(); }
        hide() { this.visible = false; this.options.onHide(); }
    };
    globalThis.window = { location: new URL('http://localhost:8000/dokumen'), fetch: fetchFile };
    globalThis.document = {};
    const controller = new DocumentPreview(element, { Modal, urls, ...(useBrowserFetch ? {} : { fetchFile }) });
    const trigger = { ...node(), dataset: {
        documentPreviewUrl: '/dokumen/uuid/preview', previewDownload: '/dokumen/uuid/download',
        previewTitle: 'Akta <script>bad</script>', previewOwner: 'Nama pemilik',
    } };
    return { controller, trigger, info, revoked, get: controller.get, allocated: () => allocated };
}

function response(type = 'application/pdf', status = 200) {
    return { ok: status === 200, status, headers: { get: () => type }, blob: async () => new Blob(['test'], { type }) };
}

test('calls the default browser fetch with window as its receiver', async (t) => {
    let called = false;
    const { controller, trigger, get } = fixture(t, async function () {
        assert.equal(this, globalThis.window);
        called = true;
        return response();
    }, true);

    await controller.open(trigger);

    assert.equal(called, true);
    assert.equal(get('pdf').hidden, false);
    assert.equal(get('error').hidden, true);
    controller.close();
});

test('rejects foreign preview URLs instead of sending an authenticated request elsewhere', () => {
    const location = new URL('http://localhost:8000/dokumen');
    assert.equal(localPreviewUrl('/dokumen/uuid/preview', location), 'http://localhost:8000/dokumen/uuid/preview');
    assert.throws(() => localPreviewUrl('https://untrusted.example/secret', location));
    assert.throws(() => localPreviewUrl('javascript:alert(1)', location));
});

test('loads PDF on demand and releases its private blob when the modal closes', async (t) => {
    const calls = [];
    const { controller, trigger, get, info, revoked } = fixture(t, async (...args) => { calls.push(args); return response(); });
    assert.equal(calls.length, 0);
    await controller.open(trigger);
    assert.equal(calls[0][1].credentials, 'same-origin');
    assert.equal(calls[0][1].cache, 'no-store');
    assert.equal(get('pdf').hidden, false);
    assert.equal(get('pdf').src, 'blob:private-preview-1');
    assert.equal(get('heading').textContent, 'Akta <script>bad</script>');
    assert.equal(info.textContent, 'Nama pemilik');
    controller.close();
    assert.deepEqual(revoked, ['blob:private-preview-1']);
    assert.equal(get('pdf').src, undefined);
    assert.equal(trigger.focused, true);
});

test('provides image fit zoom and rotation without altering the stored file', async (t) => {
    const { controller, trigger, get } = fixture(t, async () => response('image/jpeg'));
    await controller.open(trigger);
    get('image').onload();
    assert.equal(get('image-area').hidden, false);
    assert.equal(get('image-tools').hidden, false);
    assert.equal(get('image-canvas').style.width, '384px');
    assert.equal(get('image-canvas').style.height, '768px');
    controller.zoom(0.25);
    assert.equal(get('zoom').textContent, '63%');
    get('rotate').listeners.click();
    assert.match(get('image').style.transform, /rotate\(90deg\)/);
    assert.equal(get('image-canvas').style.width, '1268px');
    controller.close();
});

test('rejects login HTML and authorization failures with a safe error and retry action', async (t) => {
    const replies = [response('text/html'), response('application/json', 403), response('application/json', 503)];
    const { controller, trigger, get, allocated } = fixture(t, async () => replies.shift());
    for (let index = 0; index < 3; index++) {
        await controller.open(trigger);
        assert.equal(get('error').hidden, false);
        assert.equal(get('pdf').hidden, true);
    }
    assert.equal(allocated(), 0);
    assert.doesNotMatch(get('error-message').textContent, /SQLSTATE|secret/);
    controller.close();
});

test('ignores responses that arrive after closing or switching to a different document', async (t) => {
    const pending = [];
    const { controller, trigger, get, allocated } = fixture(t, () => new Promise((resolve) => pending.push(resolve)));
    const first = controller.open(trigger);
    const second = controller.open({ ...trigger, dataset: { ...trigger.dataset, previewTitle: 'Dokumen kedua' } });
    pending[0](response());
    await first;
    assert.equal(allocated(), 0);
    pending[1](response());
    await second;
    assert.equal(allocated(), 1);
    assert.equal(get('heading').textContent, 'Dokumen kedua');
    const third = controller.open(trigger);
    controller.close();
    pending[2](response());
    await third;
    assert.equal(allocated(), 1);
});
