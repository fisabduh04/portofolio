export function initializeGuestbookSignatures(documentRoot = document) {
    for (const pad of documentRoot.querySelectorAll('[data-guest-signature]')) {
        if (pad.dataset.initialized) continue;
        pad.dataset.initialized = '1';
        const canvas = pad.querySelector('canvas');
        const fieldName = pad.dataset.signatureField || 'signature';
        const field = pad.querySelector(`[name="${fieldName}"]`);
        const consent = pad.querySelector(`[name="${fieldName}_consent"]`);
        const clear = pad.querySelector('[data-signature-clear]');
        const status = pad.querySelector('[data-signature-status]');
        const form = pad.closest('form');
        const context = canvas.getContext('2d');
        field.value = '';
        if (!context) {
            status.textContent = 'Area tanda tangan tidak didukung browser ini. Anda tetap dapat mengirim tanpa tanda tangan.';
            clear.disabled = true;
            continue;
        }
        let strokes = [];
        let activePointer = null;
        let points = 0;
        let full = false;
        function redraw() {
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, 800, 240);
            context.strokeStyle = '#0f172a';
            context.lineWidth = 3;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            for (const stroke of strokes) {
                context.beginPath();
                context.moveTo(...stroke[0]);
                for (const point of stroke.slice(1)) context.lineTo(...point);
                context.stroke();
            }
        }
        function point(event) {
            const rect = canvas.getBoundingClientRect();
            return [Math.round(Math.max(0, Math.min(800, (event.clientX - rect.left) * 800 / rect.width)) * 10) / 10,
                Math.round(Math.max(0, Math.min(240, (event.clientY - rect.top) * 240 / rect.height)) * 10) / 10];
        }
        function sync() {
            field.value = strokes.length && !full ? JSON.stringify(strokes) : '';
            status.textContent = full ? 'Area penuh. Hapus lalu gambar tanda tangan yang lebih singkat.'
                : strokes.length ? 'Tanda tangan sudah digambar. Centang persetujuan untuk menyimpannya.'
                    : 'Belum ada tanda tangan. Boleh dikosongkan.';
        }
        function append(event) {
            if (full) return;
            const stroke = strokes.at(-1);
            const next = point(event);
            const previous = stroke.at(-1);
            if (Math.hypot(next[0] - previous[0], next[1] - previous[1]) < 1.5) return;
            if (points >= 2000) {
                full = true;
                sync();
                return;
            }
            stroke.push(next);
            points++;
            context.beginPath();
            context.moveTo(...previous);
            context.lineTo(...next);
            context.stroke();
        }
        canvas.addEventListener('pointerdown', event => {
            if (event.button !== 0 || event.isPrimary === false || activePointer !== null || full) return;
            if (strokes.length >= 24 || points >= 2000) {
                full = true;
                sync();
                return;
            }
            event.preventDefault();
            activePointer = event.pointerId;
            canvas.setPointerCapture?.(event.pointerId);
            strokes.push([point(event)]);
            points++;
            status.textContent = 'Sedang menggambar tanda tangan…';
        });
        canvas.addEventListener('pointermove', event => {
            if (event.pointerId !== activePointer) return;
            event.preventDefault();
            append(event);
        });
        canvas.addEventListener('pointerup', event => {
            if (event.pointerId !== activePointer) return;
            append(event);
            activePointer = null;
            canvas.releasePointerCapture?.(event.pointerId);
            if (strokes.at(-1).length < 2) {
                points -= strokes.pop().length;
                redraw();
            }
            sync();
        });
        function cancel(event) {
            if (event.pointerId !== activePointer) return;
            activePointer = null;
            points -= strokes.pop().length;
            redraw();
            sync();
        }
        canvas.addEventListener('pointercancel', cancel);
        canvas.addEventListener('lostpointercapture', cancel);
        function resetSignature() {
            const pointer = activePointer;
            activePointer = null;
            if (pointer !== null) canvas.releasePointerCapture?.(pointer);
            strokes = [];
            points = 0;
            full = false;
            consent.checked = false;
            redraw();
            sync();
        }
        clear.addEventListener('click', resetSignature);
        form.addEventListener('reset', resetSignature);
        documentRoot.defaultView?.addEventListener('pagehide', resetSignature);
        form.addEventListener('submit', event => {
            if (activePointer !== null || full) {
                event.preventDefault();
                status.textContent = full ? 'Hapus lalu gambar ulang tanda tangan sebelum mengirim.' : 'Selesaikan goresan tanda tangan sebelum mengirim.';
            } else if (field.value && !consent.checked) {
                event.preventDefault();
                status.textContent = 'Centang persetujuan penyimpanan tanda tangan atau hapus tanda tangan untuk melewatinya.';
                consent.focus();
            }
        });
        redraw();
        sync();
    }
}

export function initializeGuestbookRecipients(documentRoot = document) {
    for (const group of documentRoot.querySelectorAll('[data-guest-recipient]')) {
        if (group.dataset.initialized) continue;
        group.dataset.initialized = '1';
        const select = group.querySelector('[name="penerima"]');
        const container = group.querySelector('[data-recipient-other]');
        const field = group.querySelector('[name="penerima_lainnya"]');
        function updateRecipient() {
            const other = select.value === 'lainnya';
            container.hidden = !other;
            field.required = other;
            field.disabled = !other;
        }
        select.addEventListener('change', updateRecipient);
        updateRecipient();
    }
}
