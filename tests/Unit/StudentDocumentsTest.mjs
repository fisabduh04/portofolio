import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeStudentDocuments, studentDocumentResponse, syncStudentDocumentName } from '../../resources/js/student-documents.js';

function jsonResponse(status, body, contentType = 'application/json') {
    return { status, ok: status >= 200 && status < 300, headers: { get: () => contentType }, json: async () => body };
}

test('never exposes SQL or raw server error messages in the student document panel', async () => {
    await assert.rejects(studentDocumentResponse(jsonResponse(500, { message: 'SQLSTATE password=secret' })), (error) => {
        assert.match(error.message, /belum dapat dimuat/);
        assert.doesNotMatch(error.message, /SQLSTATE|secret/);
        return true;
    });
    await assert.rejects(studentDocumentResponse(jsonResponse(419, {})), /Masuk kembali/);
    await assert.rejects(studentDocumentResponse(jsonResponse(403, {})), /izin/);
    await assert.rejects(studentDocumentResponse(jsonResponse(200, {}, 'text/html')), /login/);
    await assert.rejects(studentDocumentResponse(jsonResponse(200, { documents: [] })), /belum dapat ditampilkan/);
    await assert.rejects(studentDocumentResponse(jsonResponse(422, { errors: { judul_lainnya: ['Isi nama dokumen.'] } })), /Isi nama dokumen/);
});

test('requires a custom name only for Lainnya and disables it again after a form reset', () => {
    const container = { hidden: true };
    const customName = { disabled: true, required: false, value: 'Surat Pindah' };
    const form = { elements: { jenis_dokumen: { value: 'lainnya' }, judul_lainnya: customName }, querySelector: () => container };
    syncStudentDocumentName(form);
    assert.equal(container.hidden, false);
    assert.equal(customName.disabled, false);
    assert.equal(customName.required, true);
    form.elements.jenis_dokumen.value = '';
    syncStudentDocumentName(form);
    assert.equal(container.hidden, true);
    assert.equal(customName.disabled, true);
    assert.equal(customName.required, false);
    assert.equal(customName.value, 'Surat Pindah');
});

function page(t, response, { search = '?tab=dokumen', hash = '' } = {}) {
    const keys = ['window', 'document', 'fetch'];
    const original = Object.fromEntries(keys.map((key) => [key, globalThis[key]]));
    t.after(() => keys.forEach((key) => { if (original[key] === undefined) delete globalThis[key]; else globalThis[key] = original[key]; }));
    const node = () => ({ hidden: false, textContent: '', style: {}, attributes: {}, listeners: {}, classList: { toggle() {} }, setAttribute(name, value) { this.attributes[name] = value; }, removeAttribute() {}, addEventListener(name, listener) { this.listeners[name] = listener; } });
    const status = node();
    const content = { ...node(), innerHTML: '', querySelector: () => null };
    const retry = node();
    const root = { ...node(), dataset: { indexUrl: '/siswa/593/dokumen' }, querySelector: (selector) => ({ '[data-student-documents-status]': status, '[data-student-documents-content]': content, '[data-student-documents-retry]': retry })[selector] };
    const tab = { ...node(), id: 'student-documents-tab', dataset: { tabsTarget: '#student-documents' } };
    const profileTab = { ...node(), id: 'profile-tab', dataset: { tabsTarget: '#profile' } };
    const panel = { ...node(), id: 'student-documents' };
    const layout = {
        querySelector: (selector) => selector === '[data-student-documents]' ? root : null,
        querySelectorAll: (selector) => selector.startsWith('#myTab ') ? [profileTab, tab] : selector.startsWith('#myTabContent') ? [panel] : [],
    };
    globalThis.document = { querySelector: () => layout };
    const historyCalls = [];
    const requests = [];
    globalThis.window = {
        location: new URL(`http://portofolio.test/siswa/593/edit${search}${hash}`),
        history: {
            state: { retained: true },
            replaceState(state, title, url) {
                historyCalls.push({ state, url: String(url) });
                globalThis.window.location = new URL(url);
            },
        },
    };
    globalThis.fetch = async (url) => { requests.push(url); return response; };
    return { status, content, retry, tab, profileTab, historyCalls, requests };
}

test('hides the bordered status region after loading so an empty pill cannot remain above the table', async (t) => {
    const { status, content, retry } = page(t, jsonResponse(200, { html: '<table>Dokumen siswa</table>' }));
    initializeStudentDocuments();
    assert.equal(status.hidden, false);
    assert.match(status.textContent, /Memuat/);
    await new Promise(setImmediate);
    assert.equal(status.hidden, true);
    assert.equal(status.textContent, '');
    assert.equal(content.innerHTML, '<table>Dokumen siswa</table>');
    assert.equal(retry.hidden, true);
});

test('shows a safe error and a retry control when loading fails', async (t) => {
    const { status, retry } = page(t, jsonResponse(500, { message: 'SQLSTATE table sekolah.dokumens missing' }));
    initializeStudentDocuments();
    await new Promise(setImmediate);
    assert.equal(status.hidden, false);
    assert.equal(retry.hidden, false);
    assert.doesNotMatch(status.textContent, /SQLSTATE|sekolah/);
});

test('remembers a clicked document tab in the URL without reloading or losing other parameters and history state', async (t) => {
    const { tab, historyCalls, requests } = page(t, jsonResponse(200, { html: '<table />' }), { search: '?filter=aktif', hash: '#detail' });
    initializeStudentDocuments();
    assert.equal(requests.length, 0);
    tab.listeners.click();
    await new Promise(setImmediate);
    assert.equal(window.location.search, '?filter=aktif&tab=dokumen');
    assert.equal(window.location.hash, '#detail');
    assert.deepEqual(historyCalls[0].state, { retained: true });
    assert.equal(tab.attributes['aria-selected'], 'true');
    assert.equal(requests.length, 1);
});

test('reopens the document tab from its URL after refresh and reuses its loaded list when switching tabs', async (t) => {
    const { tab, profileTab, requests, historyCalls } = page(t, jsonResponse(200, { html: '<table />' }));
    initializeStudentDocuments();
    await new Promise(setImmediate);
    assert.equal(tab.attributes['aria-selected'], 'true');
    assert.equal(profileTab.attributes['aria-selected'], 'false');
    assert.equal(historyCalls.length, 0);
    profileTab.listeners.click();
    assert.equal(window.location.search, '');
    tab.listeners.click();
    assert.equal(window.location.search, '?tab=dokumen');
    assert.equal(requests.length, 1);
});

test('initializes the same student layout only once instead of duplicating loads and handlers', async (t) => {
    const { requests, tab } = page(t, jsonResponse(200, { html: '<table />' }));
    initializeStudentDocuments();
    const click = tab.listeners.click;
    initializeStudentDocuments();
    await new Promise(setImmediate);
    assert.equal(requests.length, 1);
    assert.equal(tab.listeners.click, click);
});
