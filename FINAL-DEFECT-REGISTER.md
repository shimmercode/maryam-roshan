# FINAL — Consolidated Defect Register (Phase 10)

**Date:** 2026-12-25 · Severity order applied: data loss > security > financial > auth >
appointment conflicts > core workflows > install > UI > performance > polish.
**Release impact:** v0.3.1 (this shipment) fixes DEF-01…03. No critical/high defect remains open.

| ID | Sev | Module | Defect | Root cause | Fix | Regression test | Status |
|---|---|---|---|---|---|---|---|
| DEF-01 (BUG-IMP-001) | HIGH | CSV import | Persian-header CSV imported **0 rows silently** while UI documented Persian titles | `ImportService::parse()/validateRows()` keyed rows by raw headers and required English keys | Additive alias map (`HEADER_ALIASES`/`mapHeaders()`) + UI copy update (v0.3.1) | FA/EN/services validation + commit executed today; rehearsal HTTP import PASS; suites 425/425 | **FIXED in v0.3.1** |
| DEF-02 | MEDIUM | Install/docs | `INSTALL.md` primary path referenced `database/dumps/maryam_roshan_full.sql`, which is **not shipped** → install from docs fails at step 1 | Dump kept only in dev tree; doc never updated | Rewrote install section to shipped-files sequence + web-installer path; corrected stale counts (v0.3.1) | Every path in doc now resolves inside ZIP (verified); rehearsal extract→install-simulation PASS | **FIXED in v0.3.1** |
| DEF-03 | LOW | Docs | `README.md` claimed “194 checks” vs actual 425 | Stale numbers | Corrected (v0.3.1) | Suites print 425 today | **FIXED in v0.3.1** |
| DEF-04 | INFO | Auth/2FA | `AuthService::issueOtp()/verifyOtp()` implemented (hashed, 300 s TTL, 5-attempt lockout, single-use) but **no route/controller calls them** — 2FA cannot be activated | Feature left at library tier | None in v0.3.1 (activation is a feature change, not a patch); state machine unit-verified today | OTP 5/5 executed | OPEN — documented limitation |
| DEF-05 | INFO | QA driver only | Dashboard/customer-detail/invoice HTTP flows 500 under **SQLite** (`GROUP_CONCAT…SEPARATOR`, `CONCAT`, `NOW()`, `CURDATE()`) | App targets MySQL dialect; QA sandbox has no MySQL | None (product correct for MySQL); deployment-day verification added to BLK-002 checklist | MariaDB click-through pending | OPEN — external verification (BLK-002) |
| DEF-06 | LOW (data) | Services import | Duplicate category names after BLK-001 import (خدمات مو / میکاپ ×2) from seeded vs imported spellings | Category matched by exact name; seeded variants differ | Owner data cleanup (merge categories) — ops task, no code change | DB spot-check post-import | OPEN — owner action |
| DEF-07 | INFO | Auth (runtime) | `(int)Config::get('auth.password.algo')` — in PHP-WASM `PASSWORD_BCRYPT` is string `"2y"` → cast yields 2 → `password_hash` ValueError **in WASM only**; native PHP value is int 1 | Runtime difference, not app data | None required for production; confirm once on native PHP at deployment | Suites (registration) PASS under WASM bootstrap path; web login PASS today | OPEN — verify at deployment |
| BUG-001 | MEDIUM | Import limits | `.htaccess` 6M/8M contradicted 32 MB cap | Shipped limits too low | Raised to 32M/40M in v0.3.0 | Re-verified in tree today (`public/.htaccess:63-64`) | FIXED (v0.3.0), intact in v0.3.1 |
| BUG-002 | LOW | UI responsive | 10 px horizontal overflow @360 px (top-bar search) | Missing `min-width:0` in flex chain | CSS fix in v0.3.0 | Re-verified in tree today (`mockup.css:93`); historical browser 28/28 | FIXED (v0.3.0), intact in v0.3.1 |
| BLK-001 | — | Real data import | Real client CSV/XLSX not yet imported (historical) | Files absent / Drive off | Closed 2026-12-25 on QA stack: 8,653 imported / 326 quarantined / 0 failed; services 85 | DB reconciliation exact | **CLOSED** |
| BLK-002 | BLOCKER (ext.) | cPanel/MariaDB | No live host/DB available for final verification | Sandbox limits; ParsPack purchase pending by owner | No code change; checklist in `CPANEL-COMPATIBILITY-REPORT.md` §2 | Staging install + §2 click-through | OPEN — external |
| BLK-003 | BLOCKER (ext.) | Real SMS | No provider credentials/authorization | Sandbox limits | Env-only keys on staging + 1 authorized test send | Live send + audit row | OPEN — external |

## Notes

- DEF-05/07 are **not product defects**: the SQL/config are correct for the production
  target (MySQL 8 / MariaDB 10.6+, native PHP 8.2). They are recorded so nobody mistakes
  QA-driver artifacts for release blockers — or vice versa.
- Owner data actions carried over from BLK-001 (not code defects): price 79 services,
  confirm 5 defaulted durations + the inverted مانیکور خیس price range, supply names for
  319 quarantined customers, decide on card/credit/RFM migration, merge duplicate
  categories (DEF-06).
