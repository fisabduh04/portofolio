@props(['title', 'description'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title }} | Arsip Dokumen Sekolah</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:rounded-lg focus:bg-white focus:p-3 focus:text-blue-700">Lewati ke isi halaman</a>
    <header class="border-b border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-8">
            <a href="{{ route('public.about') }}" class="rounded text-lg font-bold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600">Arsip Dokumen Sekolah</a>
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600">Masuk aplikasi</a>
        </div>
    </header>
    <main id="konten" class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14">
        <div class="mb-8 border-b border-gray-200 pb-7 dark:border-gray-700">
            <p class="mb-3 text-sm font-semibold text-blue-700 dark:text-blue-300">{{ $sekolah->nama_sekolah ?? 'Sistem Informasi Sekolah' }}</p>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Diperbarui pada 20 Desember 2026</p>
        </div>
        <div class="space-y-8 text-base leading-7 text-gray-700 dark:text-gray-300 [&_h2]:mb-3 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-gray-900 dark:[&_h2]:text-white [&_p+p]:mt-3 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-6">
            {{ $slot }}
        </div>
    </main>
    <footer class="border-t border-gray-200 bg-white px-5 py-6 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
        <x-policy-links />
        <p class="mt-3 text-center text-xs leading-5">Informasi layanan administrasi sekolah. Data siswa, pegawai, dan dokumen tidak ditampilkan di halaman publik ini.</p>
    </footer>
</body>
</html>
