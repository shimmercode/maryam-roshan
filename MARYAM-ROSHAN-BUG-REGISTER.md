# Maryam Roshan v0.3.0 — Bug Register (QA cycle 2026-12-24)

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
(built *after* the two fixes below; the entire test battery was re-run on this build)

**Status vocabulary:** OPEN / FIXED-RETESTED / CLOSED (observation) / BLOCKED / NOT TESTED / NOT APPLICABLE.

## A. Defects found by this QA cycle

| ID | Sev | Title | Detail | Detection | Fix | Retest on new ZIP | Status |
|---|---|---|---|---|---|---|---|
| **BUG-001** | **MEDIUM** | `.htaccess` PHP limits contradict the 32 MB import cap | Shipped `public/.htaccess` forced `upload_max_filesize 6M` / `post_max_size 8M` while the Import Wizard advertises `LEGACY_IMPORT_MAX_MB=32`; on Apache+mod_php hosts files >6 MB were un-importable | Security S7 review + I16 oversize probe (33 MB rejected with PHP-level warning) | Limits raised to **32M / 40M** in SOURCE A `public/.htaccess` | Rebuilt ZIP → import **26/26**, S7/S8 **PASS**, lint 0, suites 425/425, full battery green | **FIXED-RETESTED** |
| **BUG-002** | **LOW** | 10 px horizontal overflow at 360 px on all admin pages | Top-bar search `input` had fixed `width:220px` without `min-width:0` in the flex chain → RTL content at −10 px → `scrollWidth−clientWidth = 10` on dashboard/upgrade/import at 360 px | Real-browser UI test at 360 px | `.sb { min-width:0 }` + `.sb input { min-width:0; max-width:100% }` (`mockup.css`) | Rebuilt ZIP → UI **28/28** (360 px pages PASS, screenshots re-captured) | **FIXED-RETESTED** |

**Open bugs shipping: 0.** (No "zero absolute bugs" claim beyond this executed scope — see §C.)

## B. Test-harness defects found & fixed (product not affected — logged for honesty)

| ID | What | Resolution |
|---|---|---|
| T-01 | Fixture generator produced a corrupt `.xlsm` (reopen-with-OVERWRITE truncated the container) → R4 first attempt failed on a bad fixture | Generator rewritten (macro content-type set at creation); valid xlsm now accepted (R4 PASS) |
| T-02 | UAT: duplicate mobile / fixed time caused `422 unique` and `409 DOUBLE_BOOKING` on re-run | Unique mobile + unique seconds-based time per run; both product validations documented as **working as designed** |
| T-03 | Security S10 first run passed `csrf_token=x` → measured the CSRF gate (419), not the rate limiter | Re-run with fresh valid token per attempt → 429 measured (true rate-limit PASS) |
| T-04 | S10 triggered the product's *real* account throttle, blocking later logins (UI test) | Cleared **test-DB** `login_attempts` failures + `storage/cache/ratelimit` (test state only; no code change) |
| T-05 | Upgrade state left `RUNNING` by unit-test side effect before R2/R3 | Regression script now completes a fresh run before asserting (R2/R3 PASS) |
| T-06 | Earlier scripts: wrong response nesting (`data.*`), `wait` typo, subshell counters, `q` vs `search` param, `settings.value` vs `setting_value`, `/admin/transactions` route, staff↔service not seeded without demo_data, `grep -P` locale Persian check | All corrected; product behaviors behind each failure were verified **correct** (validation, unique constraints, demo-seed gating) |

## C. Blocked / not-tested / not-applicable (never counted as PASS)

| ID | Item | Status | Reason |
|---|---|---|---|
| **BLK-001** | Real client XLSX end-to-end import (incl. REPORT-SUPPLEMENTARY price-matrix «E») | **BLOCKED** | google_drive is OFF for this message and original client files are absent. All import evidence uses **synthetic fixtures**, labelled as such — this is **not** real-file approval. Turn google_drive on to clear. |
| **BLK-002** | cPanel / production deployment verification | **BLOCKED** | No production host or cPanel in sandbox; guide reviewed as documentation only |
| **BLK-003** | Live SMS carrier delivery (module audit: sms PARTIAL) | **BLOCKED** | No provider credentials in sandbox; safe-failure path suite-tested |
| **NT-001** | Production PHP `post_max_size`/`upload_max_filesize` actually raised on a real host | **NOT TESTED** | Belongs to BLK-002 scope; app preflight reports the effective values at upload time |
| **NA-001** | VIRACRM `RC2-*` + `CPANEL-PRODUCTION-DEPLOYMENT-REPORT.md` checks | **NOT APPLICABLE** | Different product (VIRACRM "Builder B" — Laravel/artisan/composer/PDF/mjs) |
| **NA-002** | Native/PWA application build | **NOT APPLICABLE** | Out of web-release scope (source doc: «PWA ممکن، بومی خیر») |
| **NA-003** | Tests against live/production DB | **NOT APPLICABLE** | Forbidden by directive; only disposable local DBs used |

## D. Prior-cycle findings disposition

| Prior item | Disposition this cycle |
|---|---|
| SECURITY-AUDIT #20 login rate-limit «NOT TESTED» | **CLOSED → PASS** (S10: 429 via IP window + account throttle) |
| REPORT-SUPPLEMENTARY «E» price matrix | remains **BLOCKED** (BLK-001) |
| REPORT-SUPPLEMENTARY «G» stress | **CLOSED → PASS** under declared thresholds (perf T1–T6 incl. 20-concurrent; scope = local sandbox) |

**Summary: 2 defects found → FIXED-RETESTED · 0 open shipping bugs · 3 BLOCKED · 1 NOT TESTED · 3 NOT APPLICABLE.**
