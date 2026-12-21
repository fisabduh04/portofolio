<x-layout.layout>
    <x-breadcrumb :breadcrumbs="[['name' => \App\Models\BukuTamu::TYPES[$jenis], 'href' => route('buku-tamu.index', ['jenis' => $jenis])], ['name' => 'Detail Kunjungan', 'href' => '#']]" />
    <section class="mt-4 min-w-0 space-y-5 text-gray-900 dark:text-white">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><h2 class="break-words text-xl font-bold sm:text-2xl">{{ $visit->nama }}</h2><p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ \App\Models\BukuTamu::CATEGORIES[$visit->kategori] }} · {{ \App\Models\BukuTamu::STATUSES[$visit->status] }}</p></div><a href="{{ route('buku-tamu.edit', $visit) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold dark:border-gray-600 dark:bg-gray-800">Koreksi data</a></header>
        @if(session('success'))<div role="status" class="rounded-xl bg-green-50 p-4 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">{{ session('success') }}</div>@endif
        @if(session('error') || $errors->any())<div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ session('error') ?: $errors->first() }}</div>@endif
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div class="min-w-0 space-y-5">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="text-base font-semibold">Informasi kunjungan</h2>
                    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach(['Jenis buku tamu' => \App\Models\BukuTamu::TYPES[$jenis], 'Nama instansi' => $visit->instansi, 'Alamat' => $visit->alamat, 'Asal (catatan lama)' => $visit->asal, 'Nama wali siswa' => $visit->nama_wali, 'Kelas siswa' => $visit->kelas_siswa, 'Telepon' => $visit->telepon, 'Tujuan' => $visit->tujuan, 'Jumlah orang' => $visit->jumlah_orang, 'Sumber pengisian' => $visit->sumber === 'petugas' ? 'Dibantu petugas' : 'Mandiri / QR', 'Petugas pencatat' => $visit->creator?->name] as $label => $value)<div class="min-w-0"><dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 break-all text-sm">{{ $value ?: '—' }}</dd></div>@endforeach
                    </dl>
                    <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700"><h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Keperluan</h3><p class="mt-2 whitespace-pre-line break-words text-sm leading-6">{{ $visit->keperluan }}</p></div>
                    @if($visit->catatan_petugas)<div class="mt-4 rounded-lg bg-gray-50 p-4 dark:bg-gray-900"><h3 class="text-xs font-medium text-gray-500 dark:text-gray-400">Catatan internal petugas</h3><p class="mt-2 whitespace-pre-line break-words text-sm">{{ $visit->catatan_petugas }}</p></div>@endif
                    <p class="mt-5 break-all text-xs text-gray-500">{{ $visit->reference() }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="font-semibold">Riwayat perubahan</h2>
                    <ol class="mt-4 divide-y divide-gray-100 dark:divide-gray-700">@foreach($logs as $log)<li class="py-3 text-sm"><p class="font-medium">{{ ucfirst(str_replace('_', ' ', $log->action)) }} · {{ $log->user?->name ?? 'Pengisian mandiri' }}</p><p class="mt-1 text-xs text-gray-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</p>@foreach($log->changes ?? [] as $field => $change)<p class="mt-2 break-words text-xs leading-5 text-gray-600 dark:text-gray-300">{{ str_replace('_', ' ', $field) }}: {{ $change['before'] ?? '—' }} → {{ $change['after'] ?? '—' }}</p>@endforeach</li>@endforeach</ol>
                    {{ $logs->links() }}
                </div>
            </div>
            <div class="min-w-0 space-y-5">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="font-semibold">Penerimaan dan kepulangan</h2>
                    <dl class="mt-4 space-y-4 text-sm">@foreach(['Datang' => [$visit->datang_at, null], 'Diterima' => [$visit->diterima_at, $visit->receiver?->name], 'Keluar' => [$visit->keluar_at, $visit->completer?->name]] as $label => [$time, $actor])<div><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1">{{ $time?->format('d/m/Y H:i:s') ?? 'Belum dicatat' }} @if($actor)<span class="mt-1 block text-xs text-gray-500">{{ $actor }}</span>@endif</dd></div>@endforeach</dl>
                    @if($visit->status === 'menunggu')<form method="POST" action="{{ route('buku-tamu.receive', $visit) }}" class="mt-5">@csrf<button type="submit" class="min-h-11 w-full rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">Terima tamu</button><p class="mt-2 text-xs leading-5 text-gray-500">Tekan setelah petugas memeriksa identitas dan tujuan kunjungan.</p></form>@endif
                    @if($visit->status === 'diterima')
                        <button type="button" onclick="document.getElementById('guest-checkout-dialog').showModal()" class="mt-5 min-h-11 w-full rounded-lg bg-green-700 px-4 text-sm font-semibold text-white hover:bg-green-800">Selesaikan kunjungan</button>
                        <p class="mt-2 text-xs leading-5 text-gray-500">Tekan ketika tamu melapor pulang. Jam keluar dicatat dari server.</p>
                        <dialog id="guest-checkout-dialog" aria-labelledby="guest-checkout-title" class="m-auto w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 text-gray-900 shadow-xl backdrop:bg-gray-900/60 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                            <h2 id="guest-checkout-title" class="text-lg font-semibold">Konfirmasi kepulangan tamu</h2>
                            <p class="mt-3 text-sm leading-6">Pastikan tamu sudah melapor pulang. Jam keluar akan dicatat sekarang dan tidak berubah jika tombol dikirim ulang.</p>
                            <form method="POST" action="{{ route('buku-tamu.complete', $visit) }}" class="mt-5 flex flex-wrap justify-end gap-3">@csrf<button type="button" onclick="this.closest('dialog').close()" class="min-h-11 rounded-lg border border-gray-300 px-4 text-sm dark:border-gray-600">Batal</button><button type="submit" class="min-h-11 rounded-lg bg-green-700 px-4 text-sm font-semibold text-white">Ya, catat jam keluar</button></form>
                        </dialog>
                    @endif
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="font-semibold">Foto dokumentasi</h2>
                    @if($visit->photo_status === 'ready')<img src="{{ route('buku-tamu.photo', $visit) }}" alt="Dokumentasi kunjungan" loading="lazy" class="mt-4 max-h-80 w-full rounded-lg object-contain">@elseif($visit->photo_status)<p class="mt-3 text-sm leading-6 text-amber-800 dark:text-amber-200">Foto belum tersedia. Status: {{ $visit->photo_status === 'failed' ? 'unggahan gagal' : 'unggahan belum dikonfirmasi' }}. Catatan kunjungan tetap tersimpan.</p>@if($visit->photo_file_id)<form method="POST" action="{{ route('buku-tamu.photo.recover', $visit) }}" class="mt-3">@csrf<button class="min-h-11 w-full rounded-lg border border-gray-300 px-3 text-sm font-medium dark:border-gray-600">Periksa ulang foto di Drive</button></form>@endif @else<p class="mt-3 text-sm text-gray-500">Tidak ada foto. Dokumentasi bersifat opsional.</p>@endif
                    <p class="mt-3 text-xs leading-5 text-gray-500">Dokumentasi privat, tanpa pengenalan wajah. Jangan membagikan foto di luar kebutuhan administrasi sekolah.</p>
                    @if(! $visit->photo_file_id && $visit->photo_status !== 'uploading')
                        <form method="POST" action="{{ route('buku-tamu.photo.store', $visit) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                            @csrf
                            <label for="additional-photo" class="block text-sm font-medium">Tambahkan foto dokumentasi</label>
                            <input id="additional-photo" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required class="block w-full rounded-lg border border-gray-300 text-sm dark:border-gray-600">
                            <p class="text-xs text-gray-500">Maksimal 2 MB dan 2048 × 2048 piksel.</p>
                            <label class="flex items-start gap-2 text-xs leading-5"><input type="checkbox" name="photo_consent" value="1" required class="mt-1 rounded border-gray-300"><span>Tamu mengetahui dan menyetujui dokumentasi foto ini.</span></label>
                            <button class="min-h-11 w-full rounded-lg bg-blue-700 px-3 text-sm font-semibold text-white">Simpan foto</button>
                        </form>
                    @endif
                </div>
                @foreach($visit->jenis === 'bk' ? ['signature' => 'Tanda tangan siswa', 'guardian_signature' => 'Tanda tangan wali siswa'] : ['signature' => 'Tanda tangan tamu'] as $signaturePrefix => $signatureLabel)
                    @php($signatureParameters = ['bukuTamu' => $visit, 'penanda_tangan' => $signaturePrefix === 'guardian_signature' ? 'wali' : 'tamu'])
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h2 class="font-semibold">{{ $signatureLabel }}</h2>
                        @if($visit->{$signaturePrefix.'_status'} === 'ready')
                            <img src="{{ route('buku-tamu.signature', $signaturePrefix === 'signature' ? $visit : $signatureParameters) }}" alt="Dokumentasi {{ strtolower($signatureLabel) }}" loading="lazy" class="mt-4 w-full rounded-lg border border-gray-200 bg-white">
                        @elseif($visit->{$signaturePrefix.'_status'})
                            <p class="mt-3 text-sm leading-6 text-amber-800 dark:text-amber-200">Tanda tangan belum tersedia. Status: {{ $visit->{$signaturePrefix.'_status'} === 'failed' ? 'unggahan gagal' : 'unggahan belum dikonfirmasi' }}. Catatan kunjungan tetap tersimpan.</p>
                            @if($visit->{$signaturePrefix.'_file_id'})<form method="POST" action="{{ route('buku-tamu.signature.recover', $signaturePrefix === 'signature' ? $visit : $signatureParameters) }}" class="mt-3">@csrf<button class="min-h-11 w-full rounded-lg border border-gray-300 px-3 text-sm font-medium dark:border-gray-600">Periksa tanda tangan di Drive</button></form>@endif
                        @else
                            <p class="mt-3 text-sm text-gray-500">Tidak ada tanda tangan. Pengisian bersifat opsional.</p>
                        @endif
                        <p class="mt-3 text-xs leading-5 text-gray-500">Dokumentasi privat, bukan tanda tangan elektronik tersertifikasi. Tanda tangan tersimpan tidak dapat ditimpa melalui koreksi data kunjungan.</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layout.layout>
