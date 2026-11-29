<x-layout.layout>
    <x-breadcrumb :breadcrumbs="[['name' => 'Home', 'href' => route('dashboard.index')], ['name' => 'Arsip Dokumen', 'href' => route('dokumen.index')]]" />
    <div class="space-y-5 text-gray-900 dark:text-white">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div><h1 class="text-2xl font-bold">Arsip Dokumen</h1><p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Berkas siswa dan pegawai dalam satu arsip privat.</p></div>
            <a href="{{ route('dokumen.create') }}" class="rounded-lg bg-blue-700 px-4 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800">Unggah dokumen</a>
        </div>

        <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800" aria-label="Koneksi Google Drive">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div><p class="font-semibold">Google Drive: {{ $connected ? 'Terhubung' : 'Belum terhubung' }}</p><p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $configured ? 'Gunakan akun sekolah yang sama. Jika izin berakhir, hubungkan ulang.' : 'Pengaturan koneksi perlu diisi oleh administrator server sebelum digunakan.' }}</p></div>
                @if($configured)
                    <form method="POST" action="{{ route('google-drive.connect') }}">@csrf<button type="submit" class="rounded-lg border border-blue-700 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50 dark:border-blue-400 dark:text-blue-300 dark:hover:bg-gray-700">{{ $connected ? 'Hubungkan ulang' : 'Hubungkan Google Drive' }}</button></form>
                @endif
            </div>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Folder arsip harus tetap privat di Google Drive. Jangan aktifkan berbagi melalui tautan. Unduhan diperiksa izinnya oleh aplikasi.</p>
        </section>

        <div class="flex gap-3 text-sm"><a href="{{ route('dokumen.index') }}" @if(!request()->boolean('trash')) aria-current="page" @endif class="rounded-lg border px-4 py-2 {{ !request()->boolean('trash') ? 'border-blue-700 text-blue-700 dark:text-blue-300' : 'border-gray-300 dark:border-gray-600' }}">Dokumen aktif</a><a href="{{ route('dokumen.index', ['trash' => 1]) }}" @if(request()->boolean('trash')) aria-current="page" @endif class="rounded-lg border px-4 py-2 {{ request()->boolean('trash') ? 'border-blue-700 text-blue-700 dark:text-blue-300' : 'border-gray-300 dark:border-gray-600' }}">Sampah</a></div>

        <form method="GET" action="{{ route('dokumen.index') }}" class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 md:flex-row md:items-end dark:border-gray-700 dark:bg-gray-800">
            @if(request()->boolean('trash'))<input type="hidden" name="trash" value="1">@endif
            <div class="flex-1"><label for="document-search" class="mb-1 block text-sm">Cari judul atau pemilik</label><input id="document-search" name="search" maxlength="150" value="{{ $filters['search'] ?? '' }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 p-2 text-sm dark:border-gray-600 dark:bg-gray-700"></div>
            <div><label for="owner-filter" class="mb-1 block text-sm">Pemilik</label><select id="owner-filter" name="owner_type" class="w-full rounded-lg border border-gray-300 bg-gray-50 p-2 text-sm dark:border-gray-600 dark:bg-gray-700"><option value="">Semua pemilik</option value="siswa" @selected(($filters['owner_type'] ?? '') === 'siswa')>Siswa</option><option value="pegawai" @selected(($filters['owner_type'] ?? '') === 'pegawai')>Pegawai</option></select></div>
            <div><label for="category-filter" class="mb-1 block text-sm">Kategori</label><select id="category-filter" name="kategori" class="w-full rounded-lg border border-gray-300 bg-gray-50 p-2 text-sm dark:border-gray-600 dark:bg-gray-700"><option value="">Semua kategori</option>@foreach($categories as $value => $label)<option value="{{ $value }}" @selected(($filters['kategori'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
            <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900 dark:bg-gray-600">Cari</button>
        </form>
        @if($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

        <section class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <div class="border-b border-gray-200 p-4 text-sm dark:border-gray-700">{{ $dokumens->total() }} dokumen {{ request()->boolean('trash') ? 'di sampah' : 'ditemukan' }}</div>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="p-4">Dokumen</th><th class="p-4">Pemilik</th><th class="p-4">Status</th><th class="p-4">Pengunggah</th><th class="p-4">Tindakan</th></tr></thead><tbody>
                @forelse($dokumens as $item)
                    <tr class="border-t border-gray-200 align-top dark:border-gray-700">
                        <td class="p-4"><p class="font-medium">{{ $item->judul }}</p><p class="mt-1 text-gray-600 dark:text-gray-300">{{ $categories[$item->kategori] ?? $item->kategori }} · {{ strtoupper($item->extension) }} · {{ number_format($item->size_bytes / 1024, 1) }} KB</p><p class="mt-1 break-all text-xs text-gray-500 dark:text-gray-400">{{ $item->original_name }}</p></td>
                        <td class="p-4">{{ $item->siswa?->nama ?? $item->pegawai?->name }}<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $item->siswa_id ? 'Siswa' : 'Pegawai' }} · {{ $item->siswa?->nipd ?? $item->pegawai?->nuptk }}</p></td>
                        <td class="p-4">{{ $item->trashed() ? 'Di sampah' : match($item->status) { 'ready' => 'Siap diunduh', 'failed' => 'Perlu diperiksa', default => 'Belum selesai' } }}@if($item->trashed())<p class="mt-1 text-xs">Dihapus oleh {{ $item->deleter?->name ?? '—' }}</p>@endif</td>
                        <td class="p-4">{{ $item->uploader?->name }}<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $item->created_at->format('d/m/Y H:i') }}</p></td>
                        <td class="p-4"><div class="flex flex-wrap gap-3">
                            @if($item->trashed())
                                <form method="POST" action="{{ route('dokumen.restore', $item) }}" data-document-confirm="Pulihkan dokumen ini ke daftar aktif?">@csrf<button type="submit" class="font-medium text-blue-700 underline dark:text-blue-300">Pulihkan</button></form>
                            @else
                                @if($item->status === 'ready')<a href="{{ route('dokumen.download', $item) }}" class="font-medium text-blue-700 underline dark:text-blue-300">Unduh</a><a href="{{ route('dokumen.edit', $item) }}" class="font-medium text-blue-700 underline dark:text-blue-300">Ubah informasi</a>
                                @else<form method="POST" action="{{ route('dokumen.recover', $item) }}">@csrf<button type="submit" class="font-medium text-blue-700 underline dark:text-blue-300">Periksa ulang</button></form>@endif
                                <form method="POST" action="{{ route('dokumen.destroy', $item) }}" data-document-confirm="Pindahkan dokumen ini ke sampah? Akses unduhan akan ditutup. Berkas tetap tersimpan privat dan dapat dipulihkan.">@csrf @method('DELETE')<button type="submit" class="font-medium text-red-700 underline dark:text-red-300">Ke sampah</button></form>
                            @endif
                        </div></td>
                    </tr>
                @empty<tr><td colspan="5" class="p-8 text-center text-gray-600 dark:text-gray-300">Belum ada dokumen yang sesuai.</td></tr>@endforelse
            </tbody></table></div>
            <div class="p-4">{{ $dokumens->links() }}</div>
        </section>
        @if(request()->boolean('trash'))<p class="text-sm text-gray-600 dark:text-gray-300">Dokumen di sampah tetap menggunakan ruang penyimpanan Google Drive. Belum ada penghapusan permanen otomatis.</p>@endif
    </div>
</x-layout.layout>
