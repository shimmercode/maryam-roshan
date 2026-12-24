# Maryam Roshan — Test Report (v0.3.0)

**Identity:** Maryam Roshan / مریم روشن
**Artifact under test:** `MaryamRoshan-Full-Release-0.3.0.zip`
**SHA-256 (ties every result below to this exact file):** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Size:** 2,106,538 bytes · 411 entries · testzip OK
**Test environment:** independent DB `maryam_wizard_test` on locally-built MariaDB 10.11.21 + PHP 8.2.28; app served by `php -S` with `tools/dev-router.php`
**Statuses used:** PASS / FAIL / BLOCKED / NOT TESTED only

---

## 1. Automated suite (source tree byte-identical to ZIP content; tests excluded from ZIP by spec)

**Overall: PASS — 51 suites, 425 checks, 425 passed, 0 failed** (fresh DB, final run)

| Group | Suites | Checks | Status |
|-------|--------|--------|--------|
| Upgrade wizard (MigrationRunner 17, Orchestrator 37+13+4+4) | 5 | 75 | PASS |
| Legacy import (inputs/preflight/reader/reflection/autoMap/orientation) | 6 | 54 | PASS |
| Forms (schema/validation/engine/computed/scoring + live DB cycle + boundaries) | 7 | 60 | PASS |
| Accounting | 4 | 20 | PASS |
| AI | 8 | 47 | PASS |
| Loyalty/enterprise | 6 | 55 | PASS |
| CRM mobile normalization | 1 | 11 | PASS |
| Router/API/env/crypto/helpers/validation/Jalali/view | 9 | 65 | PASS |
| SMS/booking rules/registration/misc modules | 5 | 27 | PASS |
| Platform ledger/tables/rankings | 8 | 61 | PASS |
| **Total** | **51** | **425** | **PASS** |

Standalone re-runs: `upgrade_wizard 75/75`, `legacy_import 54/54`.

## 2. Static checks

| Check | Result | Status |
|-------|--------|--------|
| PHP lint — source (app/config/routes/public/database/tools/cron/tests) | 338 files, 0 failures | PASS |
| PHP lint — re-extracted ZIP | 323 files, 0 failures | PASS |
| PHP lint — tests dir | 13 files, 0 failures | PASS |
| Route inventory | 340 declared = 340 inventoried; missing 0 | PASS |
| Admin routes without Auth | 0 | PASS |
| Admin POST routes without CSRF | 0 | PASS |
| به‌زودی / Coming-soon remnants | 0 | PASS |

## 3. E2E — fresh install (test DB dropped and recreated)

| Step | Result | Status |
|------|--------|--------|
| `/install/database` requirements | 200 | PASS |
| POST database step (writeEnv) | 302 | PASS |
| POST admin step | 302 | PASS |
| `/install/finish` + `installed.lock` 0.3.0 | 200 | PASS |
| Login (`09121110001` / JSON) | 200 `success:true` | PASS |
| `/admin`, `/admin/system/upgrade`, `/admin/import/legacy`, `/admin/settings` | 200 each | PASS |
| `/admin/integrations` (post-fix) | 200, 8 seed rows | PASS |

## 4. E2E — Upgrade Wizard (14 stages)

| Check | Result | Status |
|-------|--------|--------|
| run loop → final state | **COMPLETED, 100%, 14/14 OK** | PASS |
| version stages | installed 0.3.0 vs code 0.3.0, equal-version recheck mode | PASS |
| php/extensions/disk | PHP 8.2.28 ≥8.2.0;10/10 required extensions; storage writable | PASS |
| database_conn | OK (permissions checked) | PASS |
| lock | held per run_id | PASS |
| backup_create | `backup-20261219-151455.sql` | PASS |
| backup_validate | valid, ≥130 CREATE TABLE sampled | PASS |
| migration_plan / migrations_run | 4 planned, 4 already applied, 0 re-run | PASS |
| integrity | **155/155 tables present**, migration checksums match | PASS |
| record_version | `installed.lock` version+`upgrade_source:'web-wizard'` | PASS |
| final_report | **14/14** (self-count fix verified live) | PASS |
| failure path (unit) | deterministic downgrade rejection → FAILED → blocked → retry PENDING | PASS |

## 5. E2E — Import Wizard (synthetic XLSX)

| Check | Result | Status |
|-------|--------|--------|
| upload + preflight (OOXML mime) | accepted | PASS |
| preview + auto_map | `mobile:0, first_name:1` | PASS |
| explicit admin confirm | required before run | PASS |
| run → COMPLETED | `imported=2, invalid=0`, `rows_read=2=total_rows` (header skipped) | PASS |
| file-level dedup (SHA256) | re-upload → `DUPLICATE_FILE` reject | PASS |
| logical dedup (mobile) | same mobile + new name → `duplicate`, **no overwrite** (original row intact) | PASS |
| quarantine mechanism | dir `0700`, jsonl written for invalid rows (pre-fix evidence) | PASS |
| checkpoint/resume fields | checkpoint JSON persisted with counts/seq | PASS |
| 32MB cap & streaming reader | unit-covered (preflight + XlsxStreamingReader 11 checks) | PASS |
| **Real-world XLSX files** | originals lost in sandbox reset | **BLOCKED** |

## 6. E2E — extracted ZIP smoke (the shipped bytes)

| Check | Result | Status |
|-------|--------|--------|
| lint of extracted tree | 323/0 | PASS |
| forbidden files/content | none | PASS |
| login page/post | 200 / 200 success | PASS |
| admin, upgrade, import, integrations pages | 200 each | PASS |
| `/install/*` when installed | 403 (locked) | PASS |
| SHA before/after publish | identical (`9f64379d…199706`) | PASS |

## 7. Not executed (honest)

| Item | Status | Reason |
|------|--------|--------|
| Real-world XLSX E2E | BLOCKED | original input files lost; only synthetic fixtures exist |
| cPanel production deployment | NOT TESTED | no cPanel environment; production off-limits |
| Production migration / import | NOT TESTED | forbidden during packaging (Master Rule 11) |
| Login rate limiting | NOT TESTED | not exercised this cycle |
| External provider flows (SMS/telephony/AI/payment) | NOT TESTED | no credentials; ship `NOT_CONFIGURED` |

## 8. Regression rule

Any change to the source after this report requires rebuild + full re-verification (new SHA). The SHA above was computed after the final verification pass; no source changes followed.
