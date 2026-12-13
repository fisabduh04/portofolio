<!DOCTYPE html>
<html lang="id">
<x-layout.header title="QR Buku Tamu Sekolah" />
<body class="min-h-screen bg-gray-50 px-4 py-8 text-gray-900 print:bg-white">
    <div class="mx-auto mb-5 flex max-w-xl flex-wrap justify-between gap-3 print:hidden"><a href="{{ route('buku-tamu.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-blue-700">← Buku Tamu</a><div class="flex gap-2"><a download="qr-buku-tamu.svg" href="{{ $qr }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium">Unduh QR</a><button type="button" onclick="window.print()" class="min-h-11 rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white">Cetak poster</button></div></div>
    <main class="mx-auto max-w-xl rounded-2xl border border-gray-200 bg-white p-7 text-center shadow-sm print:border-0 print:shadow-none sm:p-10">
        <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">{{ $sekolah->nama_sekolah ?? 'Sekolah' }}</p>
        <h1 class="mt-5 text-3xl font-bold">Buku Tamu Digital</h1><p class="mt-3 text-base text-gray-600">Selamat datang. Silakan pindai untuk mengisi kunjungan.</p>
        <img src="{{ $qr }}" alt="QR formulir buku tamu sekolah" class="mx-auto my-6 size-72 max-w-full">
        <ol class="mx-auto max-w-xs space-y-3 text-left text-sm leading-6 text-gray-700"><li>1. Buka kamera HP dan pindai QR.</li><li>2. Isi identitas, tujuan, dan keperluan.</li><li>3. Laporkan kedatangan dan kepulangan kepada petugas.</li></ol>
        <p class="mt-7 rounded-xl bg-blue-50 p-4 text-sm font-medium text-blue-900">Tidak membawa HP? Petugas siap membantu mengisi buku tamu.</p>
        <p class="mt-6 break-all text-xs text-gray-500">{{ $url }}</p><p class="mt-3 text-xs text-gray-500">Formulir dapat diakses tanpa akun. Pencatatan bukan izin masuk.</p>
    </main>
</body>
</html>
