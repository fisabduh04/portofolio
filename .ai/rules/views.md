---
paths:
  - 'app/Services/Barcode*, app/Http/Controllers/Barcode*, app/Http/Requests/*Barcode*, public/js/mobile-barcode-scanner.js, resources/views/**/barcode*.blade.php'
---

# Views

## Barcode attendance stays modular and shares existing duty logbooks
Barcode uses dedicated PHP and JavaScript modules, without modifying face detection JavaScript. Only active operator/admin/kepala may generate or print cards; scans require an active linked employee authorized for duty today. Use signed NIPD cards, class locks shared with manual/face writers, and unique (logbook_id,siswa_id); preserve previous statuses on repeat scans. Queue per operator/device/session, delete only acknowledged items, reject invalid items explicitly, and distinguish queued feedback from confirmed attendance. Cards use profile photos, but scanning does not capture evidence photos; historical method labels must not be guessed as face or manual.
