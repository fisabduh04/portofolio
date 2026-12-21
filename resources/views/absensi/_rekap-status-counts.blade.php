<dl class="grid grid-cols-3 gap-2">
    @foreach(['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpha', 'P' => 'Pulang', 'T' => 'Telat'] as $code => $label)
        <div class="min-w-0 rounded-lg bg-gray-50 p-2 text-center dark:bg-gray-900"><dt class="break-words text-xs text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-base font-semibold tabular-nums text-gray-900 dark:text-white">{{ $code === 'H' && ($includeLate ?? false) ? ($counts['H'] ?? 0) + ($counts['T'] ?? 0) : ($counts[$code] ?? 0) }}</dd></div>
    @endforeach
</dl>
@if(($includeLate ?? false) && ($counts['T'] ?? 0) > 0)<p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">Telat termasuk dalam angka Hadir.</p>@endif
