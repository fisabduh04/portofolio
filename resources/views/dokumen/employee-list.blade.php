@php($available = $available ?? true)
<div class="space-y-5 text-heading" data-employee-document-listing>
    <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold">Dokumen pegawai</h2>
            <p class="mt-1 break-words text-sm text-body">{{ $pegawai->name }} @if($pegawai->nuptk)<span aria-hidden="true">·</span> NUPTK {{ $pegawai->nuptk }}@endif</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <x-btn color="light" text="Muat ulang" size="sm" data-employee-document-reload />
            <fieldset @disabled(!$available || !$connected) @if(!$available || !$connected) aria-describedby="employee-document-unavailable" @endif>
                <x-btn icon="plus" text="Tambah dokumen" size="sm" data-document-upload-open="employee-document-upload" aria-haspopup="dialog" aria-controls="employee-document-upload" />
            </fieldset>
        </div>
    </div>

    @if(!$available || !$connected)
        <div id="employee-document-unavailable" role="status" class="flex items-start gap-3 rounded-base border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800 dark:border-yellow-900 dark:bg-gray-900 dark:text-yellow-300">
            <svg class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            <div>
                <p class="font-medium">{{ !$available ? 'Fitur dokumen belum siap digunakan.' : 'Unggah dokumen belum tersedia.' }}</p>
                <p class="mt-1">{{ !$available ? 'Daftar dan unggahan tersedia setelah penyiapan fitur selesai.' : 'Penyimpanan Google Drive belum terhubung. Dokumen yang sudah tersimpan tetap ditampilkan.' }}</p>
            </div>
        </div>
    @endif

    <section id="employee-document-editor" data-employee-document-editor hidden class="rounded-base border border-default bg-neutral-secondary-soft p-4 md:p-5" aria-labelledby="employee-document-editor-title">
        <h3 id="employee-document-editor-title" class="mb-4 font-semibold">Ubah nama dokumen</h3>
        <form method="POST" action="{{ route('pegawai.dokumen.index', $pegawai) }}" data-employee-document-form class="space-y-4">
            @csrf
            @method('PUT')
            @include('dokumen.employee-document-fields', ['prefix' => 'employee-edit', 'names' => $names])
            <p class="text-xs text-body">Perubahan ini hanya memperbarui nama dokumen. Isi berkas tetap sama.</p>
            <div data-employee-document-errors role="alert" tabindex="-1" hidden class="rounded-base border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-800 dark:bg-gray-900 dark:text-red-300"></div>
            <div class="flex flex-wrap gap-2">
                <x-btn type="submit" text="Simpan perubahan" data-employee-document-submit />
                <x-btn color="light" text="Batal" data-employee-document-cancel />
            </div>
        </form>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-default">
        <div class="flex gap-4 text-sm font-medium" role="group" aria-label="Pilih daftar dokumen">
            <button type="button" data-employee-document-list="0" aria-pressed="{{ $trash ? 'false' : 'true' }}" class="border-b-2 px-1 pb-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ !$trash ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-body hover:border-gray-300 hover:text-heading' }}">Dokumen aktif</button>
            <button type="button" data-employee-document-list="1" aria-pressed="{{ $trash ? 'true' : 'false' }}" class="border-b-2 px-1 pb-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ $trash ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-body hover:border-gray-300 hover:text-heading' }}">Sampah</button>
        </div>
        @if($available)<span class="pb-3 text-xs text-body">{{ $documents->total() }} dokumen {{ $trash ? 'di sampah' : 'aktif' }}</span>@endif
    </div>

    <div class="relative overflow-x-auto rounded-base border border-default bg-neutral-primary-soft">
        <table class="w-full text-left text-sm text-body rtl:text-right">
            <caption class="sr-only">Daftar dokumen {{ $pegawai->name }}</caption>
            <thead class="border-b border-default bg-neutral-secondary-soft text-xs uppercase text-heading">
                <tr>
                    <th scope="col" class="px-4 py-3">Nama dokumen</th>
                    <th scope="col" class="px-4 py-3">Berkas</th>
                    <th scope="col" class="px-4 py-3">Tanggal</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $item)
                    <tr class="border-b border-default last:border-b-0 hover:bg-neutral-secondary-soft">
                        <th scope="row" class="min-w-32 px-4 py-4 font-medium text-heading">@if($item->status === 'ready' && !$trash)<button type="button" data-document-preview-name class="text-left hover:text-blue-600 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">{{ $item->judul }}</button>@else{{ $item->judul }}@endif</th>
                        <td class="px-4 py-4">
                            <p class="whitespace-nowrap">{{ strtoupper($item->extension) }} · {{ number_format($item->size_bytes / 1024, 1) }} KB</p>
                            <p class="mt-1 max-w-48 break-words text-xs">{{ $item->original_name }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4"><p>{{ $item->created_at->format('d/m/Y') }}</p><p class="mt-1 text-xs">{{ $item->uploader?->name }}</p></td>
                        <td class="px-4 py-4">
                            <x-document-status :document="$item" :trash="$trash" />
                        </td>
                        <td class="px-4 py-4">
                            <x-document-actions :document="$item" :employee="$pegawai" :trash="$trash" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center">
                        <svg class="mx-auto mb-3 h-8 w-8 text-gray-400" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10L13 3Zm0 0v7h7" /></svg>
                        <p class="font-medium text-heading">{{ !$available ? 'Daftar dokumen belum tersedia' : ($trash ? 'Sampah dokumen kosong' : 'Belum ada dokumen pegawai') }}</p>
                        <p class="mt-1 text-sm">{{ !$available ? 'Silakan muat ulang setelah penyiapan fitur selesai.' : ($trash ? 'Dokumen yang dihapus akan ditampilkan di sini.' : ($connected ? 'Klik Tambah dokumen untuk mengunggah berkas pertama.' : 'Unggahan dapat dilakukan setelah penyimpanan terhubung.')) }}</p>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($available && $documents->hasPages())<div data-employee-document-pagination>{{ $documents->links() }}</div>@endif
    <p class="text-xs text-body">{{ $trash ? 'Dokumen di sampah dapat dipulihkan dan belum dihapus permanen.' : 'Dokumen bersifat privat. Perubahan dokumen disimpan terpisah dari profil pegawai.' }}</p>
</div>
