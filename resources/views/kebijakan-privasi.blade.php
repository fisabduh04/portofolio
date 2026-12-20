<x-layout.public-page title="Kebijakan privasi" description="Penjelasan data yang diproses aplikasi sekolah, penggunaan Google Drive, pengamanan akses, penyimpanan, dan permintaan terkait data.">
    <section>
        <h2>1. Pengelola dan cakupan</h2>
        <p>Kebijakan ini menjelaskan pemrosesan data oleh Arsip Dokumen Sekolah dan sistem informasi {{ $sekolah->nama_sekolah ?? 'pengelola sekolah' }}. Cakupannya adalah instalasi aplikasi sekolah yang sedang Anda akses. Sekolah lain yang menggunakan aplikasi ini mengelola data dan akun penyimpanannya secara terpisah.</p>
    </section>
    <section>
        <h2>2. Data yang diproses dan tujuannya</h2>
        <ul>
            <li>Data akun, identitas, dan peran pengguna untuk autentikasi serta pembatasan akses.</li>
            <li>Data siswa, pegawai, kelas, jadwal, presensi, dan administrasi terkait untuk layanan serta laporan sekolah. Fitur presensi tertentu dapat memproses foto atau data pengenalan wajah.</li>
            <li>Berkas arsip yang diunggah, nama, jenis, ukuran, identitas pemilik, dan catatan pengelolaannya untuk penyimpanan dan pemeriksaan keutuhan dokumen.</li>
            <li>Data kunjungan dan riwayat penanganannya untuk buku tamu. Foto dan tanda tangan bersifat opsional dengan persetujuan tersendiri pada formulir.</li>
            <li>Cookie sesi, alamat IP, waktu permintaan, serta catatan teknis atau aktivitas yang diperlukan untuk menjalankan aplikasi, membatasi penyalahgunaan, dan menelusuri masalah.</li>
        </ul>
    </section>
    <section>
        <h2>3. Akses dan penggunaan data Google</h2>
        <p>Administrator menghubungkan akun Google sekolah untuk menyimpan arsip di Google Drive. Aplikasi menggunakan alamat email dan identitas akun Google untuk memastikan akun penyimpanan sesuai dengan sekolah yang menghubungkannya.</p>
        <p>Akses dibatasi pada berkas yang dibuat atau secara khusus diizinkan untuk aplikasi. Data tersebut digunakan untuk mengelola folder, menyimpan, menampilkan, mengunduh, dan menghapus arsip sesuai tindakan petugas yang berwenang.</p>
        <p>Data Google digunakan untuk fungsi arsip yang dijelaskan di sini, bukan untuk iklan, penjualan data, atau pelatihan model AI umum. Penggunaan dan pemindahan informasi yang diterima dari Google API mengikuti <a href="https://developers.google.com/terms/api-services-user-data-policy" class="text-blue-700 underline underline-offset-4 dark:text-blue-300">Google API Services User Data Policy</a>, termasuk ketentuan Limited Use.</p>
    </section>
    <section>
        <h2>4. Penyimpanan, penyedia layanan, dan akses petugas</h2>
        <p>Data administrasi dan metadata arsip disimpan pada server aplikasi. Berkas arsip dokumen serta dokumentasi buku tamu disimpan di Google Drive akun sekolah. Penyedia hosting dan Google memproses data sesuai fungsi layanan masing-masing dan kebijakan mereka.</p>
        <p>Aplikasi membatasi akses berdasarkan akun aktif, peran, dan kewenangan pengguna. Operator, administrator, atau petugas lain yang berwenang dapat memproses data untuk tugas sekolah. Berkas arsip tidak dimaksudkan sebagai tautan publik dan tidak ditampilkan pada halaman pengenalan atau kebijakan ini.</p>
    </section>
    <section>
        <h2>5. Masa simpan dan penghapusan</h2>
        <p>Data disimpan untuk kebutuhan administrasi dan arsip sekolah. Belum ada penghapusan otomatis berdasarkan umur untuk seluruh data dan dokumen; masa simpan perlu dikoordinasikan dengan pengelola sekolah sesuai jenis arsip dan kewajiban yang berlaku.</p>
        <p>Memindahkan dokumen ke Sampah aplikasi tidak sama dengan menghapus permanen berkas di Drive. Penghapusan permanen tersedia bagi petugas dengan kewenangan yang sesuai. Permintaan penghapusan atau koreksi akan diperiksa oleh sekolah, termasuk kebutuhan mempertahankan catatan administrasi dan riwayatnya.</p>
    </section>
    <section>
        <h2>6. Pencabutan izin Google dan permintaan terkait data</h2>
        <p>Pemilik akun Google dapat mencabut akses aplikasi melalui <a href="https://myaccount.google.com/connections" class="text-blue-700 underline underline-offset-4 dark:text-blue-300">pengaturan koneksi akun Google</a>. Pencabutan izin menghentikan akses berikutnya, tetapi tidak otomatis menghapus berkas yang telah disimpan di Drive atau catatan administrasi pada server sekolah.</p>
        <p>Untuk meminta akses, koreksi, penghapusan data tersimpan, maupun melaporkan dugaan penyalahgunaan, hubungi operator atau tata usaha melalui kanal resmi sekolah. Jangan mengirim password. Sekolah perlu memverifikasi identitas dan kewenangan pemohon sebelum memproses permintaan.</p>
    </section>
    <section>
        <h2>7. Perubahan kebijakan</h2>
        <p>Kebijakan ini dapat diperbarui ketika fungsi aplikasi atau praktik pemrosesan data berubah. Tanggal pembaruan dicantumkan di halaman ini. Hubungi pengelola sekolah jika ada bagian yang perlu dijelaskan.</p>
    </section>
</x-layout.public-page>
