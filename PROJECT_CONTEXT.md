# Konteks bersama proyek

## Tanda tangan layar Buku Tamu (13 Desember 2026)

- Pengguna menyetujui penambahan tanda tangan opsional pada formulir mandiri dan manual, gambar dengan jari/pena/mouse dan tombol Hapus/Ulangi. Modul JavaScript tersendiri tanpa dependensi baru; kanvas 800×240, pointer capture, pembatasan 24 goresan/2000 titik, persetujuan terpisah, penghapusan goresan saat pagehide/reset. Tidak menyimpan tinta di localStorage. Koreksi data tidak dapat menimpa tanda tangan.
- Server hanya menerima JSON koordinat numerik terbatas (maksimal 100000 byte), menolak gambar/data URL, bentuk invalid/luar batas/terlalu pendek, dan menggambar PNG baru melalui GD. Database hanya menyimpan metadata Drive dan waktu persetujuan; raw signature dikecualikan dari flash input melalui bootstrap exceptions. Berkas privat di Arsip Dokumen Sekolah/Buku Tamu Sekolah/Tanda Tangan; endpoint lihat/pemulihan hanya operator/admin/kepala aktif dengan verifikasi kepemilikan, privasi, ukuran dan SHA-256. ID dicatat sebelum upload; kegagalan mempertahankan kunjungan/ID untuk rekonsiliasi, tanpa overwrite. Ini dokumentasi tulisan tangan, tanpa sertifikat elektronik.
- Verifikasi: 18 tes PHP tanda tangan lulus (127 assertions), 10 tes JS lulus. Empat regresi buku tamu publik/manual/foto/failure lulus secara gabungan; tes manual sempat gagal karena benturan rename cache Blade Windows saat dua proses PHP berjalan bersamaan, lalu lulus ulang sendiri (14 assertions). Jalankan suite PHP terkait secara berurutan jika berbagi compiled views di Windows. Pint, build Vite, route list, cache Blade dan diff whitespace berhasil. Tes memakai MySQL acak dan Drive palsu; belum uji browser sentuh/mouse fisik, Drive asli atau Hostinger.
- Migrasi baru `2026_12_13_104159_add_signature_documentation_to_buku_tamus_table` SUDAH dijalankan lokal; hanya menambah metadata tanda tangan, tidak mengubah data kunjungan lama. Hosting perlu menjalankan migrasi pending Buku Tamu dan tanda tangan saat mengambil branch ini. Aset build disertakan. Catatan ini menyertai commit/push ke branch `feature/buku-tamu-sekolah` sesuai alur uji client yang sudah diminta; periksa Git untuk hash/status remote akhir. Belum merge ke main/deploy hosting. ID sesi aktif tidak tersedia.

## Implementasi Buku Tamu Sekolah (13 Desember 2026)

- Branch `feature/buku-tamu-sekolah` dari main `eb7343e`. Pengguna menyepakati form publik lewat QR dan input manual petugas, foto opsional di Google Drive, menu/pengelolaan hanya operator/admin/kepala aktif; kemudian meminta analisis keamanan dan langsung push untuk uji client. Model BukuTamu/BukuTamuLog, controller, Form Requests, service, factory, tujuh view dan tes dibuat mengikuti MVC yang sudah ada.
- Publik hanya mengisi formulir tanpa direktori pegawai atau daftar tamu. Petugas dapat mencatat, mencari/filter, menerima tamu mandiri, menyelesaikan kunjungan, mengoreksi dengan riwayat, menambah foto belakangan, ekspor XLSX dan cetak/simpan PDF melalui browser. QR berisi URL formulir, dapat diunduh dan dicetak. Manual otomatis diterima; mandiri menunggu petugas. Checkout berulang mempertahankan jam keluar. Koreksi memakai version untuk menolak formulir usang.
- Keamanan: gate dan middleware seluruh endpoint privat termasuk foto/ekspor; CSRF default, token kiriman terikat sesi kedaluwarsa dua jam, idempotensi UUID unik/lock, honeypot, pembatasan 5 POST/menit dan 100/hari/IP serta 60/menit global. Source/aktor/status/waktu ditentukan server. Teks di-escape; ekspor memakai sel string untuk mencegah formula injection. Log aplikasi hanya ID kunjungan/aktor dan tipe kegagalan, tanpa isi pribadi/foto.
- Foto JPG/PNG/WebP maksimal 2 MB/2048px, persetujuan terpisah, di-encode ulang JPEG tanpa metadata. Drive memakai koneksi sekolah yang sudah ada, folder privat Buku Tamu Sekolah terpisah dari siswa/pegawai. Foto diakses melalui endpoint berotorisasi dengan verifikasi pemilik, privasi, ukuran dan SHA-256. Catatan kunjungan dan ID Drive disimpan sebelum upload, kegagalan tidak menghapus kunjungan, unggahan ambigu dapat diverifikasi ulang; berkas terhubung tidak ditimpa otomatis. Rule dicatat melalui Boost RecordRule ke `.ai/rules/general.md`/index.
- Verifikasi: 31 tes modul tercakup lulus secara gabungan (30 pada run penuh; satu assertion urutan JSON MySQL diperbaiki dan lulus ulang bersama tiga tes lain, 4 tes/41 assertions). Lima RoleGateConsistencyTest lulus (218 assertions). Termasuk CSRF nyata di luar bypass testing, seluruh peran bawah ditolak pada semua endpoint, spoofing field, spam, dedup, audit, XSS, formula Excel, Drive privat/failure/checksum dan pemulihan. PHP CLI lokal membutuhkan `php -d extension=php_zip.dll vendor/pestphp/pest/bin/pest ...` untuk membaca XLSX; tidak mengubah php.ini global. Pint, build Vite, route list, diff whitespace dan cache Blade berhasil. Tidak mengulang suite luas yang tidak terkait.
- Migrasi baru `2026_12_13_101712_create_buku_tamus_table` SUDAH dijalankan lokal (batch 15), hanya menambah buku_tamus/buku_tamu_logs; tanpa seed/data tamu palsu. Migrasi hosting BELUM dijalankan dan wajib saat deploy branch ini. Tidak ada dependensi baru. Aset CSS build disertakan. Pengujian menggunakan MySQL acak terisolasi dan Drive palsu, tidak mengunggah foto ke Drive asli.
- Batas verifikasi: belum ada browser terhubung untuk visual/HP; Drive asli, koneksi Hostinger dan uji client belum dilakukan. QR publik dapat disalin dan tidak membuktikan kehadiran fisik; petugas tetap memeriksa penerimaan. Masa simpan data/foto belum ditetapkan, tidak ada penghapusan otomatis. Foto gagal dengan ID tersimpan memerlukan rekonsiliasi, bukan overwrite. Pastikan HTTPS, APP_DEBUG=false dan koneksi Drive sekolah sebelum uji produksi. Tanda tangan layar belum diimplementasikan; pengguna menanyakannya setelah push, belum meminta implementasinya. ID sesi aktif tidak tersedia.
- Implementasi, tes dan aset build di-commit sebagai `b8f4ef8` dan berhasil dipush ke `origin/feature/buku-tamu-sekolah` dengan upstream; working tree bersih dan HEAD/upstream sama saat verifikasi (0/0). Belum merge ke main atau deploy hosting. Catatan hasil ini menyertai commit dokumentasi berikutnya.

## Branch Buku Tamu Sekolah (13 Desember 2026)

- Atas permintaan pengguna, branch lokal `feature/buku-tamu-sekolah` dibuat dan aktif dari main pada `eb7343e`. Main sudah berhasil dipush ke origin/main pada hash tersebut; fitur QR dan perbaikan wajah termasuk dalam dasar branch baru. Belum ada implementasi buku tamu, commit atau push branch baru.
- Verifikasi: working tree bersih sebelum perpindahan; git switch berhasil dan branch/HEAD diperiksa sesudahnya. Tidak menjalankan tes karena hanya membuat branch dan memperbarui handoff. Tidak mengubah hosting. ID sesi aktif tidak tersedia. Berikutnya: diskusikan alur dan kebutuhan Buku Tamu Sekolah sebelum implementasi.

## Gabungkan rilis QR dan wajah ke main (13 Desember 2026)

- Atas permintaan pengguna, setelah fetch GitHub dan memastikan working tree bersih, `main` dimajukan fast-forward dari `691a812` ke `fix/deteksi-wajah` pada `ec817ee`, tanpa konflik. Fitur QR, cakupan wajah piket dan label kelas ringkas kini termasuk di main. Branch aktif lokal main; branch fitur lama dipertahankan. Catatan ini menyertai push main yang diminta pengguna; periksa Git untuk hash akhir dan status remote.
- Verifikasi merge: main sebelumnya sama dengan origin/main dan merupakan ancestor branch fix; fast-forward berhasil. Tidak mengulang tes karena kode identik dengan rilis yang sudah diverifikasi (hasil rinci di bawah), tanpa resolusi konflik/perubahan implementasi. Tidak mengubah database lokal. ID sesi aktif tidak tersedia.
- Hosting belum dikonfirmasi pindah ke main; output terakhir menunjukkan fix/deteksi-wajah pada abc439e. Arahkan hosting fetch, maintenance, switch main dan pull --ff-only, Composer install lalu cache ulang dan up. Migrasi QR sudah sukses di hosting berdasarkan output sebelumnya; perpindahan ini tidak membutuhkan migrasi baru. Branch Buku Tamu belum dibuat; berikutnya buat dari main bila diminta.

## Ringkas pilihan kelas wajah piket (13 Desember 2026)

- Atas persetujuan pengguna, label dropdown menjadi Kelas dan placeholder Pilih kelas, dengan bantuan Hanya menampilkan siswa pada periode aktif. Opsi menampilkan nama kelas saja jika hanya satu periode aktif; jika beberapa periode aktif, tahun/semester tetap ditampilkan untuk membedakan. Nilai opsi tetap pasangan kelas/periode; validasi dan pencocokan tidak berubah.
- Verifikasi: dua tes tampilan bersyarat lulus (10 assertions), 48 tes JavaScript terkait lulus, Pint dan build Vite berhasil; aset hasil build diperbarui. Tidak ada uji visual browser/HP. Perubahan di-commit sebagai `9a802c1` dan berhasil dipush ke `origin/fix/deteksi-wajah` atas permintaan pengguna. Tes tidak diulang karena implementasi tidak berubah sesudah verifikasi. Hosting belum dikonfirmasi menarik pembaruan label ini. ID sesi aktif tidak tersedia.
- Output SSH terbaru pengguna mengonfirmasi hosting sudah beralih ke `fix/deteksi-wajah` pada `abc439e`. Output Composer/cache/up untuk deployment tersebut belum dikirim, jadi penyelesaian deployment dan fungsi browser belum dikonfirmasi.

## Pilihan cakupan wajah piket (13 Desember 2026)

- Di branch lokal `fix/deteksi-wajah`, menambahkan kartu UI responsif/mode gelap di atas kamera: Semua kelas (default) atau Kelas tertentu, pilihan pasangan kelas/periode aktif dan ringkasan cakupan. Hanya untuk piket; mapel tetap mengikuti jadwal. Pilihan dikunci selama deteksi/request/otomatis; jeda otomatis untuk mengganti, pilihan kelas kosong memblokir scan.
- Controller dan service memakai query penempatan aktif yang sama dari `kelas_siswas`, siswa aktif dan semua periode aktif. Pasangan kelas/periode divalidasi ulang setiap request dan membatasi kandidat serta penempatan hasil; pilihan tidak valid tidak memperluas pencarian. Euclidean, threshold, minimum-gap, logbook dan aturan absensi ulang dipertahankan. Tidak ada migrasi/dependensi baru. Rule dicatat melalui Boost RecordRule ke `.ai/rules/app.md`.
- Verifikasi: 41 tes regresi FaceAttendanceTest lulus (455 assertions), ditambah dua tes periode/empty-state yang dibuat setelah run pertama dimulai lulus (7 assertions): total 43 tes PHP/462 assertions. Seluruh 48 tes JavaScript terkait lulus. Database tes MySQL acak terisolasi; tidak mengubah database sekolah. Build Vite dan Pint berhasil; diff whitespace bersih. Tidak ada browser terhubung, visual dan kamera HP belum diperiksa. ID sesi aktif tidak tersedia.
- Atas permintaan pengguna, implementasi dan aset build di-commit sebagai `87f6cad` dan berhasil dipush ke `origin/fix/deteksi-wajah` dengan upstream. Push pertama gagal karena connection reset; percobaan ulang berhasil. Hosting belum mengambil fitur ini; terakhir masih branch QR. Deployment berikutnya: fetch/switch branch fix, Composer install sesuai lock, cache config/route/view ulang lalu up; tidak membutuhkan migrasi baru atau build npm di hosting. Tes tidak diulang untuk commit/push karena implementasi tidak berubah setelah verifikasi.

## Branch perbaikan deteksi wajah (13 Desember 2026)

- Atas permintaan pengguna, branch lokal `fix/deteksi-wajah` dibuat dari `feature/absensi-qr-code` pada `e8b70a3`, sehingga fitur QR tetap termasuk. Belum ada perubahan implementasi wajah, commit atau push branch baru.
- Perubahan handoff deployment yang sudah ada di `PROJECT_CONTEXT.md` dipertahankan. Verifikasi: Git berhasil berpindah branch dan status/HEAD diperiksa; tes aplikasi tidak dijalankan karena hanya membuat branch dan memperbarui handoff. ID sesi aktif tidak tersedia. Berikutnya: tentukan masalah deteksi wajah yang ingin diperbaiki.

## Deployment QR ke Hostinger (13 Desember 2026)

- Berdasarkan output SSH yang dikirim pengguna, hosting berpindah dari `feature/dokumen-siswa-v2` pada `691a812` ke `feature/absensi-qr-code` pada `e8b70a3`. Ini bukan merge ke main. Web root merupakan symlink ke folder `public` proyek; file untracked hosting dibiarkan.
- Composer install produksi berhasil (tidak ada dependensi berubah); check-platform-reqs non-dev lulus pada PHP CLI 8.4.28 dan Composer 2.9.8. Migrasi barcode `2026_12_12_155459_add_barcode_metadata_and_unique_identity_to_absensis_table` berhasil DONE. Route/view cache dibersihkan, config/route/view cache dibuat ulang, dan `artisan up` berhasil: aplikasi kembali live.
- Pengguna secara eksplisit memilih melanjutkan tanpa backup. Verifikasi di atas berdasarkan output pengguna, bukan akses SSH langsung agen. Login, kartu QR, kamera HP, integrasi manual/wajah dan rekap di browser produksi belum diverifikasi; jangan menyatakan uji fungsional produksi sudah lulus. ID sesi aktif tidak tersedia.

## Toolbar siswa dan push seluruh perubahan (12 Desember 2026)

- Pengguna meminta push seluruh perubahan, lalu meminta merapikan toolbar Data Siswa. Toolbar sekarang memiliki tombol 44px dengan ikon/jarak/radius seragam, tombol Kartu QR, dua kolom di HP dan pencarian terpisah hingga layar lebar. Hook modal, bulk delete dan export dipertahankan. Tiga tes StudentToolbarTest lulus (13 assertions), build Vite dan Pint berhasil; visual browser fisik belum diperiksa karena tidak ada sesi browser terhubung.
- Menambahkan ignore khusus `/debug.log`, `/cls`, `/reg` (artefak lokal yang sudah ada, tidak dihapus/tidak dipush). Petunjuk AGENTS.md, ringkasan konteks dan indeks sesi akan disertakan sesuai permintaan seluruh perubahan. Pemindaian pola credential pada dokumen tersebut tidak menemukan kecocokan.
- Pengguna menjawab "hapus saja" untuk menu Penggajian yang sebelumnya dikomentari pada sidebar. Blok menu tersebut dihapus, perubahan sidebar lama lainnya dipertahankan. Hanya navigasi yang dihapus; data, route, slip, redirect dashboard dan otorisasi payroll tetap ada. Tes navigasi disesuaikan dengan keputusan eksplisit ini; seluruh RoleGateConsistencyTest lulus (5 tes, 218 assertions), termasuk akses dan penolakan backend. Keputusan dicatat melalui RecordRule ke `.ai/rules/views-components-layout.md`.
- Koreksi periode aktif, toolbar, petunjuk AGENTS dan konteks/index sesi sudah dipush melalui `20defd6` dan `a8b1a55` ke `origin/feature/absensi-qr-code`. Catatan ini menyertai commit akhir sidebar dan tesnya; periksa Git untuk hash/status remote terkini. Log/artefak lokal diabaikan, tidak dihapus. Belum merge/deploy Hostinger. Sesi `01a2695c-1cf1-7412-a516-4327ef624b74`.

## Koreksi periode kartu siswa (12 Desember 2026)

- Atas koreksi pengguna, halaman generate/cetak QR hanya mengambil semua periode `Tahun::aktif()`, bukan periode historis. Filter tahun dan request cetak menolak tahun nonaktif dengan validasi backend, termasuk URL langsung/formulir lama. Tanpa periode aktif, tampilkan pilihan kosong yang jelas; jangan beralih ke tahun nonaktif.
- Perubahan di BarcodeCardController, PrintBarcodeCardsRequest, view kartu dan tes terkait; aturan dicatat melalui Boost RecordRule. Verifikasi: tiga tes periode terkait lulus (19 assertions); Pint dan diff diperiksa. Tidak ada migrasi, perubahan data sekolah atau perubahan JavaScript. Koreksi ini masih lokal, belum di-commit/push; commit fitur sebelumnya tetap `ab3f6ed` di remote. Perubahan sidebar/AGENTS.md yang sudah ada tetap dipertahankan.
- Sesi: `01a2695c-1cf1-7412-a516-4327ef624b74`.

## Implementasi barcode piket (12 Desember 2026)

- Branch aktif `feature/absensi-qr-code`; fitur di-commit sebagai `ab3f6ed` (feat: add modular QR card attendance with persistent batch sync) dan berhasil dipush ke `origin/feature/absensi-qr-code`, dengan upstream terpasang. Belum merge ke main atau deploy Hostinger. Perubahan AGENTS.md/sidebar dan file lokal yang sudah ada tetap dipertahankan di luar commit. Verifikasi push: respons remote sukses dan perbandingan HEAD/upstream; tidak mengulang tes karena tidak ada perubahan implementasi sesudah verifikasi sebelumnya.
- Modul terpisah: BarcodeSecurityService (NIPD + HMAC 128 bit), BarcodeAttendanceService, BarcodeAttendanceController, BarcodeCardController, Form Requests, view barcode/kartu, serta `public/js/mobile-barcode-scanner.js`. JavaScript wajah/enrollment/model tidak diubah. BaconQrCode 3.0.3 sudah terpasang; fallback ZXing 0.21.3 beserta lisensi disimpan lokal, dimuat hanya jika detektor QR bawaan tidak tersedia. Tidak mengubah dependensi Composer/npm.
- Menu pilihan Manual/Wajah/Barcode pada piket dan halaman terkait; kartu melalui tombol Kartu Siswa / QR di Data Siswa. Generate/cetak hanya operator/admin/kepala aktif, maksimal 200 kartu/batch dengan validasi kelas/periode. Kartu menggunakan foto profil; pemindaian tidak mengambil foto bukti.
- Scan hanya piket hari ini (masuk/pulang), akun aktif terhubung pegawai dan berwenang. Antrean localStorage terpisah per operator, satu key per scan, UUID perangkat, cooldown 60 detik, batch maksimal 20 dengan jitter/backoff, ETag roster, serta pengakuan/rejeksi per item. Scan offline yang belum terkirim harus disinkronkan pada hari yang sama; pergantian hari ditolak, tidak dibukukan diam-diam ke hari baru.
- Hasil tetap memakai absensis/logbooks bersama manual/wajah, kunci kelas berurutan dan unique (logbook_id,siswa_id). Status sebelumnya dipertahankan pada scan ulang. Metadata metode/perangkat/operator/waktu tersedia pada rekap tampilan Detail. Data lama tanpa sumber yang jelas berlabel Belum diketahui; manual/wajah baru menulis metadata sumber secara eksplisit.
- Migrasi khusus `2026_12_12_155459_add_barcode_metadata_and_unique_identity_to_absensis_table` sudah berhasil pada database lokal (batch 14): menambah metadata dan indeks; tidak membuat tabel baru atau mengubah data kehadiran. Migrasi berhenti sebelum perubahan jika terdapat duplikasi lama; rollback mempertahankan indeks FK MySQL yang dapat tergantikan indeks unik. Hosting belum dimigrasi/deploy.
- Verifikasi: tes fitur barcode/kartu/migrasi serta integrasi wajah-barcode-manual lulus; 93 tes regresi PHP lama lulus secara gabungan (92 pada run awal, satu fixture email diperbaiki dan dites ulang). Fixture pegawai pada tes absensi disesuaikan agar memiliki email valid; dua suite migrasi parsial menambahkan migrasi barcode. 69 tes JS terkait lulus secara gabungan (termasuk 14 barcode); build Vite, cache Blade, Pint, pemeriksaan route/schema dan diff berhasil. Pengujian menggunakan database MySQL acak terisolasi; tidak membuat data absensi uji di database sekolah.
- Batas verifikasi: tidak ada browser terhubung; kamera Chrome Android/Safari iOS, kartu cetak fisik, dan beban 1.000 scan/5 menit di Hostinger belum diuji. Tidak menjanjikan feedback <30ms atau query <20ms. Untuk uji HP gunakan HTTPS yang dipercaya perangkat, periode/penempatan aktif dan jadwal kelas hari ini; mulai online, lalu uji offline, scan ulang, dua HP dan rekap Detail.
- Keputusan modularitas/akses/dedup/antrean dicatat melalui tool Boost RecordRule ke `.ai/rules/views.md` dan indeksnya. Sesi: `01a2695c-1cf1-7412-a516-4327ef624b74`.

## Persiapan absensi QR code (12 Desember 2026)

- Atas permintaan pengguna, `feature/dokumen-siswa-v2` sudah di-merge fast-forward ke `main` pada `691a812`, lalu kembali ke `feature/absensi-qr-code`. Ketiga branch menunjuk commit yang sama saat verifikasi. Push `main` ke GitHub berhasil (`01f7362..691a812`); `origin/main` sudah diperbarui. Branch QR belum dipush. ID sesi aktif tidak tersedia; verifikasi berupa respons push sukses dan pemeriksaan branch/status Git, tanpa tes aplikasi tambahan.
- Perubahan lokal `AGENTS.md` dan sidebar disimpan sementara melalui stash lalu dipulihkan tanpa konflik; file untracked tetap ada. Verifikasi Git dilakukan; tes aplikasi tidak diulang karena merge hanya memajukan pointer ke kode fitur yang sama, tanpa resolusi konflik atau perubahan implementasi.
- Branch aktif `feature/absensi-qr-code`, dibuat dari `feature/dokumen-siswa-v2` pada commit `691a812`.
- Arahan pengguna: kode fitur QR code dipisahkan dari absensi manual dan wajah. Implementasi dan rincian alur QR belum dimulai/disepakati.
- Perubahan lokal sebelumnya tetap dipertahankan; tidak melakukan commit atau push.
- Verifikasi: pembuatan branch berhasil dan status Git diperiksa. Tes aplikasi tidak dijalankan karena tidak ada perubahan kode aplikasi.
- ID sesi aktif tidak tersedia dari alat sesi ini. Langkah berikutnya: sepakati alur penggunaan QR sebelum implementasi.

Diperbarui: 6 Desember 2026 (Asia/Jakarta). Ringkasan kerja yang dapat dibaca dari Zed maupun VS Code. Periksa ulang keadaan aktual; laporan sesi lama bukan bukti kondisi sekarang.

## Proyek dan preferensi

- Folder: `C:\laragon\www\portofolio`. Aplikasi Laravel untuk administrasi sekolah, termasuk absensi siswa/pegawai, pengenalan wajah, dan dokumen siswa.
- Pengguna belajar coding melalui proyek ini. Gunakan bahasa Indonesia, jelaskan alasan dan langkah praktis secara singkat. Preferensi belajar ada di bagian 1-4 `GEMINI.md`; aturan proyek utama ada di `AGENTS.md` dan `.ai/rules/index.md`.
- Pengguna sering berpindah Zed dan VS Code, ingin konteks berlanjut tanpa membaca seluruh riwayat setiap kali.

## Keadaan yang diperiksa saat penulisan

- Branch: `feature/dokumen-siswa-v2`.
- Commit lokal terakhir: `4b5f4b5` — `fix: include document owner in download filenames`.
- Sebelum pekerjaan konteks ini sudah ada perubahan pada `resources/views/components/layout/sidebar.blade.php` dan file untracked `cls`, `debug.log`, `reg`. Isi dan tujuan perubahan tersebut belum diperiksa; jangan menganggapnya hasil pekerjaan konteks ini.
- Codex CLI terpasang versi `0.174.0`. Gunakan `codex.cmd` di PowerShell karena `codex.ps1` diblokir execution policy pada mesin ini.

## Hasil riwayat yang relevan

- Sesi `01a200f6-ff3d-7cd2-af11-53beafa5754a` melaporkan nama unduhan dokumen mengikuti pola nama-dokumen_nama-pemilik.pdf, tujuh tes lulus, dan commit `4b5f4b5` dipush. Status remote/deployment belum diperiksa ulang pada pekerjaan konteks ini.
- Sesi `01a18032-0342-7023-8dcf-3b7794001f22` melaporkan pembaruan dependensi dan hasil audit saat itu. Jangan menganggap versi maupun audit tersebut masih mutakhir; periksa lockfile dan audit saat tugas membutuhkannya.
- Pembahasan keanggotaan absensi kelas ada di sesi `01a1e319-23b4-7d12-89ae-92348263d933`. Keanggotaan menggunakan kelas dan periode dari jadwal; baca kode/tes terkini sebelum melanjutkan topik ini.
- Indeks 55 sesi utama Codex lokal ada di `SESSION_HISTORY.md`. Ini indeks judul/ID, bukan ringkasan lengkap seluruh percakapan. Riwayat agen lain atau riwayat khusus Zed belum diimpor.

## Pekerjaan konteks ini

- Menambahkan petunjuk membaca handoff pada `AGENTS.md`, ringkasan ini, dan indeks sesi lokal. Tidak mengubah kode aplikasi atau konfigurasi global editor.
- Sesi percakapan ini: `01a2444d-c624-78e3-b0d0-5cb1299265af`.
- Lanjutkan percakapan ini dari terminal Zed/VS Code: `codex.cmd resume 01a2444d-c624-78e3-b0d0-5cb1299265af`.
- Untuk sesi baru: jalankan `codex.cmd` lalu minta membaca `AGENTS.md` dan `PROJECT_CONTEXT.md`. Cari `SESSION_HISTORY.md` hanya jika konteks lama dibutuhkan.
- Jika memakai agen panel Zed yang berbeda, minta agen itu membaca kedua file tersebut. Riwayat percakapannya tidak otomatis menyatu dengan Codex CLI.
- Setelah tugas berikutnya, perbarui ringkasan ini dengan hasil dan langkah tersisa. Indeks sesi merupakan snapshot; sesi baru tidak otomatis ditambahkan.

## Hapus permanen dokumen (6 Desember 2026)

- Branch tetap `feature/dokumen-siswa-v2`. Menambahkan ikon Hapus permanen dari Sampah arsip, siswa, dan pegawai, khusus admin aktif dengan modal konfirmasi yang sudah ada. Hapus biasa dan Pulihkan tetap tersedia seperti sebelumnya.
- Server memeriksa ulang status Sampah dengan row lock, menolak folder/berkas dengan kepemilikan atau akses yang tidak sesuai, menghapus satu berkas berdasarkan ID tersimpan melalui Drive API, kemudian menghapus catatan database setelah respons sukses. Tidak ada migrasi atau perubahan konfigurasi rahasia.
- Verifikasi: 80 tes PHP terkait lulus (penghapusan, presentasi dokumen, folder Drive, preview, dan pemulihan siswa/pegawai); 10 tes JavaScript lulus; Pint dan build Vite berhasil. Hanya database khusus `portofolio_testing`; Google Drive disimulasikan. Penghapusan berkas Google asli dan klik browser belum diuji.
- Batas transaksi: penghapusan Drive tidak bisa dibatalkan oleh rollback MySQL. Respons jaringan ambigu atau kegagalan database sesudah Drive berhasil memerlukan pemeriksaan sebelum mencoba ulang; catatan dipertahankan saat kegagalan, respons 404 tidak dianggap bukti sukses.
- Commit `691a812` (feat: permanently delete trashed documents from Google Drive) berhasil dipush ke `origin/feature/dokumen-siswa-v2`. Pembaruan Hostinger cukup pull branch dan membersihkan route/view cache; aset build disertakan. Jangan menjalankan migrasi, seeder, atau mengubah `.env` untuk fitur ini. Deployment Hostinger masih dilakukan pengguna.
- ID sesi aktif tidak tersedia dari alat sesi ini; sesi riwayat fitur sebelumnya: `01a200f6-ff3d-7cd2-af11-53beafa5754a`. Perubahan AGENTS.md, sidebar, serta file lokal yang sudah ada sebelum tugas tetap dipertahankan dan tidak disertakan ke commit fitur.

## Verifikasi dan pekerjaan tersisa

- Versi dan opsi resume CLI sudah diperiksa langsung melalui `codex.cmd --version` dan `codex.cmd resume --help`.
- Penyimpanan sesi lokal dibaca secara read-only. Tidak ada tes aplikasi dijalankan karena perubahan hanya dokumentasi.
- Pengguna perlu menjalankan perintah resume dari terminal Zed. Pembukaan sesi interaktif di Zed belum diuji dari sini.
