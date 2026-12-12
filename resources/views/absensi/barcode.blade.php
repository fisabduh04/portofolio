<x-layout.layout>
    <x-breadcrumb :breadcrumbs="[
        ['name' => 'Home', 'href' => route('dashboard.index')],
        ['name' => 'Guru Piket', 'href' => route('absensi.piket')],
        ['name' => 'Scan Barcode', 'href' => '#'],
    ]" />
    <x-attendance.method-nav active="barcode" :type="$type" :date="$date" />
    <section data-barcode-scanner data-endpoint="{{ route('barcode-attendance.store-batch') }}"
        data-roster-url="{{ route('barcode-attendance.students') }}" data-actor="{{ auth()->id() }}"
        data-type="{{ $type }}" data-date="{{ $date }}" data-timezone="{{ config('app.timezone') }}"
        data-fallback-url="{{ asset('js/vendor/zxing-0.21.3.min.js') }}" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h1 class="text-xl font-bold text-gray-900 dark:text-white">Scan Kartu Siswa</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ now()->locale('id')->translatedFormat('l, d F Y') }} · {{ config('app.timezone') }} · Barcode</p></div>
            <div class="flex gap-2" aria-label="Sesi absensi">
                @foreach(['masuk' => 'Masuk', 'pulang' => 'Pulang'] as $session => $label)
                    <a href="{{ route('barcode-attendance.index', ['type' => $session]) }}" @if($type === $session) aria-current="page" @endif class="rounded-lg border px-4 py-2 text-sm font-semibold {{ $type === $session ? 'border-blue-700 bg-blue-700 text-white' : 'border-gray-300 text-gray-700 dark:text-gray-200' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="grid items-start gap-4 lg:grid-cols-2">
            <div class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm text-gray-600 dark:text-gray-300">Arahkan kamera ke QR pada kartu. Cocokkan foto kartu dengan siswa yang hadir. Kamera tidak mengambil atau menyimpan foto.</p>
                <video data-video autoplay muted playsinline aria-label="Kamera kartu siswa" class="aspect-[4/3] w-full rounded-lg bg-gray-950 object-contain"></video>
                <div class="flex flex-wrap gap-2">
                    <button data-start type="button" class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 font-medium text-white disabled:opacity-50">Aktifkan kamera</button>
                    <button data-stop type="button" disabled class="min-h-11 rounded-lg border border-gray-300 px-4 py-2 text-gray-700 disabled:opacity-50 dark:text-gray-200">Matikan</button>
                    <button data-switch type="button" class="min-h-11 rounded-lg border border-gray-300 px-4 py-2 text-gray-700 dark:text-gray-200">Ganti kamera</button>
                </div>
                <label class="flex min-h-11 items-center gap-2 text-sm text-gray-700 dark:text-gray-200"><input data-sound type="checkbox" checked class="rounded"> Suara dan getar saat terbaca</label>
                <p data-camera-status role="status" class="text-sm text-gray-600 dark:text-gray-300">Kamera belakang · belum aktif</p>
                <p data-cache-status class="text-xs text-gray-500 dark:text-gray-400">Menyiapkan daftar siswa…</p>
            </div>
            <div class="space-y-4">
                <div aria-live="polite" class="rounded-xl border border-blue-200 bg-blue-50 p-5 dark:border-blue-900 dark:bg-gray-800">
                    <p class="text-xs font-semibold uppercase text-blue-700 dark:text-blue-300">{{ ucfirst($type) }} · Barcode</p>
                    <h2 data-result-name class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">Siap memindai</h2>
                    <p data-result-class class="text-sm text-gray-600 dark:text-gray-300">Nama dan kelas muncul setelah kartu terbaca.</p>
                    <p data-result-status class="mt-3 font-semibold text-blue-700 dark:text-blue-300">Belum ada pemindaian.</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p data-sync-count class="text-sm font-semibold text-gray-900 dark:text-white">Terkirim: 0 | Antrean: 0 | Ditolak: 0</p>
                    <p data-sync-status role="status" class="my-2 text-sm text-gray-600 dark:text-gray-300">Antrean tersimpan di HP sampai server mengonfirmasi.</p>
                    <button data-sync type="button" class="min-h-11 rounded-lg border border-blue-300 px-4 py-2 text-sm font-semibold text-blue-700 dark:text-blue-300">Sinkronkan sekarang</button>
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Jangan hapus data browser selama antrean belum kosong. Buka kembali halaman ini memakai akun yang sama setelah koneksi pulih. Antrean harus diselesaikan pada hari yang sama.</p>
                </div>
                <ol data-history class="space-y-2 text-sm text-gray-700 dark:text-gray-200" aria-label="Hasil pemindaian terakhir"></ol>
            </div>
        </div>
    </section>
    <script type="module" src="{{ asset('js/mobile-barcode-scanner.js') }}?v=1"></script>
</x-layout.layout>
