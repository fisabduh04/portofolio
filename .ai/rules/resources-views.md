---
paths:
  - 'resources/views/**'
---

# Resources Views

## Public information follows each school installation
Supersedes the earlier SMK-only scope: public OAuth information describes the school installation serving the request, with identity from existing school settings and named-route links on that host. Do not hardcode a school name or Edusantri domain. Public pages disclose data practices without describing token storage or other internal security implementation. Keep school records private and privacy statements aligned with actual access, retention and optional guest documentation.

## Judul halaman internal berasal dari breadcrumb
Semua halaman dengan x-layout.layout wajib memakai tepat satu x-breadcrumb sebagai sumber satu-satunya h1 judul halaman. Jangan menambah judul halaman berulang pada header atau kartu, termasuk dalam h2. Gunakan properti title breadcrumb bila nama menu kurang deskriptif. Nama orang dan judul bagian tetap boleh memakai h2/h3 yang relevan. Halaman publik, autentikasi, error, QR/poster dan cetak mengikuti layout khususnya.

## Utamakan akses mobile guru dan siswa
Guru dan siswa mengakses aplikasi melalui ponsel. Form internal Buku Tamu mengikuti lebar konten tanpa batas sempit yang tidak selaras dengan breadcrumb; form publik tetap dibatasi untuk keterbacaan. Mulai dengan satu kolom, kontrol sentuh minimal 44px, font input 16px, dan min-w-0 pada fieldset/grid agar tidak mendorong viewport. Bungkus breadcrumb panjang dan batasi geser horizontal pada tabel, bukan seluruh halaman. Kanvas siswa/wali bertumpuk di ponsel; jangan memakai overflow-hidden pada body untuk menyamarkan masalah lebar.

## Mesin Finger dan Konfigurasi hanya melalui Pengaturan
Tautan masuk Mesin Finger dan Konfigurasi presensi pegawai hanya berada di sidebar Pengaturan, tetap memakai gate view-kepegawaian. Jangan menambahkan kembali tautan/tab/tombolnya pada halaman Kepegawaian. Breadcrumb halaman mesin (termasuk tambah/edit) dan konfigurasi memakai Pengaturan; route lama, izin, proses presensi dan tautan operasional mesin tetap dipertahankan.
