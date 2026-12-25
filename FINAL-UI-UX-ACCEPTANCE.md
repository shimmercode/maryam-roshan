# FINAL — UI/UX Acceptance (Phase 4)

**Date:** 2026-12-25 · **Rule enforced:** no visual claim from CSS alone. Claims below are
split into (a) what was executed in a real browser in the prior QA cycle on this same code,
(b) what was verified statically today, and (c) what remains BLOCKED today.

## 1. Real-browser evidence

| Evidence | Status |
|---|---|
| Prior cycle: Chromium-driven UI battery at 360/390/768/1024/1280/1440 px — **28/28 PASS**, screenshots captured (incl. the BUG-002 10 px overflow fix at 360 px) | PASS (historical, v0.3.0 code; v0.3.1 changed no CSS/layout) |
| This session: fresh browser execution | **BLOCKED** — no Chromium/Chrome binary and no Playwright cache exist in this sandbox; per mission rules a CSS-only PASS is not permitted |

BUG-002 fix re-confirmed present in the shipped tree today:
`public/assets/css/mockup.css:93` — `.sb { … min-width: 0; }` (search input no longer forces
horizontal overflow at 360 px).

## 2. Structural/static verification (today)

| Check | Result |
|---|---|
| RTL document (`dir="rtl"`, `lang="fa"`) | Present on login/error/dashboard HTML rendered today |
| Persian typography (Vazirmatn-family stack, Persian digits in UI strings) | Present in views/CSS |
| Responsive breakpoints (360→1440) | CSS media queries present; historical browser PASS at all six widths |
| Portals present: admin, staff (`Staff\PortalController` views), customer (`PortalController`), public site, install wizard | 148 view files; install wizard views verified (welcome/requirements/database/admin/finish) |
| Dialogs / touch targets | Historical browser battery PASS; **not re-measured today (BLOCKED, §1)** |
| Browser console errors | Historical: none reported in battery. Today: **NOT TESTED** (no browser) |
| Overflow at 360 px | BUG-002 fixed in CSS (above); historical PASS after fix |

## 3. Pages actually rendered today (HTTP, WASM stack — content checks, not visual)

- `/login` 200 (Persian title, CSRF), `/admin/invoices` 200 (lists page),
  `/admin/appointments/create` 200 (form + CSRF), `/admin/import` 200,
  `/install` 403 when installed (correct refusal page).
- `/admin` (dashboard) and customer-create POST return 500 **only on the sqlite QA driver**
  (MySQL `GROUP_CONCAT…SEPARATOR` / `NOW()` SQL) — a driver artifact, not a UI defect;
  must be eyeballed on MariaDB at deployment.

## 4. Verdict

**CONDITIONAL.** The UI/UX acceptance from the prior real-browser cycle (28/28) stands for
this code (v0.3.1 touched no layout/CSS), and the one known responsive defect is fixed in the
shipped CSS. Fresh pixel-level evidence at the six widths is **BLOCKED** in this environment
(no browser) and must be re-captured on the staging/production host before any “visual PASS”
claim is renewed. Run the prior UI battery (or manual pass at 360/390/768/1024/1280/1440)
immediately after the cPanel install (BLK-002 checklist).
