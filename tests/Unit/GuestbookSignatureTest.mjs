import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeGuestbookSignatures, initializeGuestbookRecipients } from '../../resources/js/guestbook-signature.js';

function signaturePad(supported = true, fieldName = 'signature') {
    const element = () => ({ handlers: {}, value: '', checked: false, textContent: '',
        addEventListener(name, handler) { this.handlers[name] = handler; }, focus() { this.focused = true; } });
    const context = { fillRect() {}, beginPath() {}, moveTo() {}, lineTo() {}, stroke() {} };
    const canvas = { ...element(), getContext: () => supported ? context : null,
        getBoundingClientRect: () => ({ left: 10, top: 20, width: 400, height: 120 }),
        setPointerCapture() {}, releasePointerCapture() {} };
    const field = element(), consent = element(), clear = element(), status = element(), form = element();
    const fields = { canvas, [`[name="${fieldName}"]`]: field, [`[name="${fieldName}_consent"]`]: consent,
        '[data-signature-clear]': clear, '[data-signature-status]': status };
    const pad = { dataset: { signatureField: fieldName }, querySelector: selector => fields[selector], closest: () => form };
    const environment = element();
    const root = { querySelectorAll: () => [pad], defaultView: environment };
    initializeGuestbookSignatures(root);
    function pointer(name, x, y, overrides = {}) {
        const event = { pointerId: 1, button: 0, isPrimary: true, clientX: x, clientY: y, preventDefault() {}, ...overrides };
        canvas.handlers[name](event);
    }
    function draw() {
        pointer('pointerdown', 20, 30);
        pointer('pointermove', 50, 60);
        pointer('pointerup', 80, 40);
    }
    function submit() {
        const event = { prevented: false, preventDefault() { this.prevented = true; } };
        form.handlers.submit(event);
        return event.prevented;
    }
    return { root, pad, canvas, field, consent, clear, status, pointer, draw, submit, environment };
}

test('signature remains optional and a blank pad sends no data', () => {
    const page = signaturePad();
    assert.equal(page.field.value, '');
    assert.equal(page.submit(), false);
    page.pointer('pointerdown', 20, 30);
    page.pointer('pointerup', 20, 30);
    assert.equal(page.field.value, '');
});

test('mouse, finger and pen strokes use the same bounded 800 by 240 coordinate space', () => {
    for (const pointerType of ['mouse', 'touch', 'pen']) {
        const page = signaturePad();
        page.pointer('pointerdown', 20, 30, { pointerType });
        page.pointer('pointermove', 50, 60, { pointerType });
        page.pointer('pointerup', 800, 500, { pointerType });
        assert.deepEqual(JSON.parse(page.field.value), [[[20, 20], [80, 80], [800, 240]]]);
        assert.match(page.status.textContent, /sudah digambar/);
    }
});

test('clear removes all strokes and consent so the visitor can redraw', () => {
    const page = signaturePad();
    page.draw();
    page.consent.checked = true;
    page.clear.handlers.click();
    assert.equal(page.field.value, '');
    assert.equal(page.consent.checked, false);
    assert.match(page.status.textContent, /Belum ada/);
    page.draw();
    assert.equal(JSON.parse(page.field.value).length, 1);
});

test('additional fingers and secondary mouse buttons cannot corrupt an active stroke', () => {
    const page = signaturePad();
    page.pointer('pointerdown', 10, 20, { button: 2 });
    assert.equal(page.field.value, '');
    page.pointer('pointerdown', 20, 30);
    page.pointer('pointerdown', 200, 100, { pointerId: 2, isPrimary: false });
    page.pointer('pointermove', 200, 100, { pointerId: 2 });
    page.pointer('pointerup', 80, 40);
    assert.deepEqual(JSON.parse(page.field.value), [[[20, 20], [140, 40]]]);
});

test('cancelled input discards the unfinished stroke and preserves previous completed strokes', () => {
    const page = signaturePad();
    page.draw();
    const original = page.field.value;
    page.pointer('pointerdown', 50, 40);
    page.pointer('pointermove', 90, 100);
    page.pointer('pointercancel', 90, 100);
    assert.equal(page.field.value, original);
});

test('submission waits for the drawing to finish and requires signature consent only when signed', () => {
    const page = signaturePad();
    page.pointer('pointerdown', 20, 30);
    assert.equal(page.submit(), true);
    page.pointer('pointerup', 80, 40);
    assert.equal(page.submit(), true);
    assert.equal(page.consent.focused, true);
    page.consent.checked = true;
    assert.equal(page.submit(), false);
});

test('the stroke limit blocks submission instead of silently sending a truncated signature', () => {
    const page = signaturePad();
    for (let index = 0; index < 25; index++) page.draw();
    assert.equal(page.field.value, '');
    assert.equal(page.submit(), true);
    page.clear.handlers.click();
    assert.equal(page.submit(), false);
    page.draw();
    assert.equal(JSON.parse(page.field.value).length, 1);
});

test('changing the display width preserves existing strokes and scales new strokes correctly', () => {
    const page = signaturePad();
    page.draw();
    const original = JSON.parse(page.field.value)[0];
    page.canvas.getBoundingClientRect = () => ({ left: 10, top: 20, width: 800, height: 240 });
    page.pointer('pointerdown', 20, 30);
    page.pointer('pointerup', 80, 40);
    assert.deepEqual(JSON.parse(page.field.value), [original, [[10, 10], [70, 20]]]);
});

test('unsupported canvas leaves the form usable without a signature', () => {
    const page = signaturePad(false);
    assert.equal(page.field.value, '');
    assert.equal(page.clear.disabled, true);
    assert.match(page.status.textContent, /tidak didukung/);
});

test('leaving the page clears signature data and ink before the browser can restore form history', () => {
    const page = signaturePad();
    page.draw();
    page.consent.checked = true;
    page.environment.handlers.pagehide();
    assert.equal(page.field.value, '');
    assert.equal(page.consent.checked, false);
    assert.match(page.status.textContent, /Belum ada/);
    page.draw();
    assert.equal(JSON.parse(page.field.value).length, 1);
});

test('student and guardian signature pads keep separate strokes and consents', () => {
    const student = signaturePad(true, 'signature');
    const guardian = signaturePad(true, 'guardian_signature');
    student.draw();
    student.consent.checked = true;
    assert.equal(guardian.field.value, '');
    guardian.draw();
    assert.equal(guardian.submit(), true);
    guardian.consent.checked = true;
    assert.equal(guardian.submit(), false);
    guardian.clear.handlers.click();
    assert.notEqual(student.field.value, '');
    assert.equal(student.consent.checked, true);
    assert.equal(guardian.field.value, '');
});

test('other recipient input opens only for the other option and restores existing values', () => {
    const select = { value: 'guru_bk', addEventListener(name, handler) { this[name] = handler; } };
    const container = {}, field = { value: 'Petugas perpustakaan' };
    const elements = { '[name="penerima"]': select, '[data-recipient-other]': container, '[name="penerima_lainnya"]': field };
    const group = { dataset: {}, querySelector: name => elements[name] };
    initializeGuestbookRecipients({ querySelectorAll: () => [group] });
    assert.equal(container.hidden, true);
    assert.equal(field.disabled, true);
    select.value = 'lainnya';
    select.change();
    assert.equal(container.hidden, false);
    assert.equal(field.required, true);
    assert.equal(field.disabled, false);
    assert.equal(field.value, 'Petugas perpustakaan');
    select.value = 'kepala_sekolah';
    select.change();
    assert.equal(container.hidden, true);
    assert.equal(field.required, false);
});
