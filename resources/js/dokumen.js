export function initializeDokumenForms() {
    const form = document.querySelector('[data-document-upload]');
    if (form) {
        const type = form.querySelector('[name="owner_type"]');
        const search = form.querySelector('[data-owner-search]');
        const select = form.querySelector('[name="owner_id"]');
        const button = form.querySelector('[data-owner-find]');
        const status = form.querySelector('[data-owner-status]');
        let controller;

        type.addEventListener('change', () => {
            controller?.abort();
            select.replaceChildren(new Option('Cari dan pilih pemilik', ''));
            status.textContent = '';
        });

        button.addEventListener('click', async () => {
            if (search.value.trim().length < 2) {
                status.textContent = 'Masukkan minimal 2 karakter nama atau nomor identitas.';
                return;
            }
            controller?.abort();
            controller = new AbortController();
            const selectedType = type.value;
            button.disabled = true;
            status.textContent = 'Mencari pemilik…';
            try {
                const url = new URL(form.dataset.ownerUrl, window.location.origin);
                url.search = new URLSearchParams({ owner_type: selectedType, search: search.value.trim() }).toString();
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal, cache: 'no-store' });
                if (!response.ok) throw new Error('Pencarian gagal');
                const data = await response.json();
                if (type.value !== selectedType) return;
                select.replaceChildren(new Option('Pilih pemilik', ''));
                data.owners.forEach((owner) => select.add(new Option(owner.label, String(owner.id))));
                status.textContent = data.owners.length ? 'Pilih pemilik dari hasil di bawah (maksimal 20). Perjelas kata pencarian jika belum ditemukan.' : 'Pemilik tidak ditemukan.';
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = 'Pencarian tidak berhasil. Periksa koneksi atau muat ulang halaman.';
            } finally {
                button.disabled = false;
            }
        });

        form.addEventListener('submit', () => {
            const submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Mengunggah… tunggu hingga selesai';
        });
    }

    document.querySelectorAll('[data-document-confirm]').forEach((confirmation) => {
        confirmation.addEventListener('submit', (event) => {
            event.preventDefault();
            window.showConfirmModal(confirmation.dataset.documentConfirm, () => confirmation.submit());
        });
    });
}
