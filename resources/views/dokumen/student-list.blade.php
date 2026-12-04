@php($available = $available ?? true)
<div class="space-y-5 text-heading" data-student-document-listing>
    <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold">Dokumen siswa</h2>
            <p class="mt-1 break-words text-sm text-body">{{ $siswa->nama }} @if($siswa->nipd)<span aria-hidden="true">·</span> NIPD {{ $siswa->nipd }}@endif</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <x-btn color="light" text="Muat ulang" size="sm" data-student-document-reload />
            <fieldset @disabled(!$available || !$connected) @if(!$available || !$connected) aria-describedby="student-document-unavailable" @endif>
                <x-btn icon="plus" text="Tambah dokumen" size="sm" data-document-upload-open="student-document-upload" aria-haspopup="dialog" aria-controls="student-document-upload" />
            </fieldset>
        </div>
    </div>

    @if(!$available || !$connected)
        <div id="student-document-unavailable" role="status" class="flex items-start gap-3 rounded-base border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800 dark:border-yellow-900 dark:bg-gray-900 dark:text-yellow-300">
            <svg class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            <div>
                <p class="font-medium">{{ !$available ? 'Fitur dokumen belum siap digunakan.' : 'Unggah dokumen belum tersedia.' }}</p>
                <p class="mt-1">{{ !$available ? 'Daftar dan unggahan tersedia setelah penyiapan fitur selesai.' : 'Penyimpanan Google Drive belum terhubung. Dokumen yang sudah tersimpan tetap ditampilkan.' }}</p>
            </div>
        </div>
    @endif

    <section id="student-document-editor" data-student-document-editor hidden class="rounded-base border border-default bg-neutral-secondary-soft p-4 md:p-5" aria-labelledby="student-document-editor-title">
        <h3 id="student-document-editor-title" class="mb-4 font-semibold">Ubah nama dokumen</h3>
        <form method="POST" action="{{ route('siswa.dokumen.index', $siswa) }}" data-student-document-form class="space-y-4">
            @csrf
            @method('PUT')
            @include('dokumen.student-document-fields', ['prefix' => 'student-edit', 'names' => $names])
            <p class="text-xs text-body">Perubahan ini hanya memperbarui nama dokumen. Isi berkas tetap sama.</p>
            <div data-student-document-errors role="alert" tabindex="-1" hidden class="rounded-base border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-800 dark:bg-gray-900 dark:text-red-300"></div>
            <div class="flex flex-wrap gap-2">
                <x-btn type="submit" text="Simpan perubahan" data-student-document-submit />
                <x-btn color="light" text="Batal" data-student-document-cancel />
            </div>
        </form>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-default">
        <div class="flex gap-4 text-sm font-medium" role="group" aria-label="Pilih daftar dokumen">
            <button type="button" data-student-document-list="0" aria-pressed="{{ $trash ? 'false' : 'true' }}" class="border-b-2 px-1 pb-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ !$trash ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-body hover:border-gray-300 hover:text-heading' }}">Dokumen aktif</button>
            <button type="button" data-student-document-list="1" aria-pressed="{{ $trash ? 'true' : 'false' }}" class="border-b-2 px-1 pb-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ $trash ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-body hover:border-gray-300 hover:text-heading' }}">Sampah</button>
        </div>
        @if($available)<span class="pb-3 text-xs text-body">{{ $documents->total() }} dokumen {{ $trash ? 'di sampah' : 'aktif' }}</span>@endif
    </div>

    <div class="relative overflow-x-auto rounded-base border border-default bg-neutral-primary-soft">
        <table class="w-full text-left text-sm text-body rtl:text-right">
            <caption class="sr-only">Daftar dokumen {{ $siswa->nama }}</caption>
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
                        <th scope="row" class="min-w-40 px-4 py-4 font-medium text-heading">{{ $item->judul }}</th>
                        <td class="px-4 py-4">
                            <p class="whitespace-nowrap">{{ strtoupper($item->extension) }} · {{ number_format($item->size_bytes / 1024, 1) }} KB</p>
                            <p class="mt-1 max-w-48 break-words text-xs">{{ $item->original_name }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4"><p>{{ $item->created_at->format('d/m/Y') }}</p><p class="mt-1 text-xs">{{ $item->uploader?->name }}</p></td>
                        <td class="px-4 py-4">
                            <span class="inline-flex whitespace-nowrap rounded px-2 py-1 text-xs font-medium {{ $item->status === 'ready' && !$trash ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' }}">{{ $trash ? 'Di sampah' : match($item->status) { 'ready' => 'Siap', 'failed' => 'Perlu diperiksa', default => 'Belum selesai' } }}</span>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex flex-nowrap items-center gap-1">
                                @if($trash)
                                    <form method="POST" action="{{ route('siswa.dokumen.restore', ['siswa' => $siswa, 'document' => $item]) }}" data-student-document-action data-confirm="Pulihkan dokumen ini ke daftar aktif?">
                                        @csrf
                                        <x-btn type="submit" text="Pulihkan" variant="ghost" size="sm" />
                                    </form>
                                @else
                                    @if($item->status === 'ready')
                                        <x-btn :href="route('siswa.dokumen.download', ['siswa' => $siswa, 'document' => $item])" text="Unduh" variant="ghost" size="sm" />
                                        <x-btn text="Ubah" variant="ghost" size="sm" data-student-document-edit data-document-title="{{ $item->judul }}" data-update-url="{{ route('siswa.dokumen.update', ['siswa' => $siswa, 'document' => $item]) }}" aria-controls="student-document-editor" aria-expanded="false" />
                                    @else
                                        <form method="POST" action="{{ route('siswa.dokumen.recover', ['siswa' => $siswa, 'document' => $item]) }}" data-student-document-action>
                                            @csrf
                                            <x-btn type="submit" text="Periksa ulang" variant="ghost" size="sm" />
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('siswa.dokumen.destroy', ['siswa' => $siswa, 'document' => $item]) }}" data-student-document-action data-confirm="Pindahkan dokumen ini ke sampah? Dokumen masih dapat dipulihkan.">
                                        @csrf @method('DELETE')
                                        <x-btn type="submit" text="Hapus" color="red" variant="ghost" size="sm" />
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center">
                        <svg class="mx-auto mb-3 h-8 w-8 text-gray-400" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10L13 3Zm0 0v7h7" /></svg>
                        <p class="font-medium text-heading">{{ !$available ? 'Daftar dokumen belum tersedia' : ($trash ? 'Sampah dokumen kosong' : 'Belum ada dokumen siswa') }}</p>
                        <p class="mt-1 text-sm">{{ !$available ? 'Silakan muat ulang setelah penyiapan fitur selesai.' : ($trash ? 'Dokumen yang dihapus akan ditampilkan di sini.' : ($connected ? 'Klik Tambah dokumen untuk mengunggah berkas pertama.' : 'Unggahan dapat dilakukan setelah penyimpanan terhubung.')) }}</p>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($available && $documents->hasPages())<div data-student-document-pagination>{{ $documents->links() }}</div>@endif
    <p class="text-xs text-body">{{ $trash ? 'Dokumen di sampah dapat dipulihkan dan belum dihapus permanen.' : 'Dokumen bersifat privat. Perubahan dokumen disimpan terpisah dari profil siswa.' }}</p>
</div>
