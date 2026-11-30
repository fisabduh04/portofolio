<div class="space-y-5 text-gray-900 dark:text-white">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div><h2 class="text-lg font-semibold">Dokumen siswa</h2><p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $siswa->nama }} <span class="mx-1" aria-hidden="true">·</span> NIPD {{ $siswa->nipd }}</p></div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <button type="button" data-student-document-reload class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">Muat ulang</button>
            <button type="button" data-student-document-add @disabled(!$connected) aria-controls="student-document-editor" aria-expanded="false" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-blue-800"><span aria-hidden="true">+</span> Tambah dokumen</button>
        </div>
    </div>
    @if(!$connected)
        <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-gray-900 dark:text-amber-200">Google Drive belum terhubung. Pengunggahan belum tersedia. <a href="{{ route('dokumen.index') }}" target="_blank" rel="noopener" class="font-semibold underline">Atur koneksi Google Drive</a>, kemudian klik Muat ulang. Halaman ini tetap terbuka.</div>
    @endif
    <p class="text-sm text-gray-600 dark:text-gray-300">Dokumen disimpan privat. Perubahan di tab ini disimpan terpisah dari profil siswa.</p>

    <section id="student-document-editor" data-student-document-editor hidden class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-gray-600 dark:bg-gray-900 sm:p-5" aria-labelledby="student-document-editor-title">
        <div class="mb-4 flex items-center justify-between gap-3"><h3 id="student-document-editor-title" data-student-document-editor-title class="font-semibold">Tambah dokumen</h3><button type="button" data-student-document-cancel class="rounded-lg px-3 py-1.5 text-sm hover:bg-blue-100 dark:hover:bg-gray-700" aria-label="Tutup formulir dokumen">Tutup</button></div>
        <form method="POST" action="{{ route('siswa.dokumen.store', $siswa) }}" enctype="multipart/form-data" data-student-document-form data-store-url="{{ route('siswa.dokumen.store', $siswa) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div><label for="student-document-name" class="mb-2 block text-sm font-medium">Nama dokumen <span class="text-red-600" aria-hidden="true">*</span></label><select id="student-document-name" name="jenis_dokumen" required data-student-document-name class="block w-full rounded-lg border border-gray-300 bg-white p-2.5 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800"><option value="">Pilih nama dokumen</option>@foreach($names as $key => $name)<option value="{{ $key }}" data-document-label="{{ $name['label'] }}">{{ $name['label'] }}</option>@endforeach</select></div>
            <div data-student-document-other hidden><label for="student-document-other-name" class="mb-2 block text-sm font-medium">Nama dokumen lainnya</label><input id="student-document-other-name" name="judul_lainnya" maxlength="150" disabled placeholder="Contoh: Surat Keterangan Pindah" class="block w-full rounded-lg border border-gray-300 bg-white p-2.5 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800"><p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Maksimal 150 karakter.</p></div>
            <div data-student-document-file><label for="student-document-file" class="mb-2 block text-sm font-medium">Berkas <span class="text-red-600" aria-hidden="true">*</span></label><input id="student-document-file" name="file" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" aria-describedby="student-document-file-help" class="block w-full rounded-lg border border-gray-300 bg-white text-sm dark:border-gray-600 dark:bg-gray-800"><p id="student-document-file-help" class="mt-2 text-xs text-gray-600 dark:text-gray-400">PDF, JPG, PNG, atau WebP; maksimal 5 MB. Gambar maksimal 2048 × 2048 piksel dan disimpan ulang sebagai JPG.</p></div>
            <p data-student-document-edit-help hidden class="text-sm text-gray-600 dark:text-gray-400">Nama dokumen dapat diperbarui. Untuk mengganti isi berkas, unggah dokumen baru agar arsip sebelumnya tetap tersedia.</p>
            <div data-student-document-errors role="alert" hidden class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200"></div>
            <div class="flex flex-wrap gap-2"><button type="submit" data-student-document-submit class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300 disabled:opacity-60 dark:focus:ring-blue-800">Unggah dokumen</button><button type="button" data-student-document-cancel class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-gray-700">Batal</button></div>
        </form>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3"><div class="inline-flex rounded-lg border border-gray-200 text-sm dark:border-gray-600" role="group" aria-label="Pilih daftar dokumen"><button type="button" data-student-document-list="0" aria-pressed="{{ $trash ? 'false' : 'true' }}" class="rounded-s-lg px-4 py-2 {{ !$trash ? 'bg-blue-700 text-white' : 'hover:bg-gray-100 dark:hover:bg-gray-700' }}">Aktif</button><button type="button" data-student-document-list="1" aria-pressed="{{ $trash ? 'true' : 'false' }}" class="rounded-e-lg px-4 py-2 {{ $trash ? 'bg-blue-700 text-white' : 'hover:bg-gray-100 dark:hover:bg-gray-700' }}">Sampah</button></div><span class="text-sm text-gray-600 dark:text-gray-300">{{ $documents->total() }} dokumen {{ $trash ? 'di sampah' : 'aktif' }}</span></div>
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700"><table class="w-full text-left text-sm"><caption class="sr-only">Daftar dokumen {{ $siswa->nama }}</caption><thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-200"><tr><th scope="col" class="px-4 py-3">Nama dokumen</th><th scope="col" class="px-4 py-3">Berkas</th><th scope="col" class="px-4 py-3">Tanggal</th><th scope="col" class="px-4 py-3">Status</th><th scope="col" class="px-4 py-3">Tindakan</th></tr></thead><tbody>
        @forelse($documents as $item)
        <tr class="border-t border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <th scope="row" class="px-4 py-4 font-medium">{{ $item->judul }}</th>
            <td class="px-4 py-4"><p>{{ strtoupper($item->extension) }} · {{ number_format($item->size_bytes / 1024, 1) }} KB</p><p class="mt-1 max-w-52 break-all text-xs text-gray-500 dark:text-gray-400">{{ $item->original_name }}</p></td>
            <td class="whitespace-nowrap px-4 py-4">{{ $item->created_at->format('d/m/Y H:i') }}<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $item->uploader?->name }}</p></td>
            <td class="px-4 py-4"><span class="inline-flex rounded px-2 py-1 text-xs font-medium {{ $item->status === 'ready' && !$trash ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' }}">{{ $trash ? 'Di sampah' : match($item->status) { 'ready' => 'Siap', 'failed' => 'Perlu diperiksa', default => 'Belum selesai' } }}</span></td>
            <td class="px-4 py-4"><div class="flex flex-wrap gap-3">
                @if($trash)
                    <form method="POST" action="{{ route('siswa.dokumen.restore', ['siswa' => $siswa, 'document' => $item]) }}" data-student-document-action data-confirm="Pulihkan dokumen ini ke daftar aktif?">@csrf<button type="submit" class="font-medium text-blue-700 underline dark:text-blue-300">Pulihkan</button></form>
                @else
                    @if($item->status === 'ready')
                        <a href="{{ route('siswa.dokumen.download', ['siswa' => $siswa, 'document' => $item]) }}" class="font-medium text-blue-700 underline dark:text-blue-300">Unduh</a>
                        <button type="button" data-student-document-edit data-document-title="{{ $item->judul }}" data-update-url="{{ route('siswa.dokumen.update', ['siswa' => $siswa, 'document' => $item]) }}" class="font-medium text-blue-700 underline dark:text-blue-300">Ubah</button>
                    @else
                        <form method="POST" action="{{ route('siswa.dokumen.recover', ['siswa' => $siswa, 'document' => $item]) }}" data-student-document-action>@csrf<button type="submit" class="font-medium text-blue-700 underline dark:text-blue-300">Periksa ulang</button></form>
                    @endif
                    <form method="POST" action="{{ route('siswa.dokumen.destroy', ['siswa' => $siswa, 'document' => $item]) }}" data-student-document-action data-confirm="Pindahkan dokumen ke sampah? Akses unduhan akan ditutup dan dokumen masih dapat dipulihkan.">@csrf @method('DELETE')<button type="submit" class="font-medium text-red-700 underline dark:text-red-300">Hapus</button></form>
                @endif
            </div></td>
        </tr>
        @empty<tr><td colspan="5" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400"><p class="font-medium">{{ $trash ? 'Sampah dokumen masih kosong.' : 'Belum ada dokumen untuk siswa ini.' }}</p>@if(!$trash)<p class="mt-1 text-sm">Gunakan Tambah dokumen untuk menyimpan berkas pertama.</p>@endif</td></tr>@endforelse
    </tbody></table></div>
    <div data-student-document-pagination>{{ $documents->links() }}</div>
    @if($trash)<p class="text-xs text-gray-500 dark:text-gray-400">Dokumen di sampah tetap menggunakan ruang penyimpanan Google Drive. Penghapusan ini tidak menghapus berkas secara permanen.</p>@endif
</div>
