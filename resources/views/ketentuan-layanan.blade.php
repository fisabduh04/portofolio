<x-layout.public-page title="Ketentuan layanan" description="Ketentuan penggunaan Arsip Dokumen Sekolah: akses akun, tanggung jawab pengguna, pengelolaan arsip, dan bantuan sekolah.">
    <section>
        <h2>1. Tujuan dan cakupan layanan</h2>
        <p>Arsip Dokumen Sekolah merupakan bagian dari layanan administrasi {{ $sekolah->nama_sekolah ?? 'pengelola sekolah' }}. Ketentuan ini berlaku untuk instalasi aplikasi sekolah yang sedang Anda akses, termasuk arsip, presensi, dan buku tamu.</p>
    </section>
    <section>
        <h2>2. Akun dan kewenangan</h2>
        <p>Fitur pengelolaan hanya digunakan oleh pemegang akun yang ditetapkan sekolah sesuai peran dan tugasnya. Jaga kerahasiaan password, keluar setelah menggunakan perangkat bersama, dan laporkan dugaan akses tanpa izin kepada pengelola. Jangan menggunakan akun orang lain atau mencoba mengakses data di luar kewenangan.</p>
        <p>Halaman informasi dan formulir buku tamu tertentu dapat diakses tanpa login. Pengisian buku tamu tidak dengan sendirinya menjadi izin masuk sekolah.</p>
    </section>
    <section>
        <h2>3. Tanggung jawab atas data dan berkas</h2>
        <p>Masukkan data yang benar dan unggah berkas yang memang diperlukan untuk tugas sekolah serta berhak Anda kelola. Jangan mengunggah malware, membagikan data pribadi tanpa kewenangan, atau menggunakan layanan untuk kegiatan yang melanggar hukum. Pengguna perlu memeriksa hasil pencatatan sebelum mengandalkannya untuk keputusan administrasi.</p>
    </section>
    <section>
        <h2>4. Google Drive dan pengelolaan arsip</h2>
        <p>Koneksi Google Drive dilakukan oleh administrator dengan akun sekolah yang ditetapkan. Koneksi ini tidak mewajibkan setiap pengguna menghubungkan akun Google pribadinya. Ketersediaan arsip bergantung pada izin akun Google, kondisi berkas, kapasitas penyimpanan, dan koneksi layanan.</p>
        <p>Perubahan isi, kepemilikan, akses berbagi, atau lokasi Sampah langsung di Drive dapat membuat aplikasi menolak akses arsip. Koordinasikan perubahan dengan pengelola. Penghapusan permanen berkas tidak dapat dipulihkan melalui aplikasi; periksa pilihan dokumen sebelum mengonfirmasi tindakan tersebut.</p>
    </section>
    <section>
        <h2>5. Gangguan dan pembatasan akses</h2>
        <p>Layanan dapat mengalami gangguan jaringan, pemeliharaan, atau pembatasan permintaan. Jika unggahan belum terkonfirmasi, periksa daftar dokumen atau hubungi petugas sebelum mengulangi agar tidak terjadi duplikasi. Sekolah dapat membatasi atau menonaktifkan akun sesuai kewenangan dan kebutuhan pengamanan layanan.</p>
    </section>
    <section>
        <h2>6. Privasi, bantuan, dan perubahan</h2>
        <p>Penggunaan data dijelaskan dalam <a href="{{ route('public.privacy') }}" class="text-blue-700 underline underline-offset-4 dark:text-blue-300">kebijakan privasi</a>. Untuk bantuan, keberatan, atau pertanyaan tentang ketentuan ini, hubungi operator atau tata usaha melalui kanal resmi sekolah. Ketentuan dapat diperbarui seiring perubahan layanan; tanggal pembaruan ditampilkan di halaman ini.</p>
    </section>
</x-layout.public-page>
