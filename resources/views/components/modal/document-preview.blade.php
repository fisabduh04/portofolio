<div id="document-preview" data-document-preview tabindex="-1" aria-hidden="true" aria-labelledby="document-preview-title" class="fixed inset-0 z-[60] hidden h-dvh w-full overflow-hidden p-2 sm:p-4">
    <div class="relative flex h-full max-h-full w-full max-w-[96rem] flex-col overflow-hidden rounded-base border border-default bg-neutral-primary-soft shadow-lg">
        <header class="flex shrink-0 items-center justify-between gap-3 border-b border-default p-3 sm:px-5">
            <div class="min-w-0"><p class="text-xs text-body">Pratinjau dokumen</p><h2 id="document-preview-title" data-preview-heading class="truncate text-base font-semibold text-heading">Dokumen</h2></div>
            <div class="flex shrink-0 gap-1">
                <x-btn data-preview-fullscreen color="light" size="sm" aria-label="Layar penuh" title="Layar penuh"><svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5" /></svg></x-btn>
                <x-btn data-preview-close icon="x" color="light" size="sm" aria-label="Tutup pratinjau" title="Tutup pratinjau" />
            </div>
        </header>
        <div class="grid min-h-0 flex-1 grid-cols-1 overflow-y-auto lg:grid-cols-[minmax(0,1fr)_18rem] lg:overflow-hidden">
            <section class="flex min-h-[60dvh] min-w-0 flex-col bg-gray-100 lg:min-h-0 dark:bg-gray-900" aria-label="Penampil berkas">
                <div data-preview-image-tools hidden class="shrink-0 border-b border-default bg-neutral-primary-soft p-2">
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <x-btn data-preview-zoom-out color="light" size="sm" aria-label="Perkecil gambar" title="Perkecil"><svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M5 12h14" /></svg></x-btn>
                        <span data-preview-zoom class="min-w-12 text-center text-xs text-heading">100%</span>
                        <x-btn data-preview-zoom-in icon="plus" color="light" size="sm" aria-label="Perbesar gambar" title="Perbesar" />
                        <x-btn data-preview-fit text="Sesuaikan" color="light" size="sm" />
                        <x-btn data-preview-rotate color="light" size="sm" aria-label="Putar gambar 90 derajat" title="Putar gambar"><svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 11a9 9 0 1 1 3 8M3 4v7h7" /></svg></x-btn>
                    </div>
                </div>
                <div class="relative min-h-0 flex-1">
                    <div data-preview-loading class="absolute inset-0 p-6"><div class="flex h-full flex-col items-center justify-center gap-3 text-body"><svg class="h-6 w-6 animate-spin motion-reduce:animate-none" aria-hidden="true" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" /><path stroke="currentColor" stroke-linecap="round" stroke-width="3" d="M12 3a9 9 0 0 1 9 9" /></svg><p role="status">Memuat dokumen privat…</p></div></div>
                    <div data-preview-error hidden class="p-6 text-center"><p data-preview-error-message role="alert" class="mb-3 text-sm text-red-700 dark:text-red-300"></p><x-btn data-preview-retry text="Coba lagi" color="light" size="sm" /></div>
                    <iframe data-preview-pdf hidden title="Pratinjau PDF" class="h-full min-h-[55dvh] w-full border-0 lg:min-h-0" referrerpolicy="no-referrer"></iframe>
                    <div data-preview-image-area hidden class="h-full overflow-auto p-4"><div data-preview-image-canvas class="relative mx-auto"><img data-preview-image alt="Pratinjau dokumen" class="absolute left-1/2 top-1/2 max-w-none" draggable="false"></div></div>
                </div>
            </section>
            <aside class="border-t border-default bg-neutral-primary-soft p-4 lg:overflow-y-auto lg:border-l lg:border-t-0">
                <details open>
                    <summary class="cursor-pointer text-sm font-semibold text-heading">Informasi dokumen</summary>
                    <dl class="mt-4 space-y-4 text-sm">
                        @foreach(['owner' => 'Pemilik', 'identity' => 'Nomor identitas', 'file' => 'Nama berkas', 'type' => 'Format', 'size' => 'Ukuran', 'date' => 'Diunggah pada', 'uploader' => 'Pengunggah'] as $key => $label)
                            <div><dt class="text-xs text-body">{{ $label }}</dt><dd data-preview-info="{{ $key }}" class="mt-1 break-words font-medium text-heading">—</dd></div>
                        @endforeach
                    </dl>
                </details>
                <p class="mt-5 border-t border-default pt-3 text-xs text-body">Pratinjau hanya untuk meninjau berkas. Status siap dibuka tidak menyatakan data telah diverifikasi.</p>
            </aside>
        </div>
        <footer class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-default p-3 sm:px-5">
            <p class="text-xs text-body">PDF memakai kontrol pembaca bawaan browser.</p>
            <div class="flex flex-wrap gap-2"><x-btn href="#" data-preview-open-tab target="_blank" rel="noopener noreferrer" color="light" text="Buka di tab baru" size="sm" /><x-btn href="#" data-preview-download icon="import" text="Unduh" size="sm" /></div>
        </footer>
    </div>
</div>
