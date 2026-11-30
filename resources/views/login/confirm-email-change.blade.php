<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Konfirmasi email akun sekolah</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-gray-50 px-4 py-12 text-gray-900 dark:bg-gray-900 dark:text-white">
    <main class="mx-auto max-w-lg rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-8">
        @if($confirmed)
            <h1 class="text-xl font-semibold">Email login berhasil diperbarui</h1>
            <p class="mt-4 text-sm leading-6 text-gray-600 dark:text-gray-300">Email baru telah dikonfirmasi dan disimpan pada akun serta data pegawai. Gunakan email baru dan password Anda yang tetap sama untuk login.</p>
            <a href="{{ rtrim(config('app.url'), '/') . route('login', [], false) }}" class="mt-6 inline-flex rounded-lg bg-blue-700 px-5 py-3 text-sm font-medium text-white hover:bg-blue-800">Ke halaman login</a>
        @else
            <h1 class="text-xl font-semibold">Konfirmasi email login baru</h1>
            <p class="mt-4 text-sm leading-6 text-gray-600 dark:text-gray-300">Pengelola mengajukan alamat berikut sebagai email login akun sekolah Anda:</p>
            <p class="mt-3 break-all rounded-lg bg-gray-50 p-3 font-medium dark:bg-gray-700">{{ $pending->new_email }}</p>
            <p class="mt-4 text-sm leading-6 text-gray-600 dark:text-gray-300">Klik konfirmasi hanya jika perubahan ini sesuai. Membuka halaman ini belum mengganti email. Anda tidak perlu memasukkan password.</p>
            <form method="POST" action="{{ $confirmationUrl }}" class="mt-6">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-blue-700 px-5 py-3 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">Konfirmasi email baru</button>
            </form>
            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Jika tidak mengenali permintaan ini, tutup halaman dan hubungi pengelola sekolah.</p>
        @endif
    </main>
</body>
</html>
