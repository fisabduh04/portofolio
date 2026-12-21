---
paths:
  - 'resources/views/absensi/rekap*.blade.php'
---

# Views Absensi

## UI rekap harian memakai data yang sudah dihitung Laravel
Perapian rekap harian hanya pada presentasi: kartu siswa di layar kecil, tabel desktop, filter form dan dialog sesi. Gunakan daily_status, stats, details dan keterangan yang disiapkan Laravel tanpa menghitung ulang verdict atau mengubah query, izin maupun ekspor. Dialog sesi berada di luar data-live-recap-content; tombol data-recap-session memakai event delegation agar tetap bekerja setelah polling. Tetap tampilkan jumlah sesi dan keterangan presensi yang relevan di mode sederhana maupun detail.

## UI rekap harian memakai data yang sudah dihitung Laravel
Perapian UI berlaku pada rekap harian, bulanan, tahunan dan periode: kartu siswa untuk layar kecil, tabel desktop, filter form dan rincian yang dapat diperluas. Gunakan daily_status, stats, total, daily_total, statuses, months, daily_logs dan details dari Laravel; jangan mengubah verdict, query, izin atau ekspor untuk perubahan tampilan. Penjumlahan Hadir/Telat pada tampilan mengikuti formula tabel lama per mode. Dialog sesi harian berada di luar data-live-recap-content dengan event delegation. Pertahankan polling dan rincian alasan status.

## Rekap tetap tabel pada semua ukuran layar
Menggantikan aturan kartu siswa sebelumnya: pengguna menolak perubahan rekap menjadi card. Harian, bulanan, tahunan dan periode harus tetap tabel termasuk pada ponsel. Perbaikan responsif tidak boleh mengganti tabel menjadi kartu. Pertahankan perhitungan, izin, ekspor dan polling yang ada.

## Responsif rekap mempertahankan komponen sesuai fungsi
Ringkasan statistik tetap kartu dan filter tetap form; hanya data siswa/presensi berupa tabel. Responsif memakai area geser horizontal berlabel dan dapat difokuskan, kolom nama membungkus dengan lebar terbatas dan tetap terlihat, serta kontrol sentuh yang cukup besar. Pertahankan kelas overflow-x-auto pada area geser karena polling memakai kelas itu untuk memulihkan scrollLeft setelah pembaruan. Gaya bersama dibatasi dalam recap-page agar halaman lain tidak berubah.

## Timeline harian memakai tombol sesi yang terbaca di ponsel
Jangan gunakan garis w-2 dan teks status tersembunyi untuk timeline di ponsel. Tampilkan jam dari data sesi dan status lengkap dalam tombol minimal 44px di dalam sel tabel. Ketukan membuka dialog sesi yang sudah ada melalui data-recap-session dengan JSON ter-escape; hindari handler onclick dengan interpolasi teks. Dialog berada di luar region polling agar tetap terbuka saat data diperbarui.
