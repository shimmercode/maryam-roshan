# Maryam Roshan — Build & Release Report (v0.3.0)

**Identity:** Maryam Roshan / مریم روشن
**Release:** `MaryamRoshan-Full-Release-0.3.0.zip`
**SHA-256:** `9f64379dbf1b23fb196065dbf2e2d8d46e46acb488295882d537606d69199706`
**Size:** 2,106,528 bytes · **Entries:** 411 · **Zip integrity:** testzip OK
**Download:** https://github.com/shimmercode/maryam-roshan/raw/arena/0bb4a5cc-maryam-roshan/MaryamRoshan-Full-Release-0.3.0.zip
**Release page:** https://github.com/shimmercode/maryam-roshan/releases/tag/v0.3.0
**Date:** 2026-12-10 (1405/09/19)
**Git:** branch `arena/0bb4a5cc-maryam-roshan`, head `04771c9`

---

## 1. Execution order (binding10 stages → completed)

| # | Stage | Status | Evidence |
|---|-------|--------|----------|
| 1 | Source lockdown (SOURCE A = `ref/source-v2/salon.izadishop.ir/`) | PASS | backup + filelist sha256 + mirror sha `fe966110…c3e547` |
| 2 | Toolchain build (no apt/composer/docker) | PASS | PHP 8.2.28 (official source tarball), MariaDB 10.11.21 (source), ncurses/curl/libfmt/bison 3.7.6 — markers PHP_OK / MARIADB_OK |
| 3 | Version & metadata | PASS | `config/app.php` 0.3.0, CHANGELOG `## [0.3.0]` |
| 4 | Coming-soon removal & cleanup | PASS | به‌زودی=0, `/soon/` routes=0, ComingSoonController/view deleted |
| 5 | Module-by-module audit | PASS (with fixes) | see `RELEASE-0.3.0-MODULE-AUDIT.md` — integrations schema bug found & fixed |
| 6 | Features: Upgrade Wizard + Import Wizard + security | PASS | see TEST-REPORT;14-stage wizard, XLSX/XLSM/CSV streaming import |
| 7 | Route/menu/permission audit | PASS | 340 routes = 340 inventory; admin-no-Auth=0; admin-POST-no-Csrf=0 |
| 8 | E2E battery on independent test DB | PASS | fresh install → wizard 14/14 → import → suite 425/425 (details in TEST-REPORT) |
| 9 | Package & verify | PASS | build_release.py → re-extract → lint 323/0 → secret scan clean → version consistency → SHA verified |
| 10 | Reports, manifest, link | PASS | this file +4 more + `release-manifest.json` |

## 2. Build pipeline fixes (this session, in order)

1. **MariaDB `setupterm` (73%)** — `readline.cmake` include-check lacked `CMAKE_REQUIRED_INCLUDES`; patched + `cmake -U HAVE_TERM_H` + `CPATH` export.
2. **MariaDB pcre2 link (76%)** — bare `-lpcre2-*` without `-L`; fixed with `LIBRARY_PATH` export.
3. **MariaDB wolfssl/feedback link (99%)** — `CPATH` caused `openssl/ssl.h` to resolve to real OpenSSL headers instead of wolfSSL compat headers → undefined `SSL_CTX_free`; removed `CPATH`, recompiled feedback; build completed `MARIADB_OK` (Ver 10.11.21).
4. **E2E script paths** — `mariadb-install-db` lives in `scripts/`, MariaDB prefix is `/home/user/local/mariadb10` (not toolchain), runtime needs `LD_LIBRARY_PATH` for OpenSSL 1.1 — all fixed in `e2e_*.sh`.
5. **Wizard E2E bug fixes** — `version_compare(..., '===')` TypeError → `'=='`; integrity stage now ensures module tables before diff and strips SQL comments (false `if` table); report stage counts itself (14/14 not 13/14).
6. **Import E2E fixes** — preflight accepted OOXML finfo mimes; xlsx header row no longer read as data (`skipHeader`); physical `row_no` corrected.
7. **Module audit fix** — `schema.sql` integrations table had legacy shape incompatible with app code; aligned + data-preserving legacy retire in `ModuleSchema`.

## 3. Verification battery (final artifact)

| Check | Result |
|-------|--------|
| Re-extracted ZIP lint | PASS — 323 files, 0 failures |
| Secret scan (files + content) | PASS — clean |
| Forbidden content | PASS — no .env/installed.lock/logs/keys/dumps/tests/tools/mrp/.git |
| Version consistency | PASS — config 0.3.0 = CHANGELOG 0.3.0 |
| Identity in files | PASS — README, CHANGELOG, reports, manifest |
| Route audit | PASS — 340=340, missing 0, admin-no-auth 0, admin-POST-no-csrf 0 |
| Test suite (fresh DB) | PASS — 51 suites, 425/425 |
| Fresh-install E2E | PASS — install→login→admin→wizard→import→integrations |
| Upgrade wizard E2E | PASS — 14/14 COMPLETED, backup+validate, migrations, integrity 155 tables |
| Import wizard E2E | PASS — dedup×2 levels, no-overwrite, quarantine, checkpoints |
| Extracted-ZIP smoke | PASS — all pages 200, install locked 403 |
| Real-world XLSX test | BLOCKED — originals lost (synthetic fixtures used) |
| cPanel production deploy | NOT TESTED — no environment; production off-limits |
| Production migration/import | NOT TESTED — forbidden (Master Rule 11) |

## 4. Artifact exclusions (verified)

`.env` (`.env.example` kept) · `installed.lock` · `*.key/*.pem/*.p12/*.pfx` · `database/dumps/` · `storage/{logs,cache,backups,documents,imports,sessions}` · `tests/` · `tools/` · `mrp/` · `.git/` · `public/uploads/*` (index kept) · `*.log`

Storage skeleton in ZIP: `storage/.htaccess` + per-subdir `.htaccess` (`Require all denied`) + `index.html`.

## 5. Environment notes

- Google Drive app was OFF this session — not used.
- Runtime artifacts (backup files, logs) carry sandbox-clock timestamps `2026-12-19` (UTC/+03:30); release date per session context is **2026-12-10 (1405/09/19)**.
- Test DB: `maryam_wizard_test` (independent, dropped & recreated for final verification).
- No production system was accessed at any point.

## 6. Checkpoint commits (pushed)

`a599e35` wizard suites · `c8f6356` cPanel guide + build script · `12c6b61` import permission/mapping fix · `e0b3acc` E2E bug fixes · `6eb078b` build-script fixes · `e5631f2` artifact · `04771c9` integrations fix + final artifact
