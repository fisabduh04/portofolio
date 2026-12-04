let instance;

export function localPreviewUrl(value, location = window.location) {
    const url = new URL(value, location.href);
    if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol)) throw new Error('Alamat pratinjau tidak valid.');
    return url.href;
}

export class DocumentPreview {
    constructor(element, { Modal = window.Modal, fetchFile = (...args) => window.fetch(...args), urls = URL } = {}) {
        this.element = element;
        this.fetchFile = fetchFile;
        this.urls = urls;
        this.get = (name) => element.querySelector(`[data-preview-${name}]`);
        this.modal = new Modal(element, {
            backdrop: 'static', closable: false, placement: 'center',
            backdropClasses: 'bg-gray-900/70 fixed inset-0 z-[55]',
            onShow: () => this.get('close').focus(),
            onHide: () => { this.clear(); this.opener?.focus(); },
        });
        this.get('close').addEventListener('click', () => this.close());
        this.get('retry').addEventListener('click', () => this.open(this.opener));
        this.get('zoom-in').addEventListener('click', () => this.zoom(0.25));
        this.get('zoom-out').addEventListener('click', () => this.zoom(-0.25));
        this.get('fit').addEventListener('click', () => this.fit());
        this.get('rotate').addEventListener('click', () => { this.rotation = (this.rotation + 90) % 360; this.paint(); });
        this.get('fullscreen').addEventListener('click', () => {
            const promise = document.fullscreenElement ? document.exitFullscreen?.() : element.requestFullscreen?.();
            promise?.catch(() => window.notif?.('Mode layar penuh tidak tersedia di browser ini.', 'error'));
        });
        element.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { event.preventDefault(); this.close(); }
            if (event.key !== 'Tab') return;
            const controls = [...element.querySelectorAll('button, a[href], iframe, summary')].filter((node) => !node.matches(':disabled') && node.getClientRects().length);
            const first = controls[0]; const last = controls.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        });
    }

    clear() {
        this.abort?.abort();
        this.abort = null;
        this.get('image').onload = null;
        this.get('image').onerror = null;
        this.get('pdf').removeAttribute('src');
        this.get('image').removeAttribute('src');
        this.get('open-tab').removeAttribute('href');
        this.get('download').removeAttribute('href');
        if (this.blobUrl) this.urls.revokeObjectURL(this.blobUrl);
        this.blobUrl = null;
    }

    close() {
        if (document.fullscreenElement === this.element) document.exitFullscreen?.().catch(() => {});
        this.modal.hide();
    }

    fail(message) {
        this.get('loading').hidden = true;
        this.get('pdf').hidden = true;
        this.get('image-area').hidden = true;
        this.get('image-tools').hidden = true;
        this.get('error').hidden = false;
        this.get('error-message').textContent = message;
    }

    async open(trigger) {
        this.clear();
        this.opener = trigger;
        this.abort = new AbortController();
        const current = this.abort;
        this.rotation = 0;
        this.scale = 1;
        this.get('heading').textContent = trigger.dataset.previewTitle;
        this.element.querySelectorAll('[data-preview-info]').forEach((node) => {
            const key = node.dataset.previewInfo;
            node.textContent = trigger.dataset['preview' + key[0].toUpperCase() + key.slice(1)] || '—';
        });
        ['pdf', 'image-area', 'image-tools', 'error'].forEach((name) => { this.get(name).hidden = true; });
        this.get('loading').hidden = false;
        this.modal.show();
        let timeout;
        try {
            const url = localPreviewUrl(trigger.dataset.documentPreviewUrl);
            const download = localPreviewUrl(trigger.dataset.previewDownload);
            this.get('open-tab').href = url;
            this.get('download').href = download;
            timeout = setTimeout(() => current.abort(), 60000);
            const response = await this.fetchFile(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/pdf,image/jpeg,image/png,image/webp,application/json' }, signal: current.signal });
            if (current !== this.abort || current.signal.aborted) return;
            if (!response.ok) {
                if ([401, 419].includes(response.status)) throw new Error('Sesi berakhir. Masuk kembali untuk membuka dokumen.');
                if (response.status === 403 || response.status === 404) throw new Error('Dokumen tidak tersedia atau Anda tidak memiliki izin.');
                throw new Error('Pratinjau belum dapat dimuat. Coba kembali atau gunakan tombol unduh.');
            }
            const mime = response.headers.get('Content-Type')?.split(';')[0].trim();
            if (!['application/pdf', 'image/jpeg', 'image/png', 'image/webp'].includes(mime)) throw new Error('Format ini tidak dapat ditampilkan. Periksa sesi login atau unduh berkasnya.');
            const blob = await response.blob();
            if (current !== this.abort || current.signal.aborted) return;
            this.blobUrl = this.urls.createObjectURL(blob);
            if (mime === 'application/pdf') {
                this.get('pdf').src = this.blobUrl;
                this.get('pdf').hidden = false;
                this.get('loading').hidden = true;
            } else {
                const image = this.get('image');
                image.onload = () => {
                    if (current !== this.abort || current.signal.aborted) return;
                    this.get('image-area').hidden = false;
                    this.get('image-tools').hidden = false;
                    this.get('loading').hidden = true;
                    this.fit();
                };
                image.onerror = () => this.fail('Gambar tidak dapat ditampilkan. Coba unduh untuk memeriksa berkas.');
                image.src = this.blobUrl;
            }
        } catch (error) {
            if (current !== this.abort) return;
            this.fail(current.signal.aborted ? 'Waktu pemuatan habis. Silakan coba lagi.' : error.message);
        } finally {
            clearTimeout(timeout);
        }
    }

    fit() {
        const image = this.get('image');
        const area = this.get('image-area');
        const rotated = this.rotation % 180 !== 0;
        this.scale = Math.min(1, Math.max(0.1, Math.min((area.clientWidth - 32) / (rotated ? image.naturalHeight : image.naturalWidth), (area.clientHeight - 32) / (rotated ? image.naturalWidth : image.naturalHeight))));
        this.paint();
    }

    zoom(delta) {
        this.scale = Math.min(4, Math.max(0.1, this.scale + delta));
        this.paint();
    }

    paint() {
        const image = this.get('image');
        const canvas = this.get('image-canvas');
        const width = image.naturalWidth * this.scale;
        const height = image.naturalHeight * this.scale;
        canvas.style.width = `${this.rotation % 180 ? height : width}px`;
        canvas.style.height = `${this.rotation % 180 ? width : height}px`;
        image.style.width = `${width}px`;
        image.style.height = `${height}px`;
        image.style.transform = `translate(-50%, -50%) rotate(${this.rotation}deg)`;
        this.get('zoom').textContent = `${Math.round(this.scale * 100)}%`;
    }
}

export function openDocumentPreview(event) {
    const clicked = event.target.closest('[data-document-preview-url], [data-document-preview-name]');
    if (!clicked) return;
    const trigger = clicked.matches('[data-document-preview-url]') ? clicked : clicked.closest('tr')?.querySelector('[data-document-preview-url]');
    const element = document.querySelector('[data-document-preview]');
    if (!trigger || !element || typeof window.Modal !== 'function') return;
    event.preventDefault();
    instance ??= new DocumentPreview(element);
    instance.open(trigger);
}
