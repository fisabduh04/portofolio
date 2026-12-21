<x-layout.layout>
    <x-breadcrumb :title="\App\Models\BukuTamu::TYPES[$jenis]" :breadcrumbs="[['name' => 'Home', 'href' => route('dashboard.index')], ['name' => 'Buku Tamu', 'href' => '#']]" />
    <section class="mt-4 min-w-0 space-y-5 text-gray-900 dark:text-white">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div><p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Sambut, arahkan, dan catat kunjungan dengan tertib.</p></div>
            <div class="grid w-full grid-cols-1 gap-2 min-[360px]:grid-cols-2 sm:w-auto sm:flex">
                <a href="{{ route('buku-tamu.qr', ['jenis' => $jenis]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold dark:border-gray-600 dark:bg-gray-800">QR Formulir</a>
                <a href="{{ route('buku-tamu.create', ['jenis' => $jenis]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">+ Tambah Tamu</a>
            </div>
        </header>
        <div class="grid min-w-0 gap-3 md:grid-cols-3">
            @foreach([['Hari ini', $todayCount, 'Kunjungan masuk hari ini'], ['Menunggu petugas', $waitingCount, 'Perlu pemeriksaan penerimaan'], ['Sedang berkunjung', $activeCount, 'Belum mencatat jam keluar']] as [$label, $count, $help])
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800"><p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p><p class="mt-2 text-3xl font-bold tabular-nums">{{ $count }}</p><p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $help }}</p></div>
            @endforeach
        </div>
        @unless($driveConnected)<div role="status" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">Google Drive belum terhubung. Pencatatan kunjungan tanpa foto tetap tersedia. Hubungkan Drive melalui menu Arsip Dokumen sebelum menggunakan dokumentasi foto.</div>@endunless
        <div class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <form method="GET" class="grid gap-3 border-b border-gray-200 p-4 dark:border-gray-700 md:grid-cols-2 xl:grid-cols-3">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                @foreach(['start_date' => 'Dari tanggal', 'end_date' => 'Sampai tanggal'] as $key => $label)<div><label for="guest-{{ $key }}" class="mb-1 block text-xs font-medium">{{ $label }}</label><input id="guest-{{ $key }}" type="date" name="{{ $key }}" value="{{ $filters[$key] }}" class="min-h-12 w-full min-w-0 max-w-full rounded-lg border-gray-300 bg-gray-50 text-base dark:border-gray-600 dark:bg-gray-700"></div>@endforeach
                <div><label for="guest-search" class="mb-1 block text-xs font-medium">Cari tamu / asal / tujuan</label><input id="guest-search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="Nama, instansi, penerima" class="min-h-12 w-full min-w-0 max-w-full rounded-lg border-gray-300 bg-gray-50 text-base dark:border-gray-600 dark:bg-gray-700"></div>
                <div><label for="filter-category" class="mb-1 block text-xs font-medium">Kategori</label><select id="filter-category" name="kategori" class="min-h-12 w-full min-w-0 max-w-full rounded-lg border-gray-300 bg-gray-50 text-base dark:border-gray-600 dark:bg-gray-700"><option value="">Semua kategori</option>@foreach(\App\Models\BukuTamu::categoriesFor($jenis) as $key => $label)<option value="{{ $key }}" @selected(($filters['kategori'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="filter-status" class="mb-1 block text-xs font-medium">Status</label><select id="filter-status" name="status" class="min-h-12 w-full min-w-0 max-w-full rounded-lg border-gray-300 bg-gray-50 text-base dark:border-gray-600 dark:bg-gray-700"><option value="">Semua status</option>@foreach(\App\Models\BukuTamu::STATUSES as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="flex items-end gap-2"><button class="min-h-11 flex-1 rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white">Terapkan</button><a href="{{ route('buku-tamu.index', ['jenis' => $jenis]) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-600">Reset</a></div>
            </form>
            @if($errors->any())<div role="alert" class="p-4 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>@endif
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"><p class="text-sm text-gray-500 dark:text-gray-400">{{ $visits->total() }} kunjungan sesuai filter</p><div class="flex gap-3 text-sm font-semibold text-blue-700 dark:text-blue-300"><a href="{{ route('buku-tamu.export', [...$filters, 'format' => 'xlsx']) }}">Ekspor Excel</a><a href="{{ route('buku-tamu.export', [...$filters, 'format' => 'print']) }}" target="_blank" rel="noopener">Cetak / PDF</a></div></div>
            <p class="px-4 pb-3 text-xs leading-5 text-gray-500 lg:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
            <div class="w-full overflow-x-auto" role="region" aria-label="Daftar kunjungan" tabindex="0">
                <table class="w-full text-left text-sm"><thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-400"><tr>@foreach(['Tamu', 'Tujuan & keperluan', 'Waktu datang', 'Status', 'Sumber', 'Aksi'] as $heading)<th scope="col" class="px-4 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">@forelse($visits as $visit)<tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <td class="px-4 py-4"><p class="font-semibold">{{ $visit->nama }}</p><p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ \App\Models\BukuTamu::CATEGORIES[$visit->kategori] }} · {{ $visit->jumlah_orang }} orang</p><p class="mt-1 text-xs text-gray-500">{{ $visit->instansi ?: $visit->asal }}@if($visit->alamat)<br>{{ $visit->alamat }}@endif @if($visit->jenis === 'bk')<br>Wali: {{ $visit->nama_wali }} / {{ $visit->kelas_siswa }}@endif</p></td>
                        <td class="max-w-xs px-4 py-4"><p class="font-medium">{{ $visit->tujuan }}</p><p class="mt-1 line-clamp-2 break-words text-gray-500 dark:text-gray-400">{{ $visit->keperluan }}</p></td>
                        <td class="whitespace-nowrap px-4 py-4">{{ $visit->datang_at->format('d/m/Y') }}<p class="mt-1 text-xs text-gray-500">{{ $visit->datang_at->format('H:i') }}</p></td>
                        <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $visit->status === 'selesai' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : ($visit->status === 'menunggu' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200' : 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200') }}">{{ \App\Models\BukuTamu::STATUSES[$visit->status] }}</span></td>
                        <td class="px-4 py-4">{{ $visit->sumber === 'petugas' ? 'Petugas' : 'Mandiri / QR' }}<p class="mt-1 text-xs text-gray-500">{{ $visit->creator?->name }}</p></td>
                        <td class="px-4 py-4"><a href="{{ route('buku-tamu.show', $visit) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-200 px-3 font-medium text-blue-700 dark:border-gray-600 dark:text-blue-300">Detail</a></td>
                    </tr>@empty<tr><td colspan="6" class="px-5 py-14 text-center"><p class="font-semibold">Belum ada kunjungan pada filter ini</p><p class="mt-2 text-sm text-gray-500">Ubah filter, bagikan QR formulir, atau catat tamu melalui petugas.</p></td></tr>@endforelse</tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 p-4 dark:border-gray-700">{{ $visits->links() }}</div>
        </div>
    </section>
</x-layout.layout>
