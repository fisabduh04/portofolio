@props(['active' => 'manual', 'type' => 'masuk', 'date' => null])
<nav aria-label="Metode absensi" class="my-4 flex flex-wrap gap-2">
    @foreach ([
        'manual' => ['Manual', route('absensi.harian.index', ['date' => $date ?? now()->toDateString(), 'type' => $type])],
        'face' => ['Scan Wajah', route('face-attendance.index', ['mode' => 'piket', 'type' => $type])],
        'barcode' => ['Scan Barcode', route('barcode-attendance.index', ['type' => $type])],
    ] as $key => [$label, $href])
        <a href="{{ $href }}" @if($active === $key) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-lg border px-4 py-2 text-sm font-semibold {{ $active === $key ? 'border-blue-700 bg-blue-700 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200' }}">{{ $label }}</a>
    @endforeach
</nav>
@if($date && $date !== now()->toDateString())
    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">Scan wajah dan barcode hanya mencatat hari ini. Tanggal pilihan berlaku untuk absensi manual.</p>
@endif
