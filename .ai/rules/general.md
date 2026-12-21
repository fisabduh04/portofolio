---
paths:
  - '**/*'
  - '**/*BukuTamu*'
---

# General

## Keep work and verification focused on the affected scope
Process only files and behavior directly affected by the current request. Run the narrowest relevant tests (use --filter for specific cases); reuse prior passing results for unchanged behavior. Do not rerun unrelated tests or broaden verification without a concrete dependency, failure, or risk that requires it. Avoid repetitive polling, redundant tool calls, and repeated progress messages; keep output and explanations concise.

## Guestbook separates public submissions from management and private Drive photos
Only active operator/admin/kepala may manage guest visits, exports, audit records and photo endpoints through manage-buku-tamu. Public QR opens a form only: never expose visitor lists, staff directory or Drive IDs, or accept client-supplied source, actors, times or status. Require session-bound expiring submission keys, CSRF, throttling and idempotent writes. Optional photos need explicit consent, validated raster images re-encoded as JPEG, and a private Buku Tamu Sekolah Drive folder. Persist visit/file metadata before upload; retain failed or ambiguous upload IDs for checksum-verified reconciliation, without silently replacing linked files. Audit corrections, use optimistic edit versions and lock receive/checkout transitions. Repeat checkout preserves its original timestamp. Export visitor text as explicit spreadsheet strings.

## Guest signatures are optional bounded strokes rendered server side
Guestbook screen signatures are optional and require separate consent. Accept only bounded numeric strokes (800x240 canvas, at most 24 strokes/2000 points/100000 bytes), never client image URLs or arbitrary image data. Render a fresh PNG on the server; persist only private Drive metadata in the Tanda Tangan subfolder, not raw strokes. Exclude signature from flashed validation input and browser history state. Use the same management gate, ownership/privacy/checksum verification, upload-ID reconciliation and no-overwrite protections as photos. Data corrections cannot replace a stored signature; this feature is documentary handwriting, without certificate-based signing.

## Tiga jenis Buku Tamu dan tanda tangan BK terpisah
Buku Tamu memakai jenis dinas, umum, bk yang tetap setelah dibuat. Scope daftar, hitungan, QR dan laporan berdasarkan jenis. Dinas memisahkan instansi dan alamat; migrasi mempertahankan asal lama tanpa menebak pemisahannya. Penerima memakai daftar jabatan dengan isian manual hanya untuk lainnya; tujuan diturunkan server. BK memakai nama siswa, kelas, nama wali dan dua tanda tangan opsional dengan persetujuan, metadata, akses privat dan pemulihan terpisah. Jangan flash kedua payload goresan atau menimpa tanda tangan melalui koreksi. Form publik tidak menampilkan direktori siswa/pegawai atau catatan konseling.
