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
