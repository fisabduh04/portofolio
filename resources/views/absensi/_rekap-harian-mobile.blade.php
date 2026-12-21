<div class="space-y-3 xl:hidden" data-daily-recap-mobile>
    <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-gray-600 dark:text-gray-300"><p class="font-medium">{{ $selectedKelas->kelas }} / {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</p><p>{{ $rekapData->count() }} siswa</p></div>
    @forelse($rekapData as $data)
        @php
            $mobileStatus = $data->daily_status === 'Telat' ? 'Hadir' : $data->daily_status;
            $mobileBadge = match ($mobileStatus) {
                'Hadir' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                'Alpha' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                'Sakit' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
                'Izin' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                'Pulang' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
                default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200',
            };
        @endphp
        <article class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex min-w-0 items-start justify-between gap-3"><h2 class="min-w-0 break-words text-base font-semibold text-gray-900 dark:text-white">{{ $data->nama }}</h2><span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $mobileBadge }}">{{ $mobileStatus }}</span></div>
            @if($data->keterangan ?? '')<p class="mt-2 break-words text-sm leading-6 text-red-700 dark:text-red-300">{{ $data->keterangan }}</p>@endif
            @if($viewMode === 'detail')
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Jumlah sesi per status</p>
                <dl class="mt-2 grid grid-cols-3 gap-2">@foreach(['Hadir', 'Sakit', 'Izin', 'Alpha', 'Pulang', 'Telat'] as $status)<div class="rounded-lg bg-gray-50 p-2 text-center dark:bg-gray-900"><dt class="text-xs text-gray-500 dark:text-gray-400">{{ $status }}</dt><dd class="mt-1 text-base font-semibold tabular-nums text-gray-900 dark:text-white">{{ $data->stats[$status] ?? 0 }}</dd></div>@endforeach</dl>
            @else
                <div class="mt-3 flex flex-wrap gap-2">@foreach(['Sakit', 'Izin', 'Alpha', 'Pulang', 'Telat'] as $status)@if(($data->stats[$status] ?? 0) > 0)<span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $data->stats[$status] }} sesi {{ $status }}</span>@endif @endforeach</div>
            @endif
            <details class="mt-3 border-t border-gray-100 pt-2 dark:border-gray-700">
                <summary class="min-h-11 cursor-pointer py-3 text-sm font-medium text-blue-700 dark:text-blue-300">Sesi presensi dan keterangan ({{ $data->details->count() }})</summary>
                <div class="mt-2 space-y-2">
                    @forelse($data->details as $log)
                        <button type="button" data-recap-session="{{ json_encode([$log->mapel, $log->guru, $log->jam_ke, $log->status, $log->catatan ?? '', $log->foto ?? '']) }}" class="flex min-h-12 w-full min-w-0 items-start justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:border-gray-600 dark:bg-gray-900">
                            <span class="min-w-0"><span class="block break-words text-sm font-medium text-gray-900 dark:text-white">{{ $log->mapel }}</span><span class="mt-1 block break-words text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $log->guru }} / Jam {{ $log->jam_ke }}</span><span class="mt-1 block text-xs font-medium text-blue-700 dark:text-blue-300">Lihat detail sesi</span></span>
                            <span class="shrink-0 text-xs font-semibold text-gray-700 dark:text-gray-200">{{ $log->status }}</span>
                        </button>
                    @empty<p class="py-2 text-sm text-gray-500 dark:text-gray-400">Belum ada sesi presensi.</p>@endforelse
                </div>
            </details>
        </article>
    @empty<div class="rounded-xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800">Tidak ada data siswa sesuai filter.</div>@endforelse
</div>
