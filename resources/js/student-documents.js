export function initializeStudentDocuments() {
    const layout = document.querySelector('[data-student-profile-layout]');
    if (!layout) return;
    const tabs = [...layout.querySelectorAll('#myTab [role="tab"]:not(:disabled)')];
    if (!tabs.length) return;
    const panels = [...layout.querySelectorAll('#myTabContent > [role="tabpanel"]')];
    const root = layout.querySelector('[data-student-documents]');
    let loaded = false;
    let busy = false;
    let currentUrl = root?.dataset.indexUrl;

    function activate(tab, focus = false) {
        tabs.forEach((item) => {
            const active = item === tab;
            item.setAttribute('aria-selected', String(active));
            item.tabIndex = active ? 0 : -1;
            ['text-blue-600', 'border-blue-600', 'dark:text-blue-500', 'dark:border-blue-500'].forEach((name) => item.classList.toggle(name, active));
            item.classList.toggle('border-transparent', !active);
        });
        panels.forEach((panel) => panel.classList.toggle('hidden', `#${panel.id}` !== tab.dataset.tabsTarget));
        layout.querySelectorAll('[data-student-profile-actions]').forEach((actions) => {
            actions.style.display = tab.id === 'student-documents-tab' ? 'none' : '';
        });
        if (focus) tab.focus();
        if (tab.id === 'student-documents-tab' && root && !loaded) load(currentUrl);
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(tab));
        tab.addEventListener('keydown', (event) => {
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next !== undefined) { event.preventDefault(); activate(tabs[next], true); }
        });
    });
    if (!root) { activate(tabs[0]); return; }
    const status = root.querySelector('[data-student-documents-status]');
    const content = root.querySelector('[data-student-documents-content]');
    const retry = root.querySelector('[data-student-documents-retry]');

    async function responseJson(response) {
        if (!response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Sesi atau koneksi terputus. Periksa login Anda sebelum mencoba lagi.');
        const data = await response.json();
        if (!response.ok) {
            const messages = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
            throw new Error(messages || 'Permintaan tidak berhasil. Silakan coba lagi.');
        }
        return data;
    }

    async function load(url) {
        if (busy) return;
        busy = true;
        status.textContent = 'Memuat daftar dokumen…';
        retry.hidden = true;
        root.setAttribute('aria-busy', 'true');
        try {
            const data = await responseJson(await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' }));
            content.innerHTML = data.html;
            loaded = true;
            currentUrl = url;
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message;
            retry.hidden = false;
        } finally {
            busy = false;
            root.removeAttribute('aria-busy');
        }
    }

    retry.addEventListener('click', () => load(currentUrl));

    function otherName(form) {
        const other = form.elements.jenis_dokumen.value === 'lainnya';
        form.querySelector('[data-student-document-other]').hidden = !other;
        form.elements.judul_lainnya.disabled = !other;
        form.elements.judul_lainnya.required = other;
    }

    function openEditor(button = null) {
        const panel = content.querySelector('[data-student-document-editor]');
        const form = panel.querySelector('form');
        const editing = Boolean(button);
        form.reset();
        form.action = editing ? button.dataset.updateUrl : form.dataset.storeUrl;
        form.elements._method.value = editing ? 'PUT' : 'POST';
        form.elements.file.disabled = editing;
        form.elements.file.required = !editing;
        form.querySelector('[data-student-document-file]').hidden = editing;
        form.querySelector('[data-student-document-edit-help]').hidden = !editing;
        form.querySelector('[data-student-document-errors]').hidden = true;
        content.querySelector('[data-student-document-editor-title]').textContent = editing ? 'Ubah nama dokumen' : 'Tambah dokumen';
        form.querySelector('[data-student-document-submit]').textContent = editing ? 'Simpan perubahan' : 'Unggah dokumen';
        if (editing) {
            const option = [...form.elements.jenis_dokumen.options].find((item) => item.value !== 'lainnya' && item.dataset.documentLabel === button.dataset.documentTitle);
            form.elements.jenis_dokumen.value = option?.value ?? 'lainnya';
            if (!option) form.elements.judul_lainnya.value = button.dataset.documentTitle;
        }
        otherName(form);
        panel.hidden = false;
        content.querySelector('[data-student-document-add]').setAttribute('aria-expanded', 'true');
        form.elements.jenis_dokumen.focus();
        panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function closeEditor() {
        if (busy) return;
        content.querySelector('[data-student-document-editor]').hidden = true;
        const add = content.querySelector('[data-student-document-add]');
        add.setAttribute('aria-expanded', 'false');
        add.focus();
    }

    root.addEventListener('click', (event) => {
        if (busy) return;
        if (event.target.closest('[data-student-document-add]')) openEditor();
        const edit = event.target.closest('[data-student-document-edit]');
        if (edit) openEditor(edit);
        if (event.target.closest('[data-student-document-cancel]')) closeEditor();
        if (event.target.closest('[data-student-document-reload]')) load(currentUrl);
        const listing = event.target.closest('[data-student-document-list]');
        if (listing) {
            const url = new URL(root.dataset.indexUrl, window.location.origin);
            url.searchParams.set('trash', listing.dataset.studentDocumentList);
            load(url);
        }
        const page = event.target.closest('[data-student-document-pagination] a[href]');
        if (page) { event.preventDefault(); load(page.href); }
    });
    root.addEventListener('change', (event) => {
        if (event.target.matches('[data-student-document-name]')) otherName(event.target.form);
    });
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && content.querySelector('[data-student-document-editor]:not([hidden])')) closeEditor();
    });

    async function save(form) {
        if (busy) return;
        busy = true;
        root.setAttribute('aria-busy', 'true');
        const submit = form.querySelector('[type="submit"]');
        const label = submit.textContent;
        submit.disabled = true;
        submit.textContent = form.hasAttribute('data-student-document-form') && form.elements._method.value === 'POST' ? 'Mengunggah…' : 'Menyimpan…';
        status.textContent = submit.textContent;
        const errors = form.querySelector('[data-student-document-errors]');
        if (errors) errors.hidden = true;
        try {
            const data = await responseJson(await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' }));
            content.innerHTML = data.html;
            currentUrl = root.dataset.indexUrl;
            status.textContent = data.message || 'Perubahan tersimpan.';
            window.notif?.(data.message || 'Perubahan tersimpan.', 'success');
        } catch (error) {
            status.textContent = error.message;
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
        if (!form.matches('[data-student-document-form], [data-student-document-action]')) return;
        event.preventDefault();
        if (busy) return;
        if (form.dataset.confirm) window.showConfirmModal(form.dataset.confirm, () => save(form));
        else save(form);
    });

    const requested = new URLSearchParams(window.location.search).get('tab') === 'dokumen';
    activate(tabs.find((tab) => requested && tab.id === 'student-documents-tab') ?? tabs[0]);
}
