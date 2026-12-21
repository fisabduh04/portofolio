<x-layout.layout>
    <x-breadcrumb :title="($editing ? 'Koreksi - ' : 'Tambah - ').\App\Models\BukuTamu::TYPES[$jenis]" :breadcrumbs="[['name' => \App\Models\BukuTamu::TYPES[$jenis], 'href' => route('buku-tamu.index', ['jenis' => $jenis])], ['name' => $editing ? 'Koreksi Kunjungan' : 'Tambah Tamu', 'href' => '#']]" />
    <div class="mx-auto mt-6 max-w-3xl text-gray-900 dark:text-white">

        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">{{ $editing ? 'Perubahan disimpan dalam riwayat. Waktu dan sumber kunjungan tetap mengikuti catatan asli.' : 'Bantu tamu yang tidak membawa HP. Nama petugas dan waktu kedatangan dicatat otomatis.' }}</p>
        <form method="POST" action="{{ $editing ? route('buku-tamu.update', $visit) : route('buku-tamu.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-7">
            @csrf
            @if($editing) @method('PUT') @endif
            @include('buku-tamu._fields', ['visit' => $visit, 'pegawai' => $pegawai, 'public' => false, 'editing' => $editing, 'submissionKey' => $submissionKey ?? null])
            <div class="flex flex-col gap-3 border-t border-gray-200 pt-5 dark:border-gray-700 sm:flex-row sm:justify-end">
                <a href="{{ $editing ? route('buku-tamu.show', $visit) : route('buku-tamu.index', ['jenis' => $jenis]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium dark:border-gray-600">Batal</a>
                <button type="submit" class="min-h-11 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">{{ $editing ? 'Simpan koreksi' : 'Simpan kunjungan' }}</button>
            </div>
        </form>
    </div>
</x-layout.layout>
