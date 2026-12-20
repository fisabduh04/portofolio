<x-layout.public-page title="Tentang aplikasi" description="Arsip Dokumen Sekolah: fungsi aplikasi, penggunaan Google Drive, serta informasi privasi layanan administrasi sekolah.">
    <section aria-labelledby="tentang-layanan">
        <h2 id="tentang-layanan">Arsip Dokumen Sekolah</h2>
        <p>Arsip Dokumen Sekolah merupakan bagian dari sistem informasi sekolah yang dikelola oleh {{ $sekolah->nama_sekolah ?? 'pengelola sekolah' }}. Aplikasi membantu petugas mengelola administrasi siswa, pegawai, presensi, dan arsip dokumen sesuai kewenangan masing-masing.</p>
        <p>Informasi ini berlaku untuk instalasi aplikasi sekolah yang sedang Anda akses. Setiap sekolah mengelola identitas, data, serta akun penyimpanannya sendiri.</p>
    </section>
    <section aria-labelledby="fitur-layanan">
        <h2 id="fitur-layanan">Apa yang dapat dilakukan?</h2>
        <ul>
            <li>Mencatat dan memperbarui data administrasi siswa serta pegawai.</li>
            <li>Mengelola presensi dan laporan kegiatan sekolah sesuai akses pengguna.</li>
            <li>Mengunggah, meninjau, mengunduh, dan mengelola arsip dokumen sekolah.</li>
            <li>Mencatat kunjungan melalui buku tamu dengan foto dan tanda tangan opsional.</li>
        </ul>
    </section>
    <section aria-labelledby="integrasi-drive">
        <h2 id="integrasi-drive">Mengapa aplikasi meminta akses Google Drive?</h2>
        <p>Administrator menghubungkan akun Google sekolah agar aplikasi dapat menyimpan arsip dokumen serta dokumentasi buku tamu di Google Drive. Akun Google digunakan untuk penyimpanan arsip, sedangkan pengguna tetap masuk melalui akun aplikasi sekolah.</p>
        <p>Izin Drive dibatasi pada berkas yang dibuat atau secara khusus diizinkan untuk aplikasi ini. Aplikasi tidak meminta akses Gmail, kontak, atau seluruh isi Drive. Dokumen hanya dapat diakses melalui aplikasi oleh pengguna yang berwenang; halaman informasi ini tidak membuka arsip kepada publik.</p>
    </section>
    <section aria-labelledby="bantuan-layanan">
        <h2 id="bantuan-layanan">Bantuan dan pengelola</h2>
        <p>Untuk bantuan penggunaan, koreksi data, atau pertanyaan tentang privasi, hubungi operator atau tata usaha sekolah melalui kanal resmi sekolah. Petugas akan memeriksa identitas dan kewenangan pemohon sebelum memberikan akses atau mengubah data.</p>
        <p>Baca <a href="{{ route('public.privacy') }}" class="font-medium text-blue-700 underline underline-offset-4 dark:text-blue-300">kebijakan privasi</a> untuk mengetahui penggunaan data dan <a href="{{ route('public.terms') }}" class="font-medium text-blue-700 underline underline-offset-4 dark:text-blue-300">ketentuan layanan</a> sebelum memakai aplikasi.</p>
    </section>
</x-layout.public-page>
