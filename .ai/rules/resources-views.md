---
paths:
  - 'resources/views/**'
---

# Resources Views

## Public information follows each school installation
Supersedes the earlier SMK-only scope: public OAuth information describes the school installation serving the request, with identity from existing school settings and named-route links on that host. Do not hardcode a school name or Edusantri domain. Public pages disclose data practices without describing token storage or other internal security implementation. Keep school records private and privacy statements aligned with actual access, retention and optional guest documentation.

## Judul halaman internal berasal dari breadcrumb
Semua halaman dengan x-layout.layout wajib memakai tepat satu x-breadcrumb sebagai sumber satu-satunya h1 judul halaman. Jangan menambah judul halaman berulang pada header atau kartu, termasuk dalam h2. Gunakan properti title breadcrumb bila nama menu kurang deskriptif. Nama orang dan judul bagian tetap boleh memakai h2/h3 yang relevan. Halaman publik, autentikasi, error, QR/poster dan cetak mengikuti layout khususnya.
