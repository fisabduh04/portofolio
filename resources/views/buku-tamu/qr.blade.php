<!DOCTYPE html>
<html lang="id">
<x-layout.header title="QR Buku Tamu Sekolah" />
<body class="min-h-screen bg-gray-100 px-4 py-6 text-gray-900 sm:py-10 print:bg-white print:p-0">
    <div class="mx-auto mb-5 flex max-w-2xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between print:hidden">
        <a href="{{ route('buku-tamu.index', ['jenis' => $jenis]) }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-gray-600 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600">
            <svg class="size-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m12 19-7-7 7-7m-7 7h14" /></svg>
            Kembali ke Buku Tamu
        </a>
        <div class="grid grid-cols-2 gap-2">
            <x-btn :href="$qr" download="qr-buku-tamu.svg" color="light" text="Unduh QR" class="min-h-11" />
            <x-btn type="button" onclick="window.print()" text="Cetak poster" class="min-h-11" />
        </div>
    </div>
    <main class="mx-auto max-w-2xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm print:max-w-none print:rounded-none print:border-0 print:shadow-none">
        <div class="h-2 bg-blue-700 print:hidden" aria-hidden="true"></div>
        <div class="px-5 py-8 text-center sm:px-12 sm:py-10 print:px-6 print:py-4">
            <header class="flex flex-col items-center">
                <img src="{{ $sekolah?->logo_url ?? asset('img/logo.png') }}" alt="Logo {{ $sekolah->nama_sekolah ?? 'sekolah' }}" width="88" height="88" class="size-20 object-contain sm:size-24 print:size-20">
                <p class="mt-4 max-w-lg text-sm font-semibold uppercase tracking-wide text-gray-700 sm:text-base print:mt-2">{{ $sekolah->nama_sekolah ?? 'Sekolah' }}</p>
                @if(filled($sekolah?->alamat))
                    <p class="mt-1 max-w-lg text-xs leading-5 text-gray-500">{{ $sekolah->alamat }}</p>
                @endif
                <div class="mt-6 w-12 border-t-2 border-blue-700 print:mt-3" aria-hidden="true"></div>
                <h1 class="mt-5 text-3xl font-bold tracking-tight sm:text-4xl print:mt-3 print:text-3xl">{{ \App\Models\BukuTamu::TYPES[$jenis] }}</h1>
                <p class="mt-3 max-w-sm text-sm leading-6 text-gray-600">Selamat datang. Silakan pindai kode QR untuk mengisi kunjungan Anda.</p>
            </header>

            <figure class="mx-auto mt-6 max-w-xs print:mt-4 print:max-w-64">
                <div class="rounded-2xl border-2 border-gray-900 bg-white p-4">
                    <img src="{{ $qr }}" alt="QR formulir buku tamu sekolah" width="288" height="288" class="mx-auto aspect-square w-full">
                </div>
                <figcaption class="mt-3 text-xs font-semibold uppercase tracking-widest text-gray-600">Pindai untuk mengisi buku tamu</figcaption>
            </figure>

            <ol class="mx-auto mt-7 max-w-sm space-y-3 text-left text-sm leading-6 text-gray-700 print:mt-4 print:space-y-2">
                @foreach(['Buka kamera HP dan arahkan ke kode QR.', 'Isi identitas, tujuan, dan keperluan kunjungan.', 'Lapor kepada petugas saat datang dan sebelum pulang.'] as $step)
                    <li class="flex items-start gap-3"><span aria-hidden="true" class="flex size-6 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-900">{{ $loop->iteration }}</span><span>{{ $step }}</span></li>
                @endforeach
            </ol>

            <aside class="mt-7 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm leading-6 text-blue-950 print:mt-4">
                <p class="font-semibold">Tidak membawa HP?</p>
                <p>Petugas siap membantu mengisi buku tamu.</p>
            </aside>
            <footer class="mt-6 border-t border-gray-200 pt-4">
                <p class="text-xs text-gray-500">Alamat formulir</p>
                <p class="mt-1 break-all text-xs font-medium text-gray-700">{{ $url }}</p>
                <p class="mt-3 text-xs leading-5 text-gray-500">Tanpa akun atau login. Pengisian buku tamu bukan izin masuk.</p>
            </footer>
        </div>
    </main>
</body>
</html>
