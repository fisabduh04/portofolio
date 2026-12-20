---
paths:
  - 'app/Services/GoogleDrive*'
---

# Services

## Drive settings are isolated per school installation
Distribution uses one installation, database and private credential storage per school; never copy another school token or production data. GoogleDriveSettings supplies encrypted local overrides with existing services.google_drive configuration as fallback. Preserve bound account and OAuth Client ID once an archive connection exists; reauthorization stays on the same identity. Settings endpoints require an active admin; preserve existing school/user permissions and legacy document OAuth entry points. Connection diagnostics read account/root metadata only. Never expose or flash Client Secret, tokens, provider response bodies or exception messages containing secrets.
