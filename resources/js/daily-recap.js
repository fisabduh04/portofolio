export function dailyRecapPhotos(payload) {
    try {
        const photos = typeof payload === 'string' ? JSON.parse(payload) : payload;
        if (!Array.isArray(photos)) return [];
        return photos.filter(path => typeof path === 'string'
            && /^[a-zA-Z0-9_./-]+\.(?:jpe?g|png|webp)$/i.test(path)
            && !path.startsWith('/') && !path.split('/').some(part => !part || part === '..' || part === '.'));
    } catch {
        return [];
    }
}

export function initializeDailyRecap(documentRoot = document) {
    const dialog = documentRoot.querySelector('#daily-recap-session-dialog');
    if (!dialog || dialog.dataset.initialized) return;
    dialog.dataset.initialized = '1';
    const photos = dialog.querySelector('[data-daily-session-photos]');
    const empty = dialog.querySelector('[data-daily-session-empty]');
    dialog.querySelector('[data-daily-session-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        dialog.classList.add('hidden');
        photos.replaceChildren();
    });
    documentRoot.addEventListener('click', event => {
        const trigger = event.target.closest?.('[data-recap-session]');
        if (!trigger) return;
        let session;
        try { session = JSON.parse(trigger.dataset.recapSession); } catch { return; }
        if (!Array.isArray(session) || session.length !== 6) return;
        event.preventDefault();
        ['mapel', 'guru', 'jam', 'status', 'catatan'].forEach((field, index) => {
            const value = session[index];
            dialog.querySelector(`[data-session-field="${field}"]`).textContent =
                (typeof value === 'string' || typeof value === 'number') && String(value).trim() ? String(value) : '-';
        });
        const paths = dailyRecapPhotos(session[5]);
        photos.replaceChildren();
        for (const path of paths) {
            const link = documentRoot.createElement('a');
            const image = documentRoot.createElement('img');
            link.href = `${dialog.dataset.storageUrl.replace(/\/$/, '')}/${path}`;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'block rounded-lg focus-visible:outline-2 focus-visible:outline-blue-600';
            image.src = link.href;
            image.alt = 'Dokumentasi sesi presensi';
            image.loading = 'lazy';
            image.className = 'h-auto w-full rounded-lg object-contain';
            link.append(image);
            photos.append(link);
        }
        empty.hidden = paths.length > 0;
        dialog.classList.remove('hidden');
        dialog.showModal();
    });
}
