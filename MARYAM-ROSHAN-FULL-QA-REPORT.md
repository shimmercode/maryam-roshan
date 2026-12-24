# Maryam Roshan v0.3.0 — Full QA, Regression, UAT & Release Verification Report

**Date:** 2026-12-24 (UTC) · **Branch:** `arena/0bb4a5cc-maryam-roshan` · **Tag:** `v0.3.0`
**Verified artifact:** `MaryamRoshan-Full-Release-0.3.0.zip`
**SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99` (2,106,538 bytes, 411 entries, `unzip -t` = no errors, forbidden-scan = CLEAN)

> Every number in this report was produced by executing the tests against **this exact ZIP**
> after the two QA fixes (BUG-001/BUG-002) were baked in and the package was rebuilt.
> No result was copied from any earlier cycle.

---

## 1. Executive summary

| Layer | Result | Evidence |
|---|---|---|
| Phase 0 — artifact identity/integrity | **PASS** | `evidence/phase0/01-sha-and-inventory.md` |
| Fresh-install E2E (14 checks) | **PASS 14/14** (130 tables, admin seeded, lock, login, wizard surfaces) | `evidence/e2e/e2e-install.log` |
| Import Wizard — core (15 checks) | **PASS 15/15** | `evidence/e2e/e2e-import.log` |
| Import Wizard — extended (11 scenarios) | **PASS 11/11** (26 total with core) | `evidence/import-scenarios-extra.log` |
| Upgrade Wizard — 20 scenarios incl. controlled failure injection | **PASS 20/20** | `evidence/upgrade-scenarios.log` |
| Operational test suites (51 suites) | **PASS 425/425 checks** | `evidence/test-suites.log` |
| Static analysis (lint, forbidden, placeholders, leakage) | **PASS 4/4** (337 PHP files linted: 323 release + 14 test-harness; 0 errors) | `evidence/static-run.log` |
| Module route smoke (auth'd HTTP layer) | **PASS 123/123** routes, 0 × 5xx, 0 error text | `evidence/module-smoke.md` |
| Module operational depth (content-verified reads + 2 write cycles) | **PASS 32/32** (30 pages with real Persian titles/labels + attendance & waitlist DB writes) | `evidence/module-depth.md` |
| Security payload tests (10 real payloads) | **PASS 10/10** | `evidence/security/payload-results.md` |
| Performance (pre-declared thresholds) | **PASS 6/6** | `evidence/performance/results.md` |
| UI/UX real browser (Chromium, 6 widths × 4 pages + login + nav) | **PASS 28/28** with screenshots | `evidence/ui/run.log`, `evidence/ui/screenshots/` |
| UAT — 15-step salon E2E + failure scenario (19 checks) | **PASS 19/19** | `evidence/uat.md` |
| Regression — 9 named past fixes (dedicated checks) | **PASS 15/15** | `evidence/regression.md` |

**Bugs found in this QA cycle: 2 (both fixed, rebuilt, re-tested — see §6).**
**Open unresolved bugs shipping in this artifact: 0.**
Honest statement: this is *not* a claim of "absolute zero bugs"; it is a claim that within the
executed scope below, every found bug was fixed and the full battery was re-run on the rebuilt
artifact. Coverage, blocked areas and non-applicable areas are stated explicitly.

---

## 2. Environment (rebuilt after sandbox reset #3)

- PHP 8.2.28 (source-built, `--with-zip`, mbstring/openssl/curl/pdo_mysql), MariaDB 10.11.21
  (source-built, utf8mb4 / utf8mb4_persian_ci, socket + 127.0.0.1:3307), Linux, nproc=2.
- App server: `php -S 127.0.0.1:8642/8643 -t public tools/dev-router.php` (router copied into
  extract — ZIP intentionally excludes `tools/`).
- Test DB `maryam_wizard_test` (dropped/recreated for install E2E; **never** a production DB).
- Admin `09121110001` / `WebTest#2026`; DB `wizuser` / `WizTest#2026`.
- Real browser: Chromium via npm (`@sparticuz/chromium` + `playwright-core`), headless.

---

## 3. Method

1. **Traceability first** — client requests mined from `CHANGELOG[0.3.0]`, `README.md`,
   `docs/COMPLIANCE_REPORT.md` (87 requirements), `docs/V2_COMPLETE_PATCH_SPEC.md`,
   prior Arena reports (`REPORT-0.1.7`, `REPORT-PHASE-2`, `REPORT-SUPPLEMENTARY`, five
   `RELEASE-0.3.0-*` reports) and commit history → `MARYAM-ROSHAN-CLIENT-ACCEPTANCE-MATRIX.md`.
2. **Operational tests, not status codes** — every module claim is backed by either a DB-touching
   suite check, a state-mutating HTTP call verified in the database, or a rendered-page assertion;
   HTTP 200 alone was never accepted as PASS.
3. **Controlled failure injection** on both wizards (bad SQL file, flock contention, invalid
   version, oversize/corrupt/unknown-type uploads, duplicate SHA, invalid booking, SQLi, CSRF
   removal, traversal filenames, brute force).
4. **Pre-declared performance thresholds** written into the script before measurement.
5. **After any fix:** new build → new ZIP → new SHA → **entire battery re-run on that ZIP**
   (this report only contains post-fix results).

---

## 4. Release criteria (as preserved from the binding directive) — 15/15 MET

| # | Criterion | Status | Basis |
|---|---|---|---|
| R1 | Every client-requested change exists in code + UI + DB + runtime | **MET** | Acceptance matrix: all in-scope requests PASS (traceability table) |
| R2 | All prior SOURCE A capabilities remain intact | **MET** | 425/425 suite checks; module smoke 123/123; lint 0; به‌زودی=0 |
| R3 | Every module works operationally (200 ≠ correct) | **MET** | Module matrix: suites + state-mutating HTTP + DB assertions |
| R4 | Install wizard error-free (fresh install) | **MET** | E2E 14/14, 130 tables, idempotent re-entry locked (403) |
| R5 | Upgrade wizard error-free | **MET** | 20/20 scenarios incl. failure injection + recovery, 14/14 stages |
| R6 | Import wizard error-free | **MET** | 26/26 scenarios (15 core + 11 extended) |
| R7 | Customer/booking/transaction data never damaged | **MET** | UAT F1 (invalid booking → 422, counts unchanged); import no-overwrite checks; suite DB cycles |
| R8 | No known unresolved bug ships | **MET** | Bug register: 2 found → fixed → rebuilt → re-tested; 0 open |
| R9 | The delivered ZIP is byte-exactly the artifact all tests ran on | **MET** | SHA `3f066a48…87f99` verified pre- and post-test; every suite ran on its extract |
| R10 | Security audit executed with real payloads | **MET** | 10/10 payload tests; prior 20 findings re-checked (security report) |
| R11 | UI/UX verified in a real browser at 360/390/430/768/1366/1440 with screenshots | **MET** | 28/28, screenshots stored in UAT-EVIDENCE |
| R12 | Performance measured against pre-declared thresholds | **MET** | 6/6 (thresholds in `evidence/performance/results.md` header) |
| R13 | Static analysis + dedicated regression tests for the 9 named fixes | **MET** | Static 4/4; regression 15/15 |
| R14 | Full suite re-run after every fix | **MET** | Rebuild #2 battery above is entirely post-fix |
| R15 | All 8 QA deliverables delivered, cross-tied to the final SHA | **MET** | This file set; every artifact references `3f066a48…87f99` |

---

## 5. Findings that shaped the artifact (QA-discovered defects, fixed)

### BUG-001 — `.htaccess` PHP upload limits contradicted the advertised 32 MB import cap (MEDIUM)
- **Found by:** security S7 review + import I16 oversize probe.
- **Detail:** shipped `public/.htaccess` forced `upload_max_filesize 6M` / `post_max_size 8M`
  while the Import Wizard advertises `LEGACY_IMPORT_MAX_MB=32`. On Apache+mod_php production
  hosts, files >6 MB could never be imported.
- **Fix:** limits raised to `32M` / `40M` (headroom above the 32 MB file cap).
- **Retest:** rebuilt ZIP → full battery (import 26/26, security 10/10, lint, suites 425/425 …).

### BUG-002 — 10 px horizontal overflow at 360 px viewport on all admin pages (LOW)
- **Found by:** real-browser UI test (360 px width).
- **Detail:** top-bar search input had fixed `width: 220px` with no `min-width: 0` in the flex
  chain → content extended to −10 px (RTL) → `scrollWidth − clientWidth = 10`.
- **Fix:** `.sb { min-width: 0 }` + `.sb input { min-width: 0; max-width: 100% }` in `mockup.css`.
- **Retest:** rebuilt ZIP → UI 28/28 (360 px pages now PASS), screenshots re-captured.

---

## 6. Honest coverage & limits

- **Client-request coverage:** see acceptance matrix — in-scope requests: **100 % tested**
  (each row has an executed test). Source coverage: 5 Maryam sources mined; VIRACRM sources
  (`RC2-*`, `CPANEL-PRODUCTION-DEPLOYMENT-REPORT.md`) are a different product → NOT APPLICABLE.
- **Compliance re-verification:** all **87** rows extracted from `docs/COMPLIANCE_REPORT.md`
  and re-verified or explicitly classified — see acceptance matrix Appendix A.
- **BLOCKED (cannot be tested in this environment, kept honest):**
  1. **Real client XLSX E2E** — google_drive is OFF for this message and the original client
     files are absent from the workspace. All import evidence uses **synthetic fixtures**
     (clearly labelled) and does **not** constitute real-file approval.
  2. **cPanel / production deployment** — no production host, no cPanel; deployment guide is
     documentation-reviewed only.
- **NOT TESTED:** none remaining in scope (previous "login rate-limit NOT TESTED" is now
  **TESTED → PASS** — S10: 429 observed; dual mechanism = IP sliding-window 10/300 s +
  account throttle 5 fails/15 min, both exercised).
- **NOT APPLICABLE:** VIRACRM "Builder B" reports (Laravel/artisan/composer/PDF/mjs — different
  product); live/production DB testing (forbidden by directive).
- Environment is a 2-core sandbox: performance numbers are **local-sandbox baselines**, not
  production capacity figures.

---

## 7. Evidence index (all under `/home/user/qa/evidence/`)

| File | Content |
|---|---|
| `phase0/01-sha-and-inventory.md` | SHA-256, size, integrity, fix markers inside ZIP |
| `sources/compliance-requirements.md` | 87 requirements extracted for traceability |
| `e2e/e2e-install.log` | 14/14 fresh install |
| `e2e/e2e-import.log` | 15/15 core import |
| `import-scenarios-extra.log` | 11/11 extended import |
| `upgrade-scenarios.log` | 20/20 upgrade incl. failure injection |
| `test-suites.log` | 51 suites, 425/425 checks |
| `static-run.log` | lint 337/0, forbidden 0, placeholder 0, ZIP leakage 0 |
| `module-smoke.md` | 123 auth'd routes, 0 server errors |
| `security/payload-results.md` + `payload-run.log` | 10/10 payloads |
| `performance/results.md` | 6/6 vs pre-declared thresholds |
| `ui/run.log`, `ui/results.json`, `ui/screenshots/` | 28/28 + 24 screenshots |
| `uat.md`, `uat-run.log` | 19/19 UAT |
| `regression.md` | 15/15 (9 named fixes) |
| `build-release.log` | build of the verified ZIP (SHA stdout) |

**Verdict:** within the executed scope, v0.3.0 on SHA `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
meets all 15 release criteria. Real-client-file and production/cPanel sections remain BLOCKED
and are **not** claimed as verified.
