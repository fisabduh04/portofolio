<!DOCTYPE html>
<html lang="id">
<x-layout.header title="Buku Tamu Sekolah" />
<body class="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-white">
    <main class="mx-auto w-full min-w-0 max-w-3xl px-3 py-5 sm:px-6 sm:py-10">
        <header class="mb-7 text-center">
            <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-900 dark:text-blue-200">Layanan Kunjungan</span>
            <h1 class="mt-4 break-words text-2xl font-bold sm:text-3xl tracking-tight">{{ \App\Models\BukuTamu::TYPES[$jenis] }}</h1>
            <p class="mt-2 font-medium">{{ $sekolah->nama_sekolah ?? 'Sekolah' }}</p>
            <p class="mt-3 text-sm leading-6 text-gray-500 dark:text-gray-400">Silakan isi buku tamu. Tidak perlu akun. Jika membutuhkan bantuan, hubungi petugas penerima tamu.</p>
        </header>
        @if(session('receipt'))
            <section role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 p-5 text-green-900 dark:border-green-800 dark:bg-green-950 dark:text-green-100">
                <h2 class="font-semibold">Kunjungan berhasil dicatat</h2>
                <p class="mt-2 break-all text-xs">Kode: {{ session('receipt') }}</p>
                <p class="mt-2 text-sm leading-6">Silakan melapor kepada petugas untuk pemeriksaan dan arahan. Pengisian formulir bukan izin masuk. Saat pulang, lapor kembali untuk pencatatan jam keluar.</p>
                @if(session('photo_warning'))<p class="mt-2 text-sm font-medium">Foto belum tersimpan. Kunjungan tetap tercatat; beri tahu petugas untuk memeriksa dokumentasinya.</p>@endif
                @if(session('signature_warning'))<p class="mt-2 text-sm font-medium">Tanda tangan belum tersimpan. Kunjungan tetap tercatat; beri tahu petugas untuk memeriksa dokumentasinya.</p>@endif
            </section>
        @endif
        <section class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-8">
            <h2 class="text-xl font-semibold">Formulir kunjungan</h2>
            <p class="mb-6 mt-2 text-sm text-gray-500 dark:text-gray-400">Waktu kedatangan dicatat otomatis saat dikirim. Kolom * wajib diisi.</p>
            <form action="{{ route('buku-tamu.public.store') }}" method="POST" enctype="multipart/form-data" class="min-w-0 space-y-6">
                @csrf
                @include('buku-tamu._fields', ['visit' => $visit, 'pegawai' => $pegawai, 'public' => true, 'editing' => false, 'submissionKey' => $submissionKey])
                <button class="min-h-12 w-full rounded-xl bg-blue-700 px-5 py-3 font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300" type="submit">Catat kunjungan</button>
            </form>
        </section>
        <p class="mt-6 text-center text-xs leading-5 text-gray-500">Gunakan formulir ini ketika berada di sekolah. Data tamu lain tidak dapat dilihat melalui halaman ini.</p>
    </main>
</body>
</html>
