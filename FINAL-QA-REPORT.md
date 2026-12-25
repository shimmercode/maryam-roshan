# FINAL — QA Report (Phase 6)

**Date:** 2026-12-25 · **Engineer note:** historical results below are evidence for the
original artifacts only. Everything marked **Today** was executed in this session.
Runtime today: PHP 8.2.33 via `@php-wasm/node` 3.1.54 + **SQLite** (translated schema).
SQLite/WASM results are *development evidence* — they do **not** satisfy the MariaDB row.

## 1. Final artifacts under test

| Artifact | SHA-256 | Size | Entries | Integrity |
|---|---|---|---|---|
| `MaryamRoshan-Full-Release-0.3.0.zip` (immutable, tag `v0.3.0` → `c25d559…`) | `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99` | 2,106,538 B | 411 | `testzip` OK; re-verified today |
| `MaryamRoshan-Final-Production-v0.3.1.zip` (**delivered**) | `25a4dd629fdb3b4bc61d5972a818e259d3fa583bc40e05d0d76bb8551fc9866d` | 2,114,376 B | 411 | `testzip` OK |

`config/app.php` version: `0.3.0` → **`0.3.1`**. ZIP namelists are **identical** (411 ↔ 411).

## 2. v0.3.1 changes vs v0.3.0 (exactly 6 files, md5-verified)

| File | Change |
|---|---|
| `app/services/ImportService.php` | Persian header aliases (`HEADER_ALIASES` + `mapHeaders()` wired into `validateRows()`) — DEF-01 fix |
| `app/views/admin/import/index.php` | Alert copy now states both Persian and English headers accepted |
| `INSTALL.md` | Removed reference to non-shipped `database/dumps/maryam_roshan_full.sql`; shipped-files install sequence is now primary; stale counts corrected — DEF-02 |
| `README.md` | Test-count claim corrected 194 → 425 checks — DEF-03 |
| `CHANGELOG.md` | v0.3.1 entry |
| `config/app.php` | Version `0.3.1` |

No schema/data changes. No migration required to upgrade 0.3.0 → 0.3.1.

## 3. Suites re-executed TODAY (final source, both pre- and post-patch)

`php tests/run.php` (10 unit files + `integration_forms.php`) against a schema translated
from the shipped SQL (154 tables):

- **Pre-patch: 425 checks — 425 passed, 0 failed** (one environment precondition — a seeded
  admin user — was created through the app's own data path, exactly as the installer would).
- **Post-patch (v0.3.1): 425 checks — 425 passed, 0 failed.**
- PHP lint (TOKEN_PARSE): **320 files, 0 parse errors.**
- The historical “425/425” baseline is therefore **reproduced exactly**, not carried over.

Sections include: accounting (balance/P&L/nature), AI (offers/caps/thresholds/anomaly),
router/API coverage, booking rules, SMS-without-key safe failure, Env/Crypto, registration
mobile normalization, forms (schema/validation/pricing/weighted scoring), Jalali calendar,
helpers, validation, LegacyImport (preflight, synthetic XLSX streaming, transforms, auto-map),
module health, ranking bands + termination right, MigrationRunner discovery,
UpgradeOrchestrator (state, failure path, reset, secret masking), forms DB lifecycle.

## 4. Targeted executions TODAY

| Test | Result |
|---|---|
| Import header aliases — Persian customers CSV (3 rows incl. Persian-digit mobile, Jalali birthdate) | 2 valid / 1 invalid (missing first name, correct line ref) |
| Import — English headers (backward compat) | 1 valid |
| Import — Persian services headers | 1 valid, price/duration mapped |
| Import commit (Persian file) → DB | 2 inserted, `import_batches` audit row written |
| OTP state machine (wrong/correct/reuse/expired/lockout) | 5/5 correct (see Security report) |
| BackupService create/list/read | OK (184,237 B; 525 INSERTs) |
| Backup restore into emptied schema | 525/527 rows (Δ = post-snapshot audit rows, by design) |
| Route census | 318 routes, 0 missing controllers |
| Secret scan of ZIP text files | 0 hits |

## 5. Clean-install rehearsal (Phase 12 — from the exact v0.3.1 ZIP)

Extracted the delivered ZIP (SHA above) → QA `.env` → translated schema (154 tables) →
admin + `installed.lock` created via app code → real HTTP pipeline (PHPRequestHandler):

| Step | Result |
|---|---|
| GET `/login` 200 + CSRF | PASS |
| POST `/login` (no/wrong CSRF → 419; correct → 302) | PASS |
| GET `/install` after install → 403 (no reinstall) | PASS |
| POST `/admin/staff` create → 302 `/admin/staff/1` | PASS |
| POST `/admin/appointments` (valid) → 302 `/admin/appointments/1` | PASS |
| Same slot again → rejected («این بازه زمانی قبلاً رزرو شده است», 409-class) | PASS — exactly 1 row in DB |
| Staff-without-service booking → rejected («متخصص … خدمت را ارائه نمی‌دهد») | PASS |
| Persian-header CSV import preview+commit over HTTP | PASS (2 customers in DB + batch audit) |
| `BackupService::create` on rehearsal tree | PASS (169,486 B) |
| GET `/admin` dashboard, customer-create POST, invoice-create POST | 500 **on sqlite only** (`GROUP_CONCAT…SEPARATOR`, `NOW()`, `CURDATE()` — valid MySQL) → MariaDB re-verify at deployment |

## 6. Historical baselines (original artifacts; NOT re-claimed as today's evidence)

install 14/14 · import 26/26 · upgrade 20/20 · suites 425/425 · static 4/4 · smoke 123/123 ·
security 10/10 · perf 6/6 · browser UI 28/28 · UAT 19/19 · regression 15/15 · modules 32/32 ·
SMS-mock 10/10. The suites/smoke substance was re-executed today (§3); the browser/H12
install-wizard-on-MySQL/perf items were not (no browser/MySQL in this sandbox) and stay
labelled historical.

## 7. Verdict

**PASS (development-evidence tier).** No critical/high defect is open in v0.3.1.
The MariaDB/MySQL and live-cPanel rows remain **BLOCKED (BLK-002)** — see
`CPANEL-COMPATIBILITY-REPORT.md`. Overall release: **CONDITIONAL** (external blockers only).
