import test from 'node:test';
import assert from 'node:assert/strict';
import { dailyRecapPhotos, initializeDailyRecap } from '../../resources/js/daily-recap.js';

test('photo gallery accepts only relative stored raster images', () => {
    assert.deepEqual(dailyRecapPhotos(JSON.stringify(['absensi/a.jpg', 'absensi/b.webp', '../secret.png', '/private/a.jpg',
        'https://other.test/a.jpg', 'data:image/png;base64,AAA', 'a.svg', 'absensi/../a.png', 'absensi/a.png?x=1'])), ['absensi/a.jpg', 'absensi/b.webp']);
    assert.deepEqual(dailyRecapPhotos('invalid'), []);
    assert.deepEqual(dailyRecapPhotos('{}'), []);
});

function setup() {
    const element = () => ({ handlers: {}, children: [], textContent: '', hidden: false,
        addEventListener(name, handler) { this.handlers[name] = handler; },
        replaceChildren() { this.children = []; }, append(child) { this.children.push(child); } });
    const fields = Object.fromEntries(['mapel', 'guru', 'jam', 'status', 'catatan'].map(key => [`[data-session-field="${key}"]`, element()]));
    const photos = element(), empty = element(), close = element();
    const classes = new Set(['hidden']);
    const dialog = { ...element(), dataset: { storageUrl: 'https://school.test/storage/' },
        classList: { add(value) { classes.add(value); }, remove(value) { classes.delete(value); } },
        showModal() { this.open = true; }, close() { this.open = false; this.handlers.close(); },
        querySelector: selector => ({ '[data-daily-session-photos]': photos, '[data-daily-session-empty]': empty,
            '[data-daily-session-close]': close, ...fields })[selector] };
    const root = { ...element(), querySelector: () => dialog, createElement: element };
    initializeDailyRecap(root);
    function click(payload) {
        const trigger = { dataset: { recapSession: payload } };
        root.handlers.click({ target: { closest: () => trigger }, preventDefault() {} });
    }
    return { root, fields, photos, empty, close, dialog, classes, click };
}

test('session details render user text without interpreting HTML and open the dialog', () => {
    const page = setup();
    page.click(JSON.stringify(["Mapel ' kutip", 'Guru', 3, 'Izin', '<img src=x onerror=alert(1)>', '["absensi/a.jpg"]']));
    assert.equal(page.fields['[data-session-field="catatan"]'].textContent, '<img src=x onerror=alert(1)>');
    assert.equal(page.fields['[data-session-field="jam"]'].textContent, '3');
    assert.equal(page.dialog.open, true);
    assert.equal(page.classes.has('hidden'), false);
    assert.equal(page.photos.children[0].href, 'https://school.test/storage/absensi/a.jpg');
    assert.equal(page.empty.hidden, true);
    page.close.handlers.click();
    assert.equal(page.dialog.open, false);
    assert.equal(page.classes.has('hidden'), true);
    assert.equal(page.photos.children.length, 0);
});

test('delegation handles refreshed session buttons and leaves invalid payloads unopened', () => {
    const page = setup();
    page.click('invalid');
    page.click('{}');
    assert.equal(page.dialog.open, undefined);
    page.click(JSON.stringify(['Mapel', 'Guru', '-', 'Hadir', '', 'invalid']));
    assert.equal(page.empty.hidden, false);
    assert.equal(page.fields['[data-session-field="catatan"]'].textContent, '-');
    page.dialog.close();
    page.click(JSON.stringify(['Mapel baru', 'Guru baru', 5, 'Alpha', 'Baru', '[]']));
    assert.equal(page.fields['[data-session-field="mapel"]'].textContent, 'Mapel baru');
    assert.equal(page.dialog.open, true);
});

test('pages without the daily dialog are left unchanged', () => {
    initializeDailyRecap({ querySelector: () => null });
});
