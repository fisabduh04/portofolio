<x-layout.layout>
    @php
        $trash = request()->boolean('trash');
        $queryFilters = array_intersect_key($filters, array_flip(['search', 'owner_type', 'kategori']));
        $hasFilters = filled($filters['search'] ?? null) || filled($filters['owner_type'] ?? null) || filled($filters['kategori'] ?? null);
    @endphp
    <x-breadcrumb :hideTitle="true" :breadcrumbs="[['name' => 'Home', 'href' => route('dashboard.index')], ['name' => 'Arsip Dokumen', 'href' => route('dokumen.index')]]" />

    <div class="space-y-5 text-heading">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold sm:text-2xl">Arsip Dokumen</h1>
                <p class="mt-1 text-sm text-body">Kelola dan temukan dokumen siswa serta pegawai.</p>
            </div>
            @can('create', \App\Models\Dokumen::class)
                <x-btn :href="route('dokumen.create')" icon="plus" text="Unggah dokumen" />
            @endcan
        </header>

        @if(session('success'))
            <div role="status" class="rounded-base border border-green-200 bg-green-50 p-3 text-sm text-green-800 dark:border-green-800 dark:bg-gray-900 dark:text-green-300">{{ session('success') }}</div>
        @endif
        @if(session('error') || $errors->any())
            <div role="alert" class="rounded-base border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-800 dark:bg-gray-900 dark:text-red-300">
                @if(session('error'))<p>{{ session('error') }}</p>@endif
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="min-w-0 overflow-hidden rounded-base border border-default bg-neutral-primary-soft shadow-xs" aria-label="Daftar arsip dokumen">
            <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:justify-between" aria-label="Koneksi penyimpanan">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <svg class="h-4 w-4 text-body" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10V7a4 4 0 0 1 8 0v3M6 10h12v10H6V10Z" /></svg>
                    <span class="font-medium">Google Drive</span>
                    <span class="rounded px-2 py-0.5 text-xs font-medium {{ $connected ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' }}">{{ $connected ? 'Izin tersimpan' : ($configured ? 'Belum terhubung' : 'Belum disiapkan') }}</span>
                    <span class="text-xs text-body">Penyimpanan privat</span>
                </div>
                @can('manage-google-drive-settings')
                    <x-btn :href="route('settings.google-drive.edit')" color="light" size="sm" text="Pengaturan Google Drive" />
                @else
                    @if($configured)
                        <form method="POST" action="{{ route('google-drive.connect') }}" class="shrink-0">
                            @csrf
                            <x-btn type="submit" color="light" size="sm" :text="$connected ? 'Hubungkan ulang' : 'Hubungkan Google Drive'" />
                        </form>
                    @endif
                @endcan
            </div>
            @if(!$connected)
                <p role="status" class="border-b border-default bg-neutral-secondary-soft px-4 py-3 text-sm text-body">{{ $configured ? 'Hubungkan Google Drive sebelum mengunggah dokumen.' : 'Penyimpanan belum disiapkan. Hubungi administrator untuk mengaktifkan unggahan.' }}</p>
            @endif

            <nav class="flex gap-5 border-b border-default px-4 pt-4 text-sm font-medium" aria-label="Status arsip">
                <a href="{{ route('dokumen.index', $queryFilters) }}" @if(!$trash) aria-current="page" @endif class="border-b-2 pb-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ !$trash ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-body hover:border-gray-300 hover:text-heading' }}">Dokumen aktif</a>
                <a href="{{ route('dokumen.index', [...$queryFilters, 'trash' => 1]) }}" @if($trash) aria-current="page" @endif class="border-b-2 pb-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ $trash ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-body hover:border-gray-300 hover:text-heading' }}">Sampah</a>
            </nav>

            <form method="GET" action="{{ route('dokumen.index') }}" class="grid grid-cols-1 items-end gap-4 p-4 sm:grid-cols-2 xl:grid-cols-12" aria-label="Filter dokumen">
                @if($trash)<input type="hidden" name="trash" value="1">@endif
                <div class="min-w-0 sm:col-span-2 xl:col-span-5">
                    <label for="document-search" class="mb-2 block text-sm font-medium">Cari dokumen atau pemilik</label>
                    <input id="document-search" name="search" type="search" maxlength="150" value="{{ $filters['search'] ?? '' }}" placeholder="Nama dokumen, siswa, atau pegawai" class="searchable-select-control">
                </div>
                <div class="min-w-0 xl:col-span-3">
                    <x-form.select id="owner-filter" name="owner_type" label="Jenis pemilik" :options="['' => 'Semua pemilik', 'siswa' => 'Siswa', 'pegawai' => 'Pegawai']" :selected="$filters['owner_type'] ?? ''" />
                </div>
                <div class="min-w-0 xl:col-span-4">
                    <x-form.select id="category-filter" name="kategori" label="Kategori" :options="['' => 'Semua kategori', ...$categories]" :selected="$filters['kategori'] ?? ''" />
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 xl:col-span-12">
                    <x-btn type="submit" icon="search" text="Cari" size="sm" />
                    @if($hasFilters)<x-btn :href="route('dokumen.index', $trash ? ['trash' => 1] : [])" color="light" text="Reset filter" size="sm" />@endif
                </div>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-2 border-y border-default bg-neutral-secondary-soft px-4 py-3 text-xs text-body">
                <p><span class="font-semibold text-heading">{{ number_format($dokumens->total()) }}</span> dokumen {{ $trash ? 'di sampah' : 'ditemukan' }}</p>
                @if($dokumens->total())<p>Menampilkan {{ $dokumens->firstItem() }}–{{ $dokumens->lastItem() }}</p>@endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-body rtl:text-right">
                    <caption class="sr-only">{{ $trash ? 'Dokumen di sampah' : 'Dokumen aktif' }}</caption>
                    <thead class="border-b border-default bg-neutral-secondary-soft text-xs uppercase text-heading">
                        <tr>
                            <th scope="col" class="px-4 py-3">Dokumen</th>
                            <th scope="col" class="px-4 py-3">Pemilik</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Pengunggah</th>
                            <th scope="col" class="px-4 py-3">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dokumens as $item)
                            <tr class="border-b border-default last:border-b-0 hover:bg-neutral-secondary-soft">
                                <th scope="row" class="min-w-48 px-4 py-4 font-normal">
                                    <p class="font-medium text-heading">@if($item->status === 'ready' && !$item->trashed())<button type="button" data-document-preview-name class="text-left hover:text-blue-600 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">{{ $item->judul }}</button>@else{{ $item->judul }}@endif</p>
                                    <p class="mt-1 text-xs">{{ $categories[$item->kategori] ?? $item->kategori }} · {{ strtoupper($item->extension) }} · {{ number_format($item->size_bytes / 1024, 1) }} KB</p>
                                    <p class="mt-1 max-w-64 break-words text-xs">{{ $item->original_name }}</p>
                                </th>
                                <td class="min-w-40 px-4 py-4"><p class="font-medium text-heading">{{ $item->siswa?->nama ?? $item->pegawai?->name }}</p><p class="mt-1 text-xs">{{ $item->siswa_id ? 'Siswa' : 'Pegawai' }} · {{ $item->siswa?->nipd ?? $item->pegawai?->nuptk }}</p></td>
                                <td class="px-4 py-4">
                                    <x-document-status :document="$item" :trash="$item->trashed()" />
                                    @if($item->trashed())<p class="mt-2 text-xs">Dihapus oleh {{ $item->deleter?->name ?? '—' }}</p>@endif
                                </td>
                                <td class="px-4 py-4"><p>{{ $item->uploader?->name }}</p><p class="mt-1 whitespace-nowrap text-xs">{{ $item->created_at->format('d/m/Y H:i') }}</p></td>
                                <td class="px-4 py-4">
                                    <x-document-actions :document="$item" :trash="$item->trashed()" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-12 text-center">
                                <svg class="mx-auto mb-3 h-8 w-8 text-gray-400" aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10L13 3Zm0 0v7h7" /></svg>
                                <p class="font-medium text-heading">{{ $hasFilters ? 'Dokumen tidak ditemukan' : ($trash ? 'Sampah dokumen kosong' : 'Belum ada dokumen') }}</p>
                                <p class="mt-1 text-sm">{{ $hasFilters ? 'Ubah kata pencarian atau reset filter untuk melihat dokumen lainnya.' : ($trash ? 'Dokumen yang dipindahkan ke sampah akan ditampilkan di sini.' : 'Dokumen yang diunggah akan ditampilkan di sini sesuai pemiliknya.') }}</p>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($dokumens->hasPages())<div class="border-t border-default p-4">{{ $dokumens->links() }}</div>@endif
        </section>
        <p class="text-xs text-body">{{ $trash ? 'Dokumen di sampah belum dihapus permanen dan masih dapat dipulihkan.' : 'Dokumen tersimpan privat. Akses berkas mengikuti izin akun di aplikasi.' }}</p>
    </div>
    <x-modal.document-preview />
</x-layout.layout>
