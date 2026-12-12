---
paths:
  - resources/views/components/layout/sidebar.blade.php
---

# Views Components Layout

## Payroll sidebar menu is intentionally removed
The user explicitly requested removing the Payroll & Gaji sidebar menu on 12 December 2026. Remove that navigation block rather than keeping commented markup. This decision concerns navigation only: retain existing payroll data, routes, slips, dashboard redirection and manage-payroll authorization. Navigation tests must expect the menu to be absent while continuing to verify authorized payroll access and payroll-only restrictions for bendahara.
