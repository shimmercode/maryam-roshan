# GO-LIVE-CHECKLIST — Maryam Roshan v0.3.0

**Release:** tag `v0.3.0` → commit `c25d559` (immutable) · evidence commit `22a0da2`
**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Tool:** `cpanel-preflight.sh` (read-only; run on the target host before & after upload).

## A. Verified already (evidence-backed, this artifact)

| # | Item | Status | Evidence |
|---|---|---|---|
| A1 | Release integrity (tag/commit/SHA/manifests/remote) | **VERIFIED** | Phase-1 checks 2026-12-24 |
| A2 | Fresh install (130 tables, admin, installer lock) | **VERIFIED** | install 14/14 (UAT-EVIDENCE/e2e-install.log) |
| A3 | Migrations + upgrade wizard (14 stages, 155 tables, flock, backup, rollback) | **VERIFIED** | upgrade 20/20 (staging-run.log) |
| A4 | Import wizard (26 scenarios, dedup, quarantine, 5001-row fidelity) | **VERIFIED** | import evidence + POST-IMPORT-RECONCILIATION.md |
| A5 | Customer/staff/appointments/invoice/payment/loyalty/report workflows via UI | **VERIFIED** | UAT 19/19 (staging + canonical) |
| A6 | Auth (login/CSRF/rate-limit 429/logout) | **VERIFIED** | security 10/10, S10 |
| A7 | Backup create + restore + rollback rehearsal | **VERIFIED** | staging S10/S11/S13 |
| A8 | Security payloads + 20 audit findings | **VERIFIED** | SECURITY-REPORT 10/10 + 20/20 |
| A9 | Performance vs declared thresholds | **VERIFIED** | perf 6/6 |
| A10 | UI real-browser, 6 widths, zero overflow | **VERIFIED** | UI 28/28 + 24 screenshots |
| A11 | Module depth (30 pages content-verified + 2 writes) | **VERIFIED** | module depth 32/32 |
| A12 | Regression of 9 named fixes | **VERIFIED** | regression 15/15 |
| A13 | Synthetic import QA | **VERIFIED — SYNTHETIC DATA** | as above |
| A14 | Staging deployment rehearsal from the actual ZIP | **STAGING VERIFIED** | 109 PASS / 0 FAIL |
| A15 | Mock SMS provider integration | **VERIFIED — SYNTHETIC DATA** | sms-mock 10/10 (script preserved: `qa-tools/qa_sms_mock.sh`) |
| A16 | PDF capability scope | **NOT APPLICABLE** (evidence) | PDF-CAPABILITY-ACCEPTANCE.md |

## B. Blocking items before production go-live

| # | Blocker | What closes it | Status |
|---|---|---|---|
| B1 | **Real customer XLSX** | turn google_drive ON + exact workbook link (or upload file); then full import + reconciliation | **OPEN (BLK-001)** |
| B2 | **Live cPanel deployment** | authorized host access → run `cpanel-preflight.sh --zip … --host --db`, then install steps 1–17 in CPANEL-DEPLOYMENT-ACCEPTANCE.md | **OPEN (BLK-002)** |
| B3 | **Real SMS delivery** | provider credentials (Kavenegar or Melipayamak) + explicit authorization for one test message | **OPEN (BLK-003)** |

## C. Deployment sequence (on the authorized host — reproducible)

1. `./cpanel-preflight.sh --zip ~/MaryamRoshan-Full-Release-0.3.0.zip` → all artifact checks PASS (SHA must equal `3f066a48…87f99`).
2. cPanel: PHP ≥ 8.2 with `pdo_mysql mysqli mbstring xml gd curl`; raise `upload_max_filesize/post_max_size` ≥ 32M/40M (php-fpm: MultiPHP INI; mod_php: shipped `.htaccess` already sets it).
3. Create DB + user (utf8mb4); note credentials (never commit them).
4. Extract ZIP so `public/` contents = document root (or `public_html`).
5. Ensure `storage/` writable (755/775); verify `storage/.htaccess` = `Require all denied`.
6. `./cpanel-preflight.sh --host --docroot ~/public_html` → PHP/ext/session/rewrite/perm checks PASS.
7. Browse `https://domain/` → installer (requirements → database → admin → finish). `/install` then 403.
8. `DB_NAME=… DB_USER=… DB_PASS=… ./cpanel-preflight.sh --db` → connection + version PASS.
9. Set `APP_URL=https://domain`; force HTTPS (AutoSSL).
10. cPanel Cron: `php ~/public_html/cron/daily.php` nightly; `cron/reminders.php` every 5 min.
11. Smoke: login → dashboard → create customer → book appointment → invoice → logout (subset of UAT).
12. Backup: `/admin/settings/backups` → create → download → restore into a scratch DB (verify table count).
13. Import workflow with a **test file first**; real workbook only after B1 clears.
14. SMS: configure provider only after B3 authorization; until then leave `SMS_ENABLED=false` (safe log fallback).
15. Verify `storage/logs` error log after first day of operation; no PHP fatals expected (lint 337/0).
16. Go-live decision meeting: close B1–B3 or accept documented residual risk in writing.
17. **Do not modify v0.3.0 in place** — any source fix ⇒ new patch release + full QA re-run (release-control rules).

## D. Explicit non-claims

- Local staging ≠ live cPanel (never merged in statuses).
- No production deployment is claimed without access to the authorized production environment.
- No real SMS is claimed without a provider response confirming delivery.
- No real-customer-data import is claimed without the actual workbook reconciled.
