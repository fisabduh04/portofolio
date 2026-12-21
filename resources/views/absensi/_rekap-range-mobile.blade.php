<div class="space-y-3 xl:hidden" data-range-recap-mobile="{{ $rangeKind }}">
    <header class="flex flex-wrap items-center justify-between gap-2 text-sm text-gray-600 dark:text-gray-300"><p class="font-medium">{{ $selectedKelas?->kelas ?? 'Kelas' }} / {{ $rangeKind === 'bulanan' ? $months[$month].' '.$year : ($rangeKind === 'tahunan' ? $year : \Carbon\Carbon::parse($startDate)->format('d/m/Y').' - '.\Carbon\Carbon::parse($endDate)->format('d/m/Y')) }}</p><span>{{ $rekapData->count() }} siswa</span></header>
    @forelse($rekapData as $student)
        @php
            $mobileCounts = $rangeKind === 'bulanan' ? $student->stats : ($rangeKind === 'periode' && in_array($viewMode, ['sederhana', 'ringkasan_harian'], true) ? $student->daily_total : $student->total);
            $combineLate = ($rangeKind === 'bulanan' && $viewMode === 'sederhana') || ($rangeKind === 'periode' && in_array($viewMode, ['ringkasan', 'ringkasan_harian', 'sederhana'], true));
            $statusLabels = ['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpha', 'P' => 'Pulang', 'T' => 'Telat', 'L' => 'Libur', '-' => 'Belum ada data'];
        @endphp
        <article class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h2 class="mb-3 break-words text-base font-semibold text-gray-900 dark:text-white">{{ $student->nama }}</h2>
            @include('absensi._rekap-status-counts', ['counts' => $mobileCounts, 'includeLate' => $combineLate])
            <details class="mt-3 border-t border-gray-100 pt-2 dark:border-gray-700">
                <summary class="min-h-11 cursor-pointer py-3 text-sm font-medium text-blue-700 dark:text-blue-300">{{ $rangeKind === 'tahunan' ? 'Rincian per bulan dan ketidakhadiran' : 'Rincian tanggal dan keterangan' }}</summary>
                <div class="mt-2 space-y-3">
                    @if($rangeKind === 'tahunan')
                        @foreach($months as $m)
                            <details class="rounded-lg border border-gray-200 p-3 dark:border-gray-600"><summary class="min-h-11 cursor-pointer py-3 text-sm font-medium text-gray-800 dark:text-gray-200">{{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</summary><div class="mt-2">@include('absensi._rekap-status-counts', ['counts' => $student->months[$m] ?? [], 'includeLate' => false])</div></details>
                        @endforeach
                    @elseif($rangeKind === 'periode' && $viewMode === 'detail')
                        @forelse($student->details as $log)<div class="rounded-lg border border-gray-200 p-3 text-sm leading-6 dark:border-gray-600"><p class="font-medium text-gray-900 dark:text-white">{{ \Carbon\Carbon::parse($log['date'])->format('d/m/Y') }} / {{ $log['status'] }}</p><p class="break-words text-gray-700 dark:text-gray-200">{{ $log['mapel'] ?? '' }}</p>@if($log['reason'] ?? '')<p class="mt-1 break-words text-red-700 dark:text-red-300">{{ $log['reason'] }}</p>@endif</div>@empty<p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada data ketidakhadiran.</p>@endforelse
                    @else
                        <div class="grid min-w-0 grid-cols-2 gap-2 md:grid-cols-3">
                            @foreach($dates as $mobileDate)
                                @php
                                    $day = $rangeKind === 'bulanan' ? ($student->statuses[$mobileDate] ?? []) : ($student->daily_logs[$mobileDate] ?? []);
                                    $dayCode = $day['code'] ?? '-';
                                    $dayLabel = $dayCode === '-' && ($day['is_libur'] ?? false) ? 'Libur' : ($statusLabels[$dayCode] ?? $dayCode);
                                    $dateLabel = $rangeKind === 'bulanan' ? $mobileDate.'/'.$month : \Carbon\Carbon::parse($mobileDate)->format('d/m/Y');
                                @endphp
                                <details class="min-w-0 rounded-lg border border-gray-200 p-2 dark:border-gray-600"><summary class="min-h-12 cursor-pointer py-2 text-sm text-gray-800 dark:text-gray-200"><span class="font-semibold tabular-nums">{{ $dateLabel }}</span><span class="mt-1 block break-words text-xs">{{ $dayLabel }}</span></summary>
                                    @if($day['reason'] ?? '')<p class="mt-2 break-words text-xs leading-5 text-red-700 dark:text-red-300">{{ $day['reason'] }}</p>@endif
                                    @if(($rangeKind === 'bulanan' && $viewMode === 'detail_harian') || ($rangeKind === 'periode' && $viewMode === 'detail_harian_sesi'))
                                        <div class="mt-2 space-y-1">@forelse($day['counts'] ?? [] as $code => $value)@if($value > 0)<p class="text-xs leading-5 text-gray-600 dark:text-gray-300">{{ $statusLabels[$code] ?? $code }}: {{ $value }} sesi</p>@endif @empty<p class="text-xs text-gray-500 dark:text-gray-400">Belum ada sesi.</p>@endforelse</div>
                                    @endif
                                </details>
                            @endforeach
                        </div>
                    @endif
                    @if($rangeKind === 'tahunan')
                        <div class="space-y-2">@forelse($student->details as $log)<p class="break-words rounded-lg bg-gray-50 p-3 text-sm leading-6 text-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ \Carbon\Carbon::parse($log['date'])->format('d/m/Y') }} / {{ $log['status'] }}@if($log['reason'] ?? '')<br>{{ $log['reason'] }}@endif</p>@empty<p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada data ketidakhadiran.</p>@endforelse</div>
                    @endif
                </div>
            </details>
        </article>
    @empty<div class="rounded-xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800">Tidak ada data siswa sesuai filter.</div>@endforelse
</div>
