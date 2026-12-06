const initializedLayouts = new WeakSet();

export async function studentDocumentResponse(response) {
    if (response.status >= 500) throw new Error('Dokumen belum dapat dimuat. Silakan coba lagi atau hubungi administrator.');
    if (response.status === 401 || response.status === 419) throw new Error('Sesi Anda berakhir. Masuk kembali untuk melanjutkan.');
    if (response.status === 403) throw new Error('Anda tidak memiliki izin untuk mengelola dokumen ini.');
    if (!response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Sesi atau koneksi terputus. Periksa login Anda sebelum mencoba lagi.');
    const data = await response.json();
    if (!response.ok) {
        const messages = response.status === 422 && data.errors ? Object.values(data.errors).flat().filter((value) => typeof value === 'string').join(' ') : null;
        throw new Error(messages || 'Permintaan tidak berhasil. Silakan coba lagi.');
    }
    if (typeof data.html !== 'string') throw new Error('Daftar dokumen belum dapat ditampilkan. Silakan muat ulang.');
    return data;
}

export function syncStudentDocumentName(form, context = 'student') {
    const other = form.elements.jenis_dokumen.value === 'lainnya';
    form.querySelector(`[data-${context}-document-other]`).hidden = !other;
    form.elements.judul_lainnya.disabled = !other;
    form.elements.judul_lainnya.required = other;
}

export function initializeStudentDocuments() {
    initializeOwnerDocuments();
}

export function initializeEmployeeDocuments() {
    initializeOwnerDocuments({ context: 'employee', tabListId: 'pegawaiTab', defaultPanel: 'profil' });
}

// Kedua halaman memakai alur dokumen yang sama, dengan selector terpisah agar tidak saling memengaruhi.
function initializeOwnerDocuments({ context = 'student', tabListId = 'myTab', defaultPanel = 'profile' } = {}) {
    const layout = document.querySelector(`[data-${context}-profile-layout]`);
    if (!layout || initializedLayouts.has(layout)) return;
    const tabs = [...layout.querySelectorAll(`#${tabListId} [role="tab"]:not(:disabled)`)];
    if (!tabs.length) return;
    initializedLayouts.add(layout);
    const panels = [...layout.querySelectorAll('#myTabContent > [role="tabpanel"]')];
    const root = layout.querySelector(`[data-${context}-documents]`);
    let loaded = false;
    let busy = false;
    let currentUrl = root?.dataset.indexUrl;

    function activate(tab, focus = false, remember = false) {
        tabs.forEach((item) => {
            const active = item === tab;
            item.setAttribute('aria-selected', String(active));
            item.tabIndex = active ? 0 : -1;
            ['text-blue-600', 'border-blue-600', 'dark:text-blue-500', 'dark:border-blue-500'].forEach((name) => item.classList.toggle(name, active));
            item.classList.toggle('border-transparent', !active);
        });
        panels.forEach((panel) => panel.classList.toggle('hidden', `#${panel.id}` !== tab.dataset.tabsTarget));
        layout.querySelectorAll(`[data-${context}-profile-actions]`).forEach((actions) => {
            actions.style.display = tab.id === `${context}-documents-tab` ? 'none' : '';
        });
        if (remember) {
            const url = new URL(window.location.href);
            const name = tab.id === `${context}-documents-tab` ? 'dokumen' : tab.dataset.tabsTarget.slice(1);
            if (name === defaultPanel) url.searchParams.delete('tab');
            else url.searchParams.set('tab', name);
            if (url.href !== window.location.href) window.history.replaceState(window.history.state, '', url);
        }
        if (focus) tab.focus();
        if (tab.id === `${context}-documents-tab` && root && !loaded) load(currentUrl);
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(tab, false, true));
        tab.addEventListener('keydown', (event) => {
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next !== undefined) { event.preventDefault(); activate(tabs[next], true, true); }
        });
    });
    if (!root) { activate(tabs[0]); return; }
    const status = root.querySelector(`[data-${context}-documents-status]`);
    const content = root.querySelector(`[data-${context}-documents-content]`);
    const retry = root.querySelector(`[data-${context}-documents-retry]`);

    const uploadModal = layout.querySelector(`[data-${context}-document-upload]`);
    const uploadForm = uploadModal?.querySelector('[data-document-upload-form]');
    let editorTrigger = null;

    function setStatus(message = '') {
        status.textContent = message;
        status.hidden = !message;
    }

    function renderListing(data) {
        content.innerHTML = data.html;
        loaded = true;
        setStatus();
        retry.hidden = true;
    }

    if (uploadForm) {
        syncStudentDocumentName(uploadForm, context);
        uploadForm.addEventListener('change', (event) => {
            if (event.target.matches(`[data-${context}-document-name]`)) syncStudentDocumentName(uploadForm, context);
        });
        uploadModal.addEventListener('document-upload:success', (event) => {
            syncStudentDocumentName(uploadForm, context);
            currentUrl = root.dataset.indexUrl;
            if (typeof event.detail.html === 'string') renderListing(event.detail);
            else load(currentUrl);
            content.querySelector('[data-document-upload-open]')?.focus();
        });
    }

    async function load(url) {
        if (busy) return;
        busy = true;
        setStatus('Memuat daftar dokumen…');
        retry.hidden = true;
        root.setAttribute('aria-busy', 'true');
        try {
            const data = await studentDocumentResponse(await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' }));
            renderListing(data);
            currentUrl = url;
        } catch (error) {
            setStatus(error.message);
            retry.hidden = false;
        } finally {
            busy = false;
            root.removeAttribute('aria-busy');
        }
    }

    retry.addEventListener('click', () => load(currentUrl));

    function openEditor(button) {
        const panel = content.querySelector(`[data-${context}-document-editor]`);
        const form = panel.querySelector('form');
        form.reset();
        form.action = button.dataset.updateUrl;
        form.querySelector(`[data-${context}-document-errors]`).hidden = true;
        const option = [...form.elements.jenis_dokumen.options].find((item) => item.value !== 'lainnya' && item.textContent.trim() === button.dataset.documentTitle);
        form.elements.jenis_dokumen.value = option?.value ?? 'lainnya';
        if (!option) form.elements.judul_lainnya.value = button.dataset.documentTitle;
        syncStudentDocumentName(form, context);
        panel.hidden = false;
        editorTrigger?.setAttribute('aria-expanded', 'false');
        editorTrigger = button;
        button.setAttribute('aria-expanded', 'true');
        form.elements.jenis_dokumen.focus();
        panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function closeEditor() {
        if (busy) return;
        content.querySelector(`[data-${context}-document-editor]`).hidden = true;
        editorTrigger?.setAttribute('aria-expanded', 'false');
        editorTrigger?.focus();
        setStatus();
    }

    root.addEventListener('click', (event) => {
        if (busy) { event.preventDefault(); event.stopPropagation(); return; }
        const navigation = event.target.closest(`[data-document-upload-open], [data-${context}-document-reload], [data-${context}-document-list], [data-${context}-document-pagination] a[href]`);
        if (navigation && content.querySelector(`[data-${context}-document-editor]:not([hidden])`)) {
            event.preventDefault();
            event.stopPropagation();
            setStatus('Simpan atau batalkan perubahan nama dokumen terlebih dahulu.');
            return;
        }
        const edit = event.target.closest(`[data-${context}-document-edit]`);
        if (edit) openEditor(edit);
        if (event.target.closest(`[data-${context}-document-cancel]`)) closeEditor();
        if (event.target.closest(`[data-${context}-document-reload]`)) load(currentUrl);
        const listing = event.target.closest(`[data-${context}-document-list]`);
        if (listing) {
            const url = new URL(root.dataset.indexUrl, window.location.origin);
            url.searchParams.set('trash', listing.dataset[context + 'DocumentList']);
            load(url);
        }
        const page = event.target.closest(`[data-${context}-document-pagination] a[href]`);
        if (page) { event.preventDefault(); load(page.href); }
    });
    root.addEventListener('change', (event) => {
        if (event.target.matches(`[data-${context}-document-name]`)) syncStudentDocumentName(event.target.form, context);
    });
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && content.querySelector(`[data-${context}-document-editor]:not([hidden])`)) closeEditor();
    });

    async function save(form) {
        if (busy || !form.reportValidity()) return;
        busy = true;
        root.setAttribute('aria-busy', 'true');
        const submit = form.querySelector('[type="submit"]');
        const label = submit.textContent;
        submit.disabled = true;
        submit.textContent = 'Menyimpan…';
        setStatus(submit.textContent);
        const errors = form.querySelector(`[data-${context}-document-errors]`);
        if (errors) errors.hidden = true;
        try {
            const data = await studentDocumentResponse(await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' }));
            renderListing(data);
            currentUrl = root.dataset.indexUrl;
            if (form.hasAttribute('data-permanent-delete')) {
                const trashUrl = new URL(currentUrl, window.location.href);
                trashUrl.searchParams.set('trash', '1');
                currentUrl = trashUrl.href;
            }
            window.notif?.('Perubahan dokumen tersimpan.', 'success');
        } catch (error) {
            setStatus(error.message);
            if (errors) { errors.textContent = error.message; errors.hidden = false; errors.tabIndex = -1; errors.focus(); }
            submit.disabled = false;
            submit.textContent = label;
        } finally {
            busy = false;
            root.removeAttribute('aria-busy');
        }
    }

    root.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches(`[data-${context}-document-form], [data-${context}-document-action]`)) return;
        event.preventDefault();
        if (busy) return;
        if (form.dataset.confirm) window.showConfirmModal(form.dataset.confirm, () => save(form));
        else save(form);
    });

    const requested = new URLSearchParams(window.location.search).get('tab');
    activate(tabs.find((tab) => requested === (tab.id === `${context}-documents-tab` ? 'dokumen' : tab.dataset.tabsTarget.slice(1))) ?? tabs[0]);
}
