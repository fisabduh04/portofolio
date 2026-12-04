@props([
    'id',
    'action',
    'title' => 'Unggah dokumen',
    'description' => 'Pilih berkas yang ingin Anda simpan.',
    'triggerText' => 'Tambah dokumen',
    'submitText' => 'Unggah dokumen',
    'accept' => '.pdf,.jpg,.jpeg,.png,.webp',
    'maxSizeMb' => 5,
    'fileName' => 'file',
    'multiple' => false,
    'showTrigger' => true,
])

@if($showTrigger)
    <x-btn icon="plus" :text="$triggerText" data-document-upload-open="{{ $id }}" aria-haspopup="dialog" aria-controls="{{ $id }}" />
@endif

<div id="{{ $id }}" tabindex="-1" aria-hidden="true" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-description"
    data-document-upload-modal data-max-size-bytes="{{ (int) ($maxSizeMb * 1024 * 1024) }}"
    {{ $attributes->class(['fixed inset-0 z-50 hidden h-[calc(100%-1rem)] max-h-full w-full overflow-x-hidden overflow-y-auto p-4 md:inset-0']) }}>
    <div class="relative max-h-full w-full max-w-lg">
        <div class="relative rounded-base border border-default bg-neutral-primary-soft shadow-sm">
            <div class="flex items-start justify-between gap-4 border-b border-default p-4 md:p-5">
                <div class="min-w-0">
                    <h3 id="{{ $id }}-title" class="text-lg font-semibold text-heading">{{ $title }}</h3>
                    <p id="{{ $id }}-description" class="mt-1 text-sm text-body">{{ $description }}</p>
                </div>
                <button type="button" data-document-upload-close class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-200 disabled:cursor-not-allowed disabled:opacity-50 dark:hover:bg-gray-700 dark:hover:text-white dark:focus:ring-gray-700">
                    <svg class="h-3 w-3" aria-hidden="true" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                    <span class="sr-only">Tutup unggahan dokumen</span>
                </button>
            </div>

            <form action="{{ $action }}" method="POST" enctype="multipart/form-data" data-document-upload-form>
                @csrf
                <fieldset data-document-upload-fields class="space-y-4 p-4 md:p-5">
                    {{ $slot }}

                    <div>
                        <p class="mb-2 text-sm font-medium text-heading">Berkas <span aria-hidden="true" class="text-red-600">*</span></p>
                        <label for="{{ $id }}-file" data-document-upload-dropzone data-dragging="false" class="block w-full cursor-pointer rounded-base border-2 border-dashed border-default-strong bg-neutral-secondary-medium px-4 py-6 text-center transition-colors hover:bg-neutral-tertiary-medium focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-300 aria-disabled:cursor-not-allowed aria-disabled:opacity-50 data-[dragging=true]:border-blue-500 data-[dragging=true]:bg-blue-50 dark:data-[dragging=true]:bg-gray-800">
                            <svg class="mx-auto mb-3 h-8 w-8 text-body" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" d="M8 17H6a4 4 0 0 1-1-7.87A6 6 0 0 1 17 7a5 5 0 0 1 1 9.9M12 21V10m0 0-4 4m4-4 4 4" /></svg>
                            <span class="block text-sm font-medium text-heading">{{ $multiple ? 'Seret berkas ke sini' : 'Seret satu berkas ke sini' }}</span>
                            <span class="mt-1 block text-xs text-body">atau klik untuk memilih berkas</span>
                            <input id="{{ $id }}-file" name="{{ $multiple && !str_ends_with($fileName, '[]') ? $fileName.'[]' : $fileName }}" type="file" accept="{{ $accept }}" @if($multiple) multiple @endif required
                                data-document-upload-file aria-label="{{ $multiple ? 'Pilih berkas untuk diunggah' : 'Pilih satu berkas untuk diunggah' }}" aria-describedby="{{ $id }}-file-help" class="sr-only">
                        </label>
                        <p id="{{ $id }}-file-help" class="mt-2 text-xs text-body">{{ strtoupper(str_replace(['.', ','], ['', ', '], $accept)) }}. Maksimal {{ $maxSizeMb }} MB per berkas.</p>
                    </div>

                    <div data-document-upload-selection hidden class="rounded-base border border-default bg-neutral-secondary-soft p-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-body">Berkas dipilih</p>
                                <ul data-document-upload-file-list class="mt-1 space-y-1 break-words text-sm text-heading"></ul>
                            </div>
                            <button type="button" data-document-upload-clear aria-label="Hapus pilihan berkas" title="Hapus pilihan berkas" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-red-700 hover:bg-red-50 focus:outline-none focus:ring-4 focus:ring-red-100 dark:text-red-400 dark:hover:bg-gray-700">
                                <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" /></svg>
                                <span class="sr-only">Hapus pilihan berkas</span>
                            </button>
                        </div>
                    </div>
                </fieldset>

                <div data-document-upload-feedback class="space-y-3 px-4 pb-4 md:px-5 md:pb-5" hidden>
                    <div data-document-upload-error role="alert" tabindex="-1" hidden class="rounded-base border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-800 dark:bg-gray-900 dark:text-red-300"></div>
                    <div data-document-upload-progress hidden>
                        <div class="mb-2 flex items-center justify-between gap-3 text-sm font-medium text-heading">
                            <span data-document-upload-phase>1. Pengiriman ke server</span>
                            <span data-document-upload-percentage>0%</span>
                        </div>
                        <div data-document-upload-meter role="progressbar" aria-label="Pengiriman berkas ke server" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" class="h-2 w-full overflow-hidden rounded-full bg-neutral-quaternary">
                            <div data-document-upload-bar class="h-2 rounded-full bg-blue-600 transition-[width] duration-150 motion-reduce:transition-none" style="width: 0%"></div>
                        </div>
                        <div data-document-upload-processing hidden class="rounded-base border border-default bg-neutral-secondary-soft p-3">
                            <p class="text-sm font-medium text-heading">2. Memeriksa dan menyimpan dokumen</p>
                            <div role="progressbar" aria-label="Pemeriksaan dan penyimpanan dokumen sedang berlangsung" class="mt-3 h-2 w-full overflow-hidden rounded-full bg-neutral-quaternary">
                                <div class="h-2 w-1/3 animate-pulse rounded-full bg-blue-600 motion-reduce:animate-none"></div>
                            </div>
                            <p class="mt-2 text-xs text-body">Berkas sudah dikirim. Penyimpanan belum dikonfirmasi selesai.</p>
                        </div>
                    </div>
                    <p data-document-upload-status role="status" aria-live="polite" class="text-xs text-body"></p>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-default p-4 md:p-5">
                    <x-btn color="light" text="Batal" data-document-upload-close />
                    <x-btn type="submit" :text="$submitText" data-document-upload-submit />
                </div>
            </form>
        </div>
    </div>
</div>
