import axios from 'axios';

const controllers = new WeakMap();

export function validateUploadFiles(files, accept, maxSizeBytes) {
    if (!files.length) return 'Pilih berkas terlebih dahulu.';
    const formats = accept.toLowerCase().split(',').map((value) => value.trim()).filter(Boolean);
    for (const file of files) {
        if (!file.size) return `Berkas ${file.name} kosong. Pilih berkas yang berisi data.`;
        if (file.size > maxSizeBytes) return `Ukuran ${file.name} melebihi batas yang diizinkan.`;
        if (formats.length && !formats.some((format) => {
            if (format.startsWith('.')) return file.name.toLowerCase().endsWith(format);
            if (format.endsWith('/*')) return file.type.toLowerCase().startsWith(format.slice(0, -1));
            return file.type.toLowerCase() === format;
        })) return `Format ${file.name} tidak didukung. Pilih format yang tercantum di bawah input.`;
    }
    return null;
}

export function uploadErrorMessage(error) {
    const status = error.response?.status;
    if (status === 422) {
        const errors = error.response.data?.errors;
        const messages = errors && typeof errors === 'object'
            ? Object.values(errors).flat().filter((value) => typeof value === 'string') : [];
        return messages.join(' ') || 'Periksa kembali isian dan berkas Anda.';
    }
    if (status === 401 || status === 419) return 'Sesi Anda berakhir. Masuk kembali sebelum mengunggah.';
    if (status === 403) return 'Anda tidak memiliki izin untuk mengunggah dokumen ini.';
    if (status === 413) return 'Berkas melebihi batas unggahan server. Pilih berkas yang lebih kecil.';
    if (status === 429) return 'Terlalu banyak permintaan. Tunggu sebentar sebelum mencoba kembali.';
    // Respons gagal tidak membuktikan bahwa server belum menyimpan berkas.
    return 'Unggahan belum dapat dikonfirmasi. Periksa daftar dokumen sebelum mencoba kembali agar tidak terjadi duplikasi.';
}

export class DocumentUploadModal {
    constructor(element, { http = axios, Modal = window.Modal } = {}) {
        this.element = element;
        this.http = http;
        this.busy = false;
        this.form = element.querySelector('[data-document-upload-form]');
        this.input = element.querySelector('[data-document-upload-file]');
        this.dropzone = element.querySelector('[data-document-upload-dropzone]');
        this.dragDepth = 0;
        this.fields = element.querySelector('[data-document-upload-fields]');
        this.submit = element.querySelector('[data-document-upload-submit]');
        this.submitLabel = this.submit.textContent;
        this.feedback = element.querySelector('[data-document-upload-feedback]');
        this.error = element.querySelector('[data-document-upload-error]');
        this.status = element.querySelector('[data-document-upload-status]');
        this.progress = element.querySelector('[data-document-upload-progress]');
        this.processing = element.querySelector('[data-document-upload-processing]');
        this.processingStarted = false;
        this.meter = element.querySelector('[data-document-upload-meter]');
        this.bar = element.querySelector('[data-document-upload-bar]');
        this.percentage = element.querySelector('[data-document-upload-percentage]');
        this.phase = element.querySelector('[data-document-upload-phase]');
        this.selection = element.querySelector('[data-document-upload-selection]');
        this.fileList = element.querySelector('[data-document-upload-file-list]');
        this.closeButtons = [...element.querySelectorAll('[data-document-upload-close]')];
        this.beforeUnload = (event) => { event.preventDefault(); event.returnValue = ''; };

        this.modal = new Modal(element, {
            placement: 'center',
            backdrop: 'static',
            closable: false,
            backdropClasses: 'bg-gray-900/50 dark:bg-gray-900/80 fixed inset-0 z-40',
            onShow: () => (this.form.querySelector('select, input:not([type="hidden"]), textarea') ?? this.input).focus(),
            onHide: () => this.opener?.focus(),
        });

        this.form.addEventListener('submit', (event) => { event.preventDefault(); this.upload(); });
        this.input.addEventListener('change', () => this.selectFiles());
        this.dropzone.addEventListener('dragenter', (event) => {
            if (this.busy || ![...(event.dataTransfer?.types ?? [])].includes('Files')) return;
            event.preventDefault();
            this.dragDepth++;
            this.dropzone.dataset.dragging = 'true';
        });
        this.dropzone.addEventListener('dragleave', () => {
            this.dragDepth = Math.max(0, this.dragDepth - 1);
            if (!this.dragDepth) this.dropzone.dataset.dragging = 'false';
        });
        this.dropzone.addEventListener('dragover', (event) => {
            event.preventDefault();
            if (event.dataTransfer) event.dataTransfer.dropEffect = this.busy ? 'none' : 'copy';
        });
        this.dropzone.addEventListener('drop', (event) => this.dropFiles(event));
        // Mencegah browser membuka berkas jika berkas dijatuhkan di luar dropzone, tetapi masih di dalam modal.
        element.addEventListener('dragover', (event) => event.preventDefault());
        element.addEventListener('drop', (event) => event.preventDefault());
        element.querySelector('[data-document-upload-clear]').addEventListener('click', () => {
            if (this.busy) return;
            this.input.value = '';
            this.selectFiles();
            this.input.focus();
        });
        this.closeButtons.forEach((button) => button.addEventListener('click', () => this.close()));
        element.addEventListener('keydown', (event) => this.onKeydown(event));
    }

    open(opener) {
        if (this.busy) return;
        this.dragDepth = 0;
        this.dropzone.dataset.dragging = 'false';
        this.opener = opener;
        this.modal.show();
    }

    close() {
        if (!this.busy) this.modal.hide();
    }

    onKeydown(event) {
        if (event.key === 'Escape') { event.preventDefault(); this.close(); }
        if (event.key !== 'Tab') return;
        const controls = [...this.element.querySelectorAll('button, input, select, textarea, a[href], [tabindex="0"]')]
            .filter((node) => !node.matches(':disabled') && node.getClientRects().length);
        const first = controls[0] ?? this.element;
        const last = controls.at(-1) ?? first;
        if (!controls.length || (event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
    }

    showError(message) {
        this.feedback.hidden = false;
        this.error.textContent = message;
        this.error.hidden = false;
        this.error.focus();
    }

    dropFiles(event) {
        event.preventDefault();
        this.dragDepth = 0;
        this.dropzone.dataset.dragging = 'false';
        if (this.busy) return;
        const transfer = event.dataTransfer;
        if ([...(transfer?.items ?? [])].some((item) => item.webkitGetAsEntry?.()?.isDirectory)) {
            this.showError('Pilih berkas, bukan folder.');
            return;
        }
        const files = [...(transfer?.files ?? [])];
        if (!this.input.multiple && files.length > 1) {
            this.showError('Formulir ini menerima satu berkas. Jatuhkan satu berkas saja.');
            return;
        }
        const error = validateUploadFiles(files, this.input.accept, Number(this.element.dataset.maxSizeBytes));
        if (error) { this.showError(error); return; }
        try {
            // Salin ke FileList input agar pemilih berkas dan drag-and-drop memakai alur validasi serta FormData yang sama.
            const selection = new DataTransfer();
            files.forEach((file) => selection.items.add(file));
            this.input.files = selection.files;
            this.input.dispatchEvent(new Event('change', { bubbles: true }));
        } catch {
            this.showError('Browser belum mendukung pemilihan melalui drag-and-drop. Klik area berkas untuk memilihnya.');
        }
    }

    selectFiles() {
        this.error.hidden = true;
        this.feedback.hidden = true;
        this.progress.hidden = true;
        this.status.textContent = '';
        this.fileList.replaceChildren();
        const files = [...this.input.files];
        this.selection.hidden = files.length === 0;
        files.forEach((file) => {
            const item = this.element.ownerDocument.createElement('li');
            const size = file.size >= 1024 * 1024 ? `${(file.size / 1024 / 1024).toFixed(1)} MB` : `${Math.ceil(file.size / 1024)} KB`;
            item.textContent = `${file.name} (${size})`;
            this.fileList.appendChild(item);
        });
        if (files.length) {
            const error = validateUploadFiles(files, this.input.accept, Number(this.element.dataset.maxSizeBytes));
            if (error) this.showError(error);
        }
    }

    setBusy(busy) {
        this.busy = busy;
        this.dragDepth = 0;
        this.dropzone.dataset.dragging = 'false';
        this.dropzone.setAttribute('aria-disabled', String(busy));
        this.fields.disabled = busy;
        this.submit.disabled = busy;
        this.closeButtons.forEach((button) => { button.disabled = busy; });
        this.form.setAttribute('aria-busy', String(busy));
        this.submit.textContent = busy ? 'Mengunggah…' : this.submitLabel;
        if (busy) window.addEventListener('beforeunload', this.beforeUnload);
        else window.removeEventListener('beforeunload', this.beforeUnload);
    }

    updateProgress({ loaded, total }) {
        if (!this.busy || this.processingStarted) return;
        if (!Number.isFinite(total) || total <= 0) {
            this.meter.removeAttribute('aria-valuenow');
            this.percentage.textContent = 'Mengirim…';
            return;
        }
        const percent = Math.min(100, Math.max(0, Math.floor(loaded * 100 / total)));
        if (percent === 100) {
            // Angka pengiriman selesai tidak boleh disajikan sebagai progres penyimpanan Google Drive.
            this.processingStarted = true;
            this.meter.hidden = true;
            this.meter.removeAttribute('aria-valuenow');
            this.percentage.textContent = 'Selesai';
            this.processing.hidden = false;
            this.submit.textContent = 'Menyimpan…';
            this.status.textContent = 'Pengiriman ke server selesai. Pemeriksaan dan penyimpanan masih berlangsung; tunggu konfirmasi.';
            return;
        }
        this.meter.setAttribute('aria-valuenow', String(percent));
        this.percentage.textContent = `${percent}%`;
        this.bar.style.width = `${percent}%`;
    }

    async upload() {
        if (this.busy || !this.form.reportValidity()) return;
        const error = validateUploadFiles([...this.input.files], this.input.accept, Number(this.element.dataset.maxSizeBytes));
        if (error) { this.showError(error); return; }
        const target = new URL(this.form.action, window.location.href);
        if (target.origin !== window.location.origin) { this.showError('Alamat unggahan harus berada di aplikasi ini.'); return; }

        // FormData harus dibuat sebelum fieldset dinonaktifkan agar isian dan token CSRF ikut terkirim.
        const payload = new FormData(this.form);
        this.setBusy(true);
        this.error.hidden = true;
        this.feedback.hidden = false;
        this.progress.hidden = false;
        this.processingStarted = false;
        this.processing.hidden = true;
        this.meter.hidden = false;
        this.phase.textContent = '1. Pengiriman ke server';
        this.status.textContent = 'Tunggu hingga proses selesai. Jangan tutup halaman ini.';
        this.updateProgress({ loaded: 0, total: 1 });

        let response;
        try {
            response = await this.http.post(target.href, payload, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                timeout: 180000,
                onUploadProgress: (progress) => this.updateProgress(progress),
            });
            if (![200, 201].includes(response.status) || !response.headers['content-type']?.includes('application/json') || !response.data || typeof response.data !== 'object' || Array.isArray(response.data)) {
                throw new Error('Upload response not confirmed');
            }
        } catch (error) {
            this.progress.hidden = true;
            this.status.textContent = '';
            this.setBusy(false);
            this.showError(uploadErrorMessage(error));
            return;
        }

        this.setBusy(false);
        this.form.reset();
        this.selectFiles();
        this.modal.hide();
        window.notif?.('Dokumen berhasil diunggah.', 'success');
        this.element.dispatchEvent(new CustomEvent('document-upload:success', { bubbles: true, detail: response.data }));
    }
}

export function initializeDocumentUploadModals(root = document) {
    if (typeof window.Modal !== 'function') return;
    const elements = [...root.querySelectorAll('[data-document-upload-modal]')];
    if (root.matches?.('[data-document-upload-modal]')) elements.unshift(root);
    elements.forEach((element) => {
        if (!controllers.has(element)) controllers.set(element, new DocumentUploadModal(element));
    });
}

export function openDocumentUploadModal(event) {
    const trigger = event.target.closest('[data-document-upload-open]');
    if (!trigger || trigger.matches(':disabled')) return;
    const element = document.getElementById(trigger.dataset.documentUploadOpen);
    if (!element) return;
    initializeDocumentUploadModals(element);
    event.preventDefault();
    controllers.get(element)?.open(trigger);
}
