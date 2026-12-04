import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { DocumentUploadModal, validateUploadFiles, uploadErrorMessage } from '../../resources/js/document-upload-modal.js';

function node() {
    return {
        hidden: false, disabled: false, textContent: '', value: '', style: {}, dataset: {}, attributes: {}, children: [], listeners: {},
        addEventListener(name, listener) { this.listeners[name] = listener; },
        setAttribute(name, value) { this.attributes[name] = value; },
        removeAttribute(name) { delete this.attributes[name]; },
        focus() { this.focused = true; },
        replaceChildren() { this.children = []; },
        appendChild(child) { this.children.push(child); },
        dispatchEvent(event) { this.listeners[event.type]?.(event); },
        matches(selector) { return selector === ':disabled' && this.disabled; },
        getClientRects() { return this.hidden ? [] : [{}]; },
    };
}

function fixture(t) {
    const originals = Object.fromEntries(['window', 'document', 'FormData', 'CustomEvent', 'DataTransfer'].map((key) => [key, globalThis[key]]));
    t.after(() => {
        for (const [key, value] of Object.entries(originals)) {
            if (value === undefined) delete globalThis[key];
            else globalThis[key] = value;
        }
    });
    const parts = Object.fromEntries(['form', 'file', 'dropzone', 'fields', 'submit', 'feedback', 'error', 'status', 'progress', 'processing', 'meter', 'bar', 'percentage', 'phase', 'selection', 'file-list', 'clear'].map((key) => [key, node()]));
    const close = [node(), node()];
    const events = [];
    const requests = [];
    const notices = [];
    const browserListeners = new Set();
    const element = {
        ...node(), dataset: { maxSizeBytes: '5242880' },
        querySelector(selector) { return parts[selector.replace('[data-document-upload-', '').replace(']', '')]; },
        querySelectorAll() { return close; },
        ownerDocument: { createElement: node },
        dispatchEvent(event) { events.push(event); },
    };
    parts.form.action = 'http://portofolio.test/siswa/593/dokumen';
    parts.form.reportValidity = () => true;
    parts.form.querySelector = () => parts.file;
    parts.form.reset = () => { parts.file.files = []; parts.form.resetCount = (parts.form.resetCount ?? 0) + 1; };
    parts.file.files = [{ name: 'akta.pdf', size: 1024, type: 'application/pdf' }];
    parts.file.accept = '.pdf,.jpg';
    parts.submit.textContent = 'Unggah dokumen';
    globalThis.window = {
        location: { origin: 'http://portofolio.test', href: 'http://portofolio.test/siswa/593/edit' },
        addEventListener(name) { browserListeners.add(name); },
        removeEventListener(name) { browserListeners.delete(name); },
        notif(...args) { notices.push(args); },
    };
    globalThis.FormData = class {
        constructor(form) {
            assert.equal(parts.fields.disabled, false, 'Form fields must still be enabled when collecting FormData');
            this.form = form;
        }
    };
    globalThis.CustomEvent = class { constructor(type, options) { Object.assign(this, { type, ...options }); } };
    globalThis.DataTransfer = class {
        constructor() { this.files = []; this.items = { add: (file) => this.files.push(file) }; }
    };
    globalThis.document = {};
    const Modal = class {
        constructor(element, options) { this.options = options; this.visible = false; }
        show() { this.visible = true; this.options.onShow(); }
        hide() { this.visible = false; this.options.onHide(); }
    };
    const http = { post(...args) { return new Promise((resolve, reject) => requests.push({ args, resolve, reject })); } };
    const controller = new DocumentUploadModal(element, { http, Modal });
    controller.open(node());
    return { controller, parts, close, events, requests, notices, browserListeners };
}

test('rejects absent empty oversized and unsupported files while allowing configured extensions and MIME types', () => {
    const pdf = { name: 'AKTA.PDF', size: 100, type: 'application/pdf' };
    assert.equal(validateUploadFiles([pdf], '.pdf', 100), null);
    assert.equal(validateUploadFiles([pdf], 'application/pdf', 100), null);
    assert.equal(validateUploadFiles([{ ...pdf, type: 'image/jpeg' }], 'image/*', 100), null);
    assert.match(validateUploadFiles([], '.pdf', 100), /Pilih berkas/);
    assert.match(validateUploadFiles([{ ...pdf, size: 0 }], '.pdf', 100), /kosong/);
    assert.match(validateUploadFiles([pdf], '.pdf', 99), /melebihi/);
    assert.match(validateUploadFiles([pdf, { ...pdf, name: 'malware.exe' }], '.pdf', 100), /tidak didukung/);
});

test('shows validation feedback but never displays raw server errors or SQL details', () => {
    assert.equal(uploadErrorMessage({ response: { status: 422, data: { errors: { file: ['Berkas terlalu besar.'] } } } }), 'Berkas terlalu besar.');
    for (const status of [500, 503, 404]) {
        assert.doesNotMatch(uploadErrorMessage({ response: { status, data: { message: 'SQLSTATE password=secret' } } }), /SQLSTATE|secret/);
    }
    assert.match(uploadErrorMessage({ response: { status: 419 } }), /Masuk kembali/);
    assert.match(uploadErrorMessage({ response: { status: 403 } }), /izin/);
    assert.match(uploadErrorMessage({ response: { status: 413 } }), /lebih kecil/);
    assert.match(uploadErrorMessage({ response: { status: 429 } }), /Tunggu/);
});

test('switches from measured transfer progress to a separate processing indicator until persistence is confirmed', async (t) => {
    const { controller, parts, close, requests, events, notices, browserListeners } = fixture(t);
    const pending = controller.upload();
    await controller.upload();
    assert.equal(requests.length, 1);
    assert.equal(parts.fields.disabled, true);
    assert.ok(close.every((button) => button.disabled));
    assert.ok(browserListeners.has('beforeunload'));
    const options = requests[0].args[2];
    assert.equal(options.headers.Accept, 'application/json');
    assert.equal(options.headers['Content-Type'], undefined);
    options.onUploadProgress({ loaded: 50, total: 100 });
    assert.equal(parts.bar.style.width, '50%');
    assert.equal(parts.percentage.textContent, '50%');
    assert.equal(parts.processing.hidden, true);
    options.onUploadProgress({ loaded: 100, total: 100 });
    assert.equal(parts.meter.attributes['aria-valuenow'], undefined);
    assert.equal(parts.meter.hidden, true);
    assert.equal(parts.percentage.textContent, 'Selesai');
    assert.equal(parts.processing.hidden, false);
    assert.equal(parts.phase.textContent, '1. Pengiriman ke server');
    assert.equal(parts.submit.textContent, 'Menyimpan…');
    assert.match(parts.status.textContent, /penyimpanan masih berlangsung/);
    options.onUploadProgress({ loaded: 70, total: 100 });
    assert.equal(parts.processing.hidden, false);
    assert.equal(parts.percentage.textContent, 'Selesai');
    assert.equal(events.length, 0);
    controller.close();
    assert.equal(controller.modal.visible, true);

    requests[0].resolve({ status: 201, headers: { 'content-type': 'application/json' }, data: { id: 'doc-1' } });
    await pending;
    assert.equal(controller.modal.visible, false);
    assert.equal(parts.form.resetCount, 1);
    assert.equal(parts.fields.disabled, false);
    assert.equal(browserListeners.size, 0);
    assert.equal(events[0].type, 'document-upload:success');
    assert.deepEqual(events[0].detail, { id: 'doc-1' });
    assert.deepEqual(notices, [['Dokumen berhasil diunggah.', 'success']]);
});

test('preserves the selected file and unlocks the form when validation fails', async (t) => {
    const { controller, parts, requests, notices, events } = fixture(t);
    const pending = controller.upload();
    requests[0].reject({ response: { status: 422, data: { errors: { file: ['Berkas tidak valid.'] } } } });
    await pending;
    assert.equal(parts.error.textContent, 'Berkas tidak valid.');
    assert.equal(parts.error.focused, true);
    assert.equal(parts.file.files[0].name, 'akta.pdf');
    assert.equal(controller.modal.visible, true);
    assert.equal(parts.submit.disabled, false);
    assert.equal(parts.form.resetCount, undefined);
    assert.equal(events.length, 0);
    assert.equal(notices.length, 0);
});

test('rejects login HTML and asynchronous responses as unconfirmed instead of falsely reporting success', async (t) => {
    const { controller, parts, requests, events } = fixture(t);
    for (const response of [
        { status: 200, headers: { 'content-type': 'text/html' }, data: '<form>Login</form>' },
        { status: 202, headers: { 'content-type': 'application/json' }, data: { status: 'pending' } },
    ]) {
        const pending = controller.upload();
        requests.at(-1).resolve(response);
        await pending;
        assert.match(parts.error.textContent, /belum dapat dikonfirmasi/);
        assert.equal(controller.modal.visible, true);
        assert.equal(events.length, 0);
    }
});

test('never sends files to a different origin or submits invalid form data', async (t) => {
    const { controller, parts, requests } = fixture(t);
    parts.form.action = 'https://untrusted.example/upload';
    await controller.upload();
    assert.equal(requests.length, 0);
    assert.match(parts.error.textContent, /aplikasi ini/);
    parts.form.action = '/documents';
    parts.form.reportValidity = () => false;
    await controller.upload();
    assert.equal(requests.length, 0);
});

test('does not invent a percentage when the upload size is unknown', (t) => {
    const { controller, parts } = fixture(t);
    controller.setBusy(true);
    controller.updateProgress({ loaded: 50 });
    assert.equal(parts.meter.attributes['aria-valuenow'], undefined);
    assert.equal(parts.percentage.textContent, 'Mengirim…');
    controller.setBusy(false);
});

test('preserves draft choices when closing and renders filenames as text', (t) => {
    const { controller, parts } = fixture(t);
    parts.file.files = [{ name: '<img src=x onerror=alert(1)>.pdf', type: 'application/pdf', size: 1000 }];
    controller.selectFiles();
    assert.equal(parts['file-list'].children[0].textContent, '<img src=x onerror=alert(1)>.pdf (1 KB)');
    controller.close();
    assert.equal(parts.form.resetCount, undefined);
    assert.equal(parts.file.files.length, 1);
    assert.equal(controller.opener.focused, true);
});

test('keeps keyboard focus inside the modal and allows Escape only when idle', (t) => {
    const { controller, close } = fixture(t);
    let prevented = 0;
    globalThis.document.activeElement = close[1];
    controller.onKeydown({ key: 'Tab', shiftKey: false, preventDefault() { prevented++; } });
    assert.equal(close[0].focused, true);
    globalThis.document.activeElement = close[0];
    controller.onKeydown({ key: 'Tab', shiftKey: true, preventDefault() { prevented++; } });
    assert.equal(close[1].focused, true);
    controller.setBusy(true);
    controller.onKeydown({ key: 'Escape', preventDefault() { prevented++; } });
    assert.equal(controller.modal.visible, true);
    controller.setBusy(false);
    controller.onKeydown({ key: 'Escape', preventDefault() { prevented++; } });
    assert.equal(controller.modal.visible, false);
    assert.equal(prevented, 4);
});

test('retains the draft after a network timeout and requires manual reconciliation instead of retrying automatically', async (t) => {
    const { controller, parts, requests, browserListeners } = fixture(t);
    const pending = controller.upload();
    requests[0].reject({ code: 'ECONNABORTED' });
    await pending;
    assert.equal(requests.length, 1);
    assert.equal(parts.file.files[0].name, 'akta.pdf');
    assert.match(parts.error.textContent, /Periksa daftar dokumen/);
    assert.equal(browserListeners.size, 0);
    assert.equal(controller.busy, false);
});

test('does not announce success when storage fails after transfer and resets both stages for a manual retry', async (t) => {
    const { controller, parts, requests, notices, events } = fixture(t);
    const pending = controller.upload();
    requests[0].args[2].onUploadProgress({ loaded: 100, total: 100 });
    requests[0].reject({ response: { status: 503, data: { message: 'Internal storage error' } } });
    await pending;
    assert.equal(parts.progress.hidden, true);
    assert.match(parts.error.textContent, /belum dapat dikonfirmasi/);
    assert.equal(controller.modal.visible, true);
    assert.equal(notices.length, 0);
    assert.equal(events.length, 0);

    const retry = controller.upload();
    assert.equal(parts.processing.hidden, true);
    assert.equal(parts.meter.hidden, false);
    assert.equal(parts.percentage.textContent, '0%');
    assert.equal(parts.submit.textContent, 'Mengunggah…');
    requests[1].resolve({ status: 201, headers: { 'content-type': 'application/json' }, data: { id: 'doc-1' } });
    await retry;
    assert.equal(events.length, 1);
});

test('loads the upload module only after an upload trigger is clicked and reuses it on later clicks', async () => {
    const listeners = {};
    let imports = 0;
    let opens = 0;
    const source = readFileSync(new URL('../../resources/js/app.js', import.meta.url), 'utf8')
        .replace(/^import .*;\r?$/gm, '')
        .replace("import('./document-upload-modal')", 'loadUploadModule()');
    runInNewContext(source, {
        document: { readyState: 'loading', addEventListener(name, callback) { (listeners[name] ??= []).push(callback); } },
        initializeStudentDocuments() {}, initializeDokumenForms() {},
        window: {},
        async loadUploadModule() {
            imports++;
            return { initializeDocumentUploadModals() {}, openDocumentUploadModal() { opens++; } };
        },
    });
    assert.equal(imports, 0);
    const click = listeners.click[0];
    await click({ target: { closest: () => null } });
    assert.equal(imports, 0);
    const trigger = { isConnected: true, matches: () => false };
    const event = { target: { closest: () => trigger }, preventDefault() {} };
    await click(event);
    await click(event);
    assert.equal(imports, 1);
    assert.equal(opens, 2);
});

function dropEvent(files, items = []) {
    return { dataTransfer: { files, items, types: ['Files'] }, prevented: false, preventDefault() { this.prevented = true; } };
}

test('selects a dropped file through the same input change flow without automatically starting an upload', (t) => {
    const { parts, requests } = fixture(t);
    const file = { name: 'surat.pdf', size: 2048, type: 'application/pdf' };
    const event = dropEvent([file]);
    parts.dropzone.listeners.drop(event);
    assert.equal(event.prevented, true);
    assert.equal(parts.file.files[0], file);
    assert.equal(parts['file-list'].children[0].textContent, 'surat.pdf (2 KB)');
    assert.equal(parts.selection.hidden, false);
    assert.equal(parts.feedback.hidden, true);
    assert.equal(requests.length, 0);
});

test('rejects invalid drops and multiple files for a single-file form without destroying the previous selection', (t) => {
    const { parts } = fixture(t);
    const original = parts.file.files;
    const pdf = { name: 'surat.pdf', size: 100, type: 'application/pdf' };
    for (const [files, pattern] of [
        [[pdf, pdf], /satu berkas/],
        [[{ ...pdf, name: 'program.exe' }], /tidak didukung/],
        [[{ ...pdf, size: 6 * 1024 * 1024 }], /melebihi/],
        [[], /Pilih berkas/],
    ]) {
        parts.dropzone.listeners.drop(dropEvent(files));
        assert.equal(parts.file.files, original);
        assert.match(parts.error.textContent, pattern);
    }
    parts.dropzone.listeners.drop(dropEvent([], [{ webkitGetAsEntry: () => ({ isDirectory: true }) }]));
    assert.match(parts.error.textContent, /bukan folder/);
    assert.equal(parts.file.files, original);
});

test('accepts multiple dropped files only when the input explicitly supports multiple selection', (t) => {
    const { parts } = fixture(t);
    parts.file.multiple = true;
    const files = [{ name: 'satu.pdf', size: 100, type: 'application/pdf' }, { name: 'dua.pdf', size: 200, type: 'application/pdf' }];
    parts.dropzone.listeners.drop(dropEvent(files));
    assert.deepEqual(parts.file.files, files);
    assert.equal(parts['file-list'].children.length, 2);
});

test('keeps drag highlight stable across nested elements and blocks drops while saving', (t) => {
    const { controller, parts } = fixture(t);
    const event = dropEvent([]);
    parts.dropzone.listeners.dragenter(event);
    parts.dropzone.listeners.dragenter(event);
    parts.dropzone.listeners.dragleave();
    assert.equal(parts.dropzone.dataset.dragging, 'true');
    parts.dropzone.listeners.dragleave();
    assert.equal(parts.dropzone.dataset.dragging, 'false');
    parts.dropzone.listeners.dragenter(event);
    controller.setBusy(true);
    assert.equal(parts.dropzone.dataset.dragging, 'false');
    assert.equal(parts.dropzone.attributes['aria-disabled'], 'true');
    const previous = parts.file.files;
    const drop = dropEvent([{ name: 'lain.pdf', size: 100, type: 'application/pdf' }]);
    parts.dropzone.listeners.dragover(drop);
    parts.dropzone.listeners.drop(drop);
    assert.equal(drop.dataTransfer.dropEffect, 'none');
    assert.equal(parts.file.files, previous);
    assert.equal(drop.prevented, true);
    controller.setBusy(false);
});

test('offers the normal picker when the browser cannot construct a dropped file selection', (t) => {
    const { parts } = fixture(t);
    const previous = parts.file.files;
    globalThis.DataTransfer = undefined;
    parts.dropzone.listeners.drop(dropEvent([{ name: 'surat.pdf', size: 100, type: 'application/pdf' }]));
    assert.equal(parts.file.files, previous);
    assert.match(parts.error.textContent, /Klik area berkas/);
});
