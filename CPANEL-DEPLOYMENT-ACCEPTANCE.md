# CPANEL-DEPLOYMENT-ACCEPTANCE — Staging Rehearsal (BLK-002)

**Artifact under test:** `MaryamRoshan-Full-Release-0.3.0.zip` (the actual release file, SHA-256
`3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99` — NOT a dev directory).
**Evidence:** `/home/user/qa/evidence/staging/` (`staging-run.log` = **109 PASS / 0 FAIL**,
per-step logs, 3 screenshots). **Live cPanel/production: BLOCKED** (no host access in sandbox).

## 1. Checklist (executed against the extracted release)

| # | Item | Result | Detail |
|---|---|---|---|
| C1 | PHP version | **PASS** | PHP 8.2.28 ≥ 8.2 (INSTALL.md requirement) |
| C2 | PHP extensions | **PASS** (env note) | pdo_mysql, mysqli, mbstring, xml, curl, zip, fileinfo, openssl present. **gd absent in QA sandbox build** — grep proves **0 GD-function calls in app code**; non-blocking here; cPanel EasyApache ships gd → re-verify at live deploy |
| C3 | MySQL/MariaDB | **PASS** | 10.11.21-MariaDB ≥ 10.6 (INSTALL.md: MySQL 8 / MariaDB ≥10.6) |
| C4 | Apache + rewrite | **PASS** (static) | shipped `public/.htaccess`: `RewriteEngine On` + front-controller rule; live Apache vhost test = BLOCKED with production |
| C5 | `.htaccess` upload limits | **PASS** | `upload_max_filesize 32M` / `post_max_size 40M` present in artifact (BUG-001 fix) |
| C6 | Upload/memory/execution limits | **PASS** | runtime recorded (upload 2M/post 8M/dev, memory 128M, time 0) + app preflight cross-checks ini vs `LEGACY_IMPORT_MAX_MB=32` at upload time (I16 oversize → proper Persian error) |
| C7 | File permissions / storage dirs | **PASS** | storage/{backups,cache,imports,logs,sessions,uploads} created & writable; `storage/.htaccess` = `Require all denied`; logs have index.html guard |
| C8 | Database connection | **PASS** | installer connects + migrates via PDO (fresh DB, 130 tables) |
| C9 | Session handling | **PASS** | named cookie `MR_SESSION`, `httponly=true`, `samesite=Lax`, `secure` from config |
| C10 | Scheduled tasks | **PASS** (setup required) | `cron/daily.php` (nightly) + `cron/reminders.php` (5-min) shipped — **host cron must be created on cPanel** (documented step) |
| C11 | SSL requirements | **PASS** (documented) | HTTPS required in production docs; live certificate = BLOCKED with production access |
| C12 | App URL configuration | **PASS** | `.env.example` `APP_URL=` + installer writes `app_url` |
| C13 | PDF generation | **NOT APPLICABLE** | no PDF engine shipped (documented scope) — HTML print views exist (`InvoiceController::print`, form prints); invoice print view 200 verified |
| C14 | Backup capability | **PASS** | `BackupService` create/list/download/delete + audit; backups dir web-denied; **prune keeps last 10** |
| C15 | Restore capability | **PASS** | backup `.sql` loaded into scratch DB → 130/155 tables, data intact (see S11) |
| C16 | Audit logging | **PASS** | `AuditService` rows for settings_updated, backup_created/downloaded/deleted, data_imported |

## 2. Deployment steps 1–13 (all executed on staging tree from the ZIP)

| Step | What ran | Result |
|---|---|---|
| 1. Fresh installation | real HTTP installer E2E (welcome→requirements→database→admin→finish) | **PASS** — 130 tables, admin seeded, post-install `/install` = 403 |
| 2. Environment configuration | `.env`/APP_URL + `salon_name` settings write via UI | **PASS** — persisted in DB |
| 3. Database migration | installer migration + upgrade wizard (4 upgrade_*.sql idempotent files) | **PASS** — 130→155 tables during wizard |
| 4. Administrator creation | installer admin step | **PASS** — login OK |
| 5. Initial configuration | settings update through authenticated UI | **PASS** — `salon_name` value verified in DB |
| 6. Import workflow | full core import E2E on staging | **PASS 15/15** (upload/preview/confirm/run/dedup/quarantine) |
| 7. Customer & staff workflows | **full 15-step UAT** on staging (create/search customer, staff↔service, book→check-in→complete, invoice+payment, loyalty, reports, settings, logout) | **PASS 19/19** |
| 8. Authentication | login 302 + CSRF 419 + anon `/admin` 302 + logout invalidation | **PASS** |
| 9. PDF generation | **NOT APPLICABLE** (no engine) — HTML invoice print view | **PASS 200** |
| 10. Backup | `POST /admin/settings/backups` → `backup-*.sql` (≈180 KB) | **PASS** |
| 11. Restore | backup loaded into scratch DB `maryam_restore_test` | **PASS** — 130 tables, customers=4 intact |
| 12. Upgrade rehearsal | full 20-scenario upgrade battery on staging (14 stages, failure injection, retry, reset, CSRF, flock) | **PASS 20/20** — final 155 tables, `stages_ok=14/14` |
| 13. Rollback rehearsal | pre-upgrade backup restored to scratch DB + wizard reset endpoint | **PASS** — 155 tables / data intact; reset 200 |

Screenshots: `evidence/staging/screenshots/` (login, dashboard, import — real Chromium).

## 3. Reproducible cPanel deployment guide (for the live host — NOT executed)

1. Upload **the release ZIP** (verify SHA-256 `3f066a48…87f99`) into `~/public_html` and extract so
   `public/` contents sit in `public_html` (DocumentRoot = `public/`, per INSTALL.md).
2. cPanel → PHP Selector/EasyApache: PHP **≥ 8.2**, extensions `pdo_mysql/mysqli/mbstring/xml/gd/curl`
   (gd re-check — see C2), `upload_max_filesize ≥ 32M`, `post_max_size ≥ 40M` (or leave — shipped
   `.htaccess` sets them on mod_php; on php-fpm set them in MultiPHP INI).
3. Create MySQL DB + user (utf8mb4), grant ALL on that DB.
4. Visit `https://domain/` → installer (requirements → database → admin → finish). Installer locks
   itself afterward (`/install` → 403).
5. `storage/` must be writable (755/775) — shipped `.htaccess` already denies web access.
6. Create cron jobs: `php /home/USER/app/cron/daily.php` daily + `cron/reminders.php` every 5 min
   (CLI `php`, not URL — cPanel Cron).
7. Force HTTPS (cPanel AutoSSL), set `APP_URL=https://domain` in `.env`.
8. Run Import Wizard (real workbook — see CUSTOMER-XLSX-VALIDATION.md), configure SMS (see
   SMS-PROVIDER-VERIFICATION.md), then restore/verify a backup (steps 10–11 above).

**No production changes were made. No production credentials exist in this report.**

## 4. Status

- **Staging: STAGING VERIFIED** (this environment — disposable, from the actual artifact).
- **Production/cPanel live: CONDITIONAL — EXTERNAL BLOCKERS REMAIN** (BLK-002: no cPanel host or
  credentials in sandbox; guide above is reproducible when access is granted).

---

## 5. Update — blocker-closure round (2026-12-24, second pass)

- **Reproducible tooling added to the repo:**
  - `cpanel-preflight.sh` — read-only preflight for the target host (artifact SHA/size/integrity/411
    entries; PHP ≥8.2 + extensions; upload limits; session path; DB connect + version via env-only
    credentials; rewrite/.htaccess; storage perms + web-denial; HTTPS; cron entries; error-log
    location). Self-test this round: **artifact mode 4/4 PASS** (SHA/size/integrity/entries); host
    mode correctly reports missing tooling in the current sandbox (no PHP CLI here) — it must be run
    on the real cPanel host for host-side PASSes.
  - `GO-LIVE-CHECKLIST.md` — full deployment sequence (17 steps) + verified-asset table.
- **Local staging is still NOT called live cPanel** — statuses unchanged:
  - Staging: **STAGING VERIFIED** (109/0, preserved log `MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/staging-run.log`).
  - Live cPanel: **CONDITIONAL — EXTERNAL BLOCKERS REMAIN (BLK-002)** — awaiting authorized host
    access; no production changes made or claimed.
- Evidence separation: release evidence = commits ≤ `22a0da2` + tag `v0.3.0`; this round's tooling and
  report updates = subsequent development evidence (new commit), release untouched.
