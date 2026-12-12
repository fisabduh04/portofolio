<x-layout.layout>
    <x-breadcrumb :breadcrumbs="[['name' => 'Data Siswa', 'href' => route('siswa.index')], ['name' => 'Kartu Siswa', 'href' => '#']]" />
    <div class="my-5 space-y-4">
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Generate & Cetak Kartu Siswa</h1>
        <p class="text-sm text-gray-600 dark:text-gray-300">Pilih kelas dan periode. Kartu berisi foto profil dan QR bertanda tangan; mencetak ulang tidak mengganti kode. Maksimal 200 kartu per batch.</p>
        @if($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-4 text-red-700">{{ $errors->first() }}</div>@endif
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <label class="text-sm text-gray-700 dark:text-gray-200">Tahun ajaran / semester
                <select name="tahun_id" required class="mt-1 block rounded-lg border-gray-300 bg-white text-gray-900 dark:bg-gray-700 dark:text-white">
                    @forelse($years as $year)<option value="{{ $year->id }}" @selected((int)$yearId === $year->id)>{{ $year->tahun }} · {{ $year->semester }}</option>@empty<option value="">Tidak ada periode aktif</option>@endforelse
                </select>
            </label>
            <label class="text-sm text-gray-700 dark:text-gray-200">Kelas
                <select name="kelas_id" required class="mt-1 block rounded-lg border-gray-300 bg-white text-gray-900 dark:bg-gray-700 dark:text-white">
                    <option value="">Pilih kelas</option>
                    @foreach($classes as $class)<option value="{{ $class->id }}" @selected((int)$classId === $class->id)>{{ $class->kelas }}</option>@endforeach
                </select>
            </label>
            <button class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Tampilkan siswa</button>
        </form>
        @if($students)
            <form method="GET" action="{{ route('barcode-cards.print') }}" target="_blank" class="space-y-3">
                <input type="hidden" name="tahun_id" value="{{ $yearId }}"><input type="hidden" name="kelas_id" value="{{ $classId }}">
                <div class="flex flex-wrap items-center gap-4">
                    <label class="flex min-h-11 items-center gap-2 text-sm text-gray-700 dark:text-gray-200"><input type="checkbox" data-select-cards> Pilih semua di halaman ini</label>
                    <button class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Preview & Cetak pilihan</button>
                </div>
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-left text-sm text-gray-700 dark:text-gray-200">
                        <thead class="bg-gray-100 dark:bg-gray-700"><tr><th class="p-3">Pilih</th><th class="p-3">Nama</th><th class="p-3">NIPD</th><th class="p-3">Cetak satuan</th></tr></thead>
                        <tbody>@forelse($students as $student)
                            <tr class="border-t border-gray-200 dark:border-gray-700"><td class="p-3"><input type="checkbox" name="siswa_ids[]" value="{{ $student->id }}" aria-label="Pilih {{ $student->nama }}"></td><td class="p-3">{{ $student->nama }}</td><td class="p-3">{{ $student->nipd }}</td><td class="p-3"><a target="_blank" href="{{ route('barcode-cards.print', ['tahun_id' => $yearId, 'kelas_id' => $classId, 'siswa_ids' => [$student->id]]) }}" class="inline-flex min-h-11 items-center font-semibold text-blue-700 dark:text-blue-300">Cetak Kartu</a></td></tr>
                        @empty<tr><td colspan="4" class="p-4">Tidak ada siswa aktif pada kelas/periode ini.</td></tr>@endforelse</tbody>
                    </table>
                </div>
            </form>
            {{ $students->links() }}
        @endif
    </div>
    <script>document.querySelector('[data-select-cards]')?.addEventListener('change', event => { document.querySelectorAll('input[name="siswa_ids[]"]').forEach(input => { input.checked = event.target.checked; }); });</script>
</x-layout.layout>
