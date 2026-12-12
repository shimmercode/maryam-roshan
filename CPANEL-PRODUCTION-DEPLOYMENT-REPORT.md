# CPANEL PRODUCTION DEPLOYMENT REPORT — VIRACRM RC2 (Builder B)

**Date:** 2026-12-12 (UTC) · **Sandbox session:** arena/0bb4a5cc-maryam-roshan
**Artifact under evaluation:** `viracrm-1.0.0-99e3939bfdd6.zip` (Builder B, official) and a source-rebuilt twin
**Status of real cPanel installation:** **NOT INSTALLED — no cPanel, URL, or domain was ever available to this session. Nothing below may be read as an installation claim.**

---

## Section 1 — Completed and verified (this session, on this machine)

### 1.1 Artifact identity and integrity

| Item | Value |
|---|---|
| Official RC2 zip (Builder B) | `vira/dist/viracrm-1.0.0-99e3939bfdd6.zip` — **sha256 `4d191cf1831b836687c04d5825d2846af81366e7d5f5f9d14490a10e89927a3611`**, 107,415,069 bytes, 8,885 entries — byte-identical to the shipped baseline recorded in `docs/ACCEPTANCE_REPORT_RC2_BUILDER_B.md` |
| Builder B rebuilt from source (same git ref `99e3939bfdd6`) | `dist/viracrm-1.0.0-99e3939bfdd6.zip` — **sha256 `910f9ac4186a0bd0058f5d110c27132a8ea0277963c0232f1a5b22925b0cde0a`**, 112.89 MB, 10,923 entries (9,515 source files), `RELEASE-METADATA.json` head `99e3939bfdd6`, denylist **0 leaks**, vendor included. Byte differences vs the official zip are build-host environment (timestamps/paths); source identity is the same commit |
| Builder A (`build-release-zip.mjs`) | **Not used** — mission forbids it as official |
| Denylist proof (rebuilt) | Verify pass: **0 `.env`-basename files, 0 leaks**, no tests/, no private audits, no OPEN_DECISIONS, no root `phpunit.xml` |

### 1.2 Extract + boot (rebuilt artifact, `/tmp/rc2-extract/viracrm-1.0.0`)

- `php artisan key:generate` ✅ · **21 migrations** ✅ · `php artisan db:seed` ✅ (production-safe seeder)
- `php artisan vira:install-check` → **25 checks: 0 failed, 7 warned → READY**
  - WARNs are honest environment gaps: `gd` absent, `APP_ENV=local`, credential/backup/pdf keys absent, storage symlink (installer step), ALREADY INSTALLED (post-seed state)
- Compiled assets (`public/build/*`) present · Vazirmatn fonts load without fallback · `php -l` on the artifact’s `vendor/composer/autoload_real.php` passes
- Official zip independently extracted and its `RELEASE-METADATA.json` matches the shipped identity (§1.1)

### 1.3 Test suite (real `php artisan`-grade code paths, real ext-intl)

```
tests: 59 | passed: 59 | failed: 0 | aborted: 0 | assertions: 2511 | 86405 ms
(command: APP_ENV=local php -d memory_limit=2048M tests/run.php)
```

- **59/59 with real ICU76.1 intl** — no stubs, no mocks; `ext-intl` present as REQUIRED (never bypassed)
- CT-05 (CSRF-419) and C4 (web security) pass simultaneously only with the proven external-first `APP_ENV=local` recipe

### 1.4 Backup / restore hardening — `tools/checks/backup-hardening.mjs`: **16/16 PASS**

Runs real `vira:backup`/`vira:restore` through `artisan-probe.php` against a private copy of the seeded database (shared fixture sha `bb3564226dfe9fc5…` unchanged before/after — BK-13):

- BK-01 no key → refuses, writes nothing · BK-02 malformed key → exit 1 · BK-03/BK-04 anything under `public/` refused, `public/` clean · BK-05 default destination outside docroot
- BK-06 `--path` outside docroot accepted → `vira-backup-…vbk1` produced
- BK-07 container `VIRABK1`, `cipher=aes-256-gcm`, `kdf=hkdf-sha256`, salt/IV/GCM tag present
- BK-08 payload **7.990 bits/byte** (random = 8), no SQLite magic, no plaintext Persian — encrypted at rest
- BK-09 detached `.sha256` beside container · BK-10/BK-11/BK-16 wrong key & flipped bit → exit 1, `restore_failed` audit, **0 data tables changed**
- BK-12/BK-14/BK-15 restore into a fresh DB: row counts reconcile, **all 65 data tables logically identical (253 rows)**, `pragma foreign_key_check` clean, no orphan references

### 1.5 PDF export flow — `tools/checks/pdf-flow.mjs`: **44/44 PASS** (native PHP 8.4.28)

- Runs real HTTP through the product’s own routes (login → contract/payslip/credential/password routes)
- Key proofs: no-`VIRA_PDF_KEY` → **409** and no bytes emitted (contract + payslip); public project PDF still 200 (by policy); GET on POST-only password route → **405**; injected `doc_type` ignored; password routes show the exact password the PDF requires (contract/payslip/credentials all matched); audit rows never contain the password; no password extractable from project-scoped routes; `no-store` headers on password pages
- Environment notes: executed with `VIRA_PHP_BIN` (native) — the wasm PHP 8.3.36 runner has **no intl** and cannot boot Laravel; flow base DB was a private copy + `DemoDataSeeder` (`VIRA_BASE_DB`), shared fixture untouched

### 1.6 PDF encryption acceptance — `tools/checks/verify-pdf-acceptance.py`: **16/16 PASS** (native)

- Fixtures generated natively (`make-pdf-fixtures.php`): protected contract PDF 22,686 B, correct password derived per spec
- Password derivation verified against the documented domain: PHP `PdfPassword::derive` HMACs **`pdf:v1:<type>:<id>`** (matches `docs/PDF_SECURITY_POLICY.md`); checker corrected from stale `v1:` message to `pdf:v1:` (checker-only fix; `tools/` is denylisted from the artifact — product untouched)
- F1–F6 suite: encryption present, wrong password fails, right password decrypts (`pypdf` `PasswordType.USER_PASSWORD`), permissions, no key leakage, audit behaviour

### 1.7 G-1 and G-4 (accepted earlier in the RC2 record)

- **G-1 PASS** and **G-4 PASS** per `docs/ACCEPTANCE_REPORT_RC2_BUILDER_B.md` / `ACCEPTANCE_PREPARATION_REPORT.md` (G-4 on the official zip: 66 tables · 27 files · 27/27 hashes · tamper detected · source DB absent)

### 1.8 Prepared staging materials (no live system touched)

- `docs/CPANEL_INSTALLATION_GUIDE.md`, `docs/SERVER_REQUIREMENTS.md` (**intl REQUIRED, never stub**), `docs/DEPLOYMENT_RUNBOOK.md`, `docs/cpanel-production-checklist.md` (**the 14-item G-6 checklist**, exact evidence cells required per item)
- Staging database prepared for evidence runs: MariaDB 10.11.20, DBs `vira_staging_rc2` / `_restore`, least-privilege user `vira_rc2_test` (grants scoped; `frdsgais_maryam` **denied** — production isolation proven)
- Zero production writes: no refunds, no DNS changes, no config on any host, no credentials printed anywhere (keys generated in-place, never echoed)

---

## Section 2 — Installed but not fully tested

| What | State | Gap |
|---|---|---|
| **PHP 8.4.28 CLI** (intl/ICU 76.1, pdo_mysql, mysqli, sqlite3, pdo_sqlite, zip, phar) | Built and installed **in this sandbox** under a user prefix | Not a hosting PHP; 8.4 is **not** the target line (8.2/8.3). Hosting PHP untested |
| **MariaDB 10.11.20** staging instance | Running here; suite/probes used it only for connection tests | **Not MySQL 8** — G-2 demands the exact MySQL 8 version on the target |
| Rebuilt zip extract+boot (§1.2) | READY on this machine | Rebuild ≠ official zip; official zip boot was verified earlier in the RC2 record |
| **G-5 five commands** | `composer --version` 2.7.7 ✅ · `install --no-dev` (81 pkgs) ✅ (after merging `installed.json` the stripped lock lost — see §3) · `post-autoload-dump` ✅ exit 0 · `post-create-project-cmd` ✅ exit 0 (pty; inner `migrate` stops at FK Finding-1, §3) · `validate --strict` **exit 2** (7 `require-dev` packages + lock `content-hash` mismatch — needs `update --lock`, blocked §3) | Not a clean-laptop proof: network + FK findings below |
| Suite / backup / pdf-flow / PDF acceptance (§1.3–1.6) | All green on this machine | Proves the code; does not prove any hosting |
| App-layer security controls (CSP HSTS, exact-419 CSRF, login-flow 4/4, PDF policy) | PASS in the RC2 acceptance record | Historical record — not re-created against a public URL |

---

## Section 3 — Blocked by hosting / environment (cannot be done from this sandbox)

1. **G-2 complete MySQL-8 proof.** Requires: exact MySQL 8 version recorded, **all 23 checks** in `tools/checks/mysql-compatibility.php`, a real `vira:backup` `.vbk1` + `--verify` 7 gates, restore into an independent DB with row counts, zero skips/mocks.
   - Harness run here (`DB_CONNECTION=mysql DB_DATABASE=_vira_mysql_probe_rc2_1796990204`): **17 areas · 14 PASS · 2 FAIL · 1 SKIP** (log: `/tmp/g2_harness_run1.log`):
     - **FAIL `migrations-from-empty` (errno 150):** `project_assignments` FK references `employees` (id), but the employees table is only created in `2026_01_01_000600` while the referencing table is `…000400`. **Product defect — Finding 1** (the harness’s `app-crud` snippet also lacks the `autoload` require the product’s own `bootstrap/app.php` has — test-harness gap).
     - **SKIP `backup-on-mysql`:** the backup source refuses MariaDB’s `-- MariaDB dump` banner because it requires the literal `MySQL dump` header (`MysqlDumpSnapshotSource.php`, `BackupRestorer.php`). **On MariaDB this is a product block; on MySQL 8 it is expected to pass but is untested.** The validator was **not** patched (gate tampering forbidden).
     - The harness self-declares further uncovered areas → must be recorded in `docs/PRODUCTION_READINESS.md §3` when the gate is re-run for real.
   - No MySQL 8 exists in this sandbox (only MariaDB 10.11) and installing/running a second database server against the mission’s “no mocks” rule does not substitute for the target anyway.
2. **`composer update --lock` (and therefore a fully green `validate --strict`).** `repo.packagist.org:443` is unreachable from this sandbox (`curl: (35) SSL_ERROR_SYSCALL`) — outbound network block, not a product issue. Until it runs: lock `content-hash` and the 7 `require-dev` entries stay unreconciled.
3. **G-3 native TLS evidence** (`dig`, `openssl s_client`, chain, renewal dates). No target domain exists here and arbitrary outbound TLS is blocked (same network restriction). App-layer TLS/CSP/audit behaviour already PASSes in the acceptance record; the network-level proof must run where the domain lives.
4. **Real cPanel / URL / domain (G-6 on staging).** No hosting control panel, no URL, no credentials were ever provided. Nothing in Section 1 was installed on a host; the actual URL can never be claimed tested until it exists.
5. **Native PDF check tooling:** `verify-pdf-acceptance.py` needed `pypdf` (installed here) — on a build host it must be present or the check is not runnable; `pdf-flow.mjs` requires native PHP ≥8.2 with **intl** (wasm PHP cannot boot Laravel).

---

## Section 4 — Waiting for hosting admin

Exact expectations (from `docs/SERVER_REQUIREMENTS.md`, `docs/CPANEL_INSTALLATION_GUIDE.md`, `docs/cpanel-production-checklist.md` — the 14-item list):

1. **PHP 8.2 or 8.3** (8.4 not required) with the 13 required extensions; **`ext-intl` is REQUIRED — if missing on EasyApache, STOP and request its install; never stub it** (the 59/59 suite only holds with real intl).
2. Document root set to `…/vira-crm/public`; app root, `.env` (mode 600) and backups **outside** the docroot; `/.env` must answer **404/403** (404 preferred, 403 minimum).
3. `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generated **once** and never rotated casually.
4. Least-privilege DB user (no assumed `localhost`), database provisioned; **MySQL 8 client tools (`mysqldump`) available on the app host** — required by `vira:backup` (and the MySQL-8-vs-MariaDB header behaviour must be confirmed there, not patched here).
5. Native PHP CLI **absolute paths** in cron; **no `composer update`** on the host; lock file preserved; no `chmod 777` anywhere.
6. TLS certificate issuance/renewal (DNS changes only with explicit authorization — none has been given).
7. Firewall/PHP-FPM hardening per runbook; outbound notification providers left suppressed (non-delivery log provider for package D).

---

## Section 5 — Waiting for management

1. **Hosting access:** cPanel URL, credentials, and the real domain (never invented) + written authorization to touch the **staging** environment first; live production remains out of scope until staging passes the 14-item checklist.
2. **G-2 execution venue:** where the exact **MySQL 8** instance will run (hosting vs provisioned staging) so `mysql-compatibility.php` can be run to **23/23** with the `.vbk1`/verify/restore chain.
3. **Product defect dispositions (do not silently fix):**
   - **Finding 1 — migration FK order** (`employees` @ `000600` vs `project_assignments` @ `000400`): blocks `migrate:fresh`/full migrate everywhere; fixing it means editing a shipped migration → new artifact + full re-verification.
   - **Finding 2 — MariaDB backup banner** (`MySQL dump` literal): decide product fix vs “MySQL 8 only” policy; validators must not be patched to pass a gate.
   - **Lock reconciliation:** run `composer update --lock` + `composer validate --strict` when network allows, then re-record G-5.
4. **Which zip ships:** official `4d191cf1…` (baseline) vs this session’s source rebuild `910f9ac4…` (same commit, different build environment). Both are Builder B; only one may be published.
5. **Refund fix = separate release** — must not deploy merely because the file exists in the working tree; and **Package G disposition A/B/C** for the 3.4.2 incident (production writes remain frozen until explicit authorization).
6. **DNS / SSL issuance authorization** (none given; no records changed).
7. **Confirmation of suppression stance:** no real SMS/email/webhook/campaign from this release until approved.

---

## Gate scorecard (as of this report)

| Gate | State | One-line evidence |
|---|---|---|
| G-1 Builder B identity | **PASS** | Official zip sha `4d191cf1…27a3611` matches shipped record; rebuilt twin same commit, 0 denylist leaks |
| G-2 MySQL 8 + backup chain | **BLOCKED** | Harness 14/17 (2 product/test defects, 1 MariaDB skip); no MySQL 8 in sandbox; `.vbk1` chain untested |
| G-3 TLS on real domain | **BLOCKED** (app-layer PASS) | No domain/network here; CSP/HSTS/audit PASS in acceptance record |
| G-4 Builder B package verification | **PASS** | Official zip: 66 tables · 27 files · 27/27 hash · tamper ✓ · source absent ✓ |
| G-5 composer lifecycle (5 commands) | **PARTIAL** | install ✓ · post-autoload-dump ✓ · post-create-project-cmd ✓ (exit 0, inner FK Finding 1) · validate exit 2 · update --lock network-blocked |
| G-6 14-item cPanel staging | **PREPARED, NOT EXECUTED** | Checklist + guide + runbook delivered; no cPanel/URL exists to test |
| Local quality bar | **GREEN** | tests **59/59 · 2511 assertions** · backup-hardening **16/16** · pdf-flow **44/44** · PDF acceptance **16/16** · install-check **READY** |

## Rollback procedures (both required, prepared)

- **Code rollback:** restore the previous release zip/`public` tree from the release artifact store; `php artisan migrate:rollback` only for migrations applied by the failed release; keep `.env` and `storage/` untouched.
- **Database rollback:** `php artisan vira:restore --file=<container>` with the management-held `VIRA_BACKUP_KEY` (wrong-key/tampered containers refuse and are audited — proven BK-10/11/16); restore target must be an independent DB first, verified by row counts, then promoted. **The `.vbk1` chain itself is unproven on MySQL 8 (§3.1) — a real restore rehearsal is mandatory before any production reliance.**

## Evidence index

- Suite: `/tmp/final_suite.out` (59/59/2511) · G-2: `/tmp/g2_harness_run1.log` · G-5: `/tmp/pcc2.out`, `/tmp/pcc.typescript`
- Artifacts: `vira/dist/viracrm-1.0.0-99e3939bfdd6.zip` (+ `.sha256`, `.manifest.json`, `RELEASE-METADATA.json`)
- Extract: `/tmp/rc2-extract/viracrm-1.0.0` · PDF fixtures: `/tmp/real-protected.pdf`, `/tmp/real-plain.pdf`
- Checks: `tools/checks/{backup-hardening.mjs,pdf-flow.mjs,mysql-compatibility.php,verify-pdf-acceptance.py,login-flow.mjs}` · Docs: `docs/{CPANEL_INSTALLATION_GUIDE,SERVER_REQUIREMENTS,DEPLOYMENT_RUNBOOK,cpanel-production-checklist,PDF_SECURITY_POLICY}.md`
- Production isolation proof: `frdsgais_maryam` access denied from every probe; shared fixture sha `bb3564226dfe9fc5…` unchanged across all runs.
