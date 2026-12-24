# Maryam Roshan — Module-by-Module Audit (v0.3.0)

**Identity:** Maryam Roshan / مریم روشن
**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · SHA-256 `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Scope:** SOURCE A = `ref/source-v2/salon.izadishop.ir/` · Test DB `maryam_wizard_test` (155 tables)

Status legend: PASS / FAIL / BLOCKED / NOT TESTED

---

## Summary

| Module | SQL | Sidebar/routes | Automated checks | Status |
|--------|-----|----------------|------------------|--------|
| core (schema, auth, install) | PASS | PASS | PASS | **PASS** |
| crm (customers) | PASS | PASS | PASS | **PASS** |
| accounting | PASS | PASS | PASS (20 checks) | **PASS** |
| operations (appointments) | PASS | PASS | PASS (9+ checks) | **PASS** |
| enterprise (loyalty) | PASS | PASS | PASS (54 checks) | **PASS** |
| forms (+chain+seed) | PASS | PASS | PASS (31 checks, incl. live DB cycle) | **PASS** |
| ai | PASS | PASS | PASS (47 checks) | **PASS** |
| platform (wizards) | PASS | PASS | PASS (75+54+17 checks + E2E) | **PASS** |
| integrations | **FIXED** | PASS | PASS (page E2E) | **PASS (after fix)** |
| sms/telephony/webhooks | PASS | PASS | partial | **PARTIAL → see rows** |

Final DB state: **155 tables present** (integrity stage PASS), **10/11 module markers written** (integrations marker written after fix).

---

## 1. core

- `database/schema.sql` + `database/modules/core.sql` (15 CREATEs, all `IF NOT EXISTS`).
- Install wizard: requirements → database (writeEnv) → admin → finish → `installed.lock` (0.3.0).
- E2E: fresh install PASS; `/install/*` locked (403) after install PASS.
- Suites: router (7), API response coverage (7), env parsing (9), crypto (14), helpers/validation (11), Jalali date (12), view vars (1).
- **Status: PASS**

## 2. crm (customers)

- Schema: `customers` with `uq_customers_mobile`, `uq_customers_code`; first_name/last_name/mobile.
- Mobile normalization suite (11 checks incl. Persian/Arabic digit handling) PASS.
- Import wizard writes customers with no-overwrite semantics — verified E2E (same mobile + different name → `duplicate`, original row untouched).
- **Status: PASS**

## 3. accounting

- `database/modules/accounting.sql` (5 CREATEs) ensured on demand; marker present.
- Suites: article cleanup (8), balance rule (4), P&L math (5), account nature (3) = 20/20 PASS.
- Wizard integrity stage includes accounting tables in the 155-table expectation.
- **Status: PASS**

## 4. operations

- `database/modules/operations.sql` (1 CREATE) ensured; appointment-rule suite (9) PASS.
- **Status: PASS**

## 5. enterprise (loyalty)

- Suites: score bands (14), repeat-streak action (9), streak break (2), cancellation article-39 (12), table integrity (7), configurability (11) = 55/55 PASS.
- **Status: PASS**

## 6. forms (+ forms_chain + forms_seed)

- Bundle handled by `ModuleSchema::BUNDLES['forms']` — all three parts ensured; markers present.
- Suites: schema (7), validation (11), price engine (8), computed field (3), weighted scoring (7) + **live-DB cycle (27) + access boundaries (2)** = 58 PASS (integration cycle creates its own staff fixture when DB is empty).
- **Status: PASS**

## 7. ai

- `database/modules/ai.sql` (3 CREATEs) ensured; suites: rule-based offers (10), cap/priority (4), thresholds (2), client-without-service (6), capability list (3), safe fallback (12), anomaly detection (6), KPI/campaign interpretation (4) = 47/47 PASS.
- **Status: PASS**

## 8. platform (upgrade & import wizards)

- New in0.3.0: `UpgradeOrchestrator` (14 stages), `MigrationRunner`, `LegacyImportService`, `XlsxStreamingReader`, controllers/views/routes (13 system routes).
- Unit suites: upgrade_wizard 75/75, legacy_import 54/54, MigrationRunner 17/17 PASS.
- E2E: wizard 14/14 COMPLETED (fresh DB) incl. backup_create → backup_validate (159,125 B, ≥130 CREATE TABLE) → migration_plan/runs (4/4 applied) → integrity (155 tables) → record_version → report 14/14.
- Import E2E: upload → auto_map (`mobile:0, first_name:1`) → confirm → run COMPLETED (`imported=2, invalid=0`); file-SHA dedup (`DUPLICATE_FILE`); logical dedup (duplicate rows, no overwrite); header row skipped; quarantine dir `0700` + jsonl files.
- **Status: PASS**

## 9. integrations — audit finding & FIX

**Finding (FAIL → fixed):** `database/schema.sql` defined `integrations` with a legacy shape (`name/provider/type/config`) while the application (`IntegrationService`) and `database/modules/integrations.sql` use `code/category/title/sort_order/config_json`. On fresh installs the module seed failed (`Unknown column 'code'`) and every integrations page would crash.

**Fix:**
1. `schema.sql` table definition aligned to the module/app shape (unique `code`).
2. `ModuleSchema::retireLegacyIntegrations()` — if a legacy-shaped table exists it is `RENAME`d to `integrations_legacy_<timestamp>` (data preserved, never dropped), then the module CREATE+seed runs.

**Verification:** fresh install → `/admin/integrations` **200**, **8 seed rows** (telephony, call_transcription, ai_provider, sms, payment_gateway, whatsapp, instagram, storage — all `NOT_CONFIGURED`), marker written, zero new `Module schema failed` log entries. Extracted-ZIP smoke: integrations 200.
**Status: PASS (after fix)**

## 10. sms / telephony / webhooks

- SMS: suite (3) PASS — sending degrades safely without API key.
- Telephony: controller routes present (calls, analyse, store); **deep telephony flows NOT TESTED** (no telephony backend in test env).
- Webhooks: `integration_webhooks` queries present in `IntegrationService`; end-to-end webhook delivery **NOT TESTED** (no external caller).
- **Status: PARTIAL — core PASS, external integrations NOT TESTED**

---

## What this audit did NOT cover

- Business flows requiring real external providers (SMS gateway, telephony, AI provider, payment gateway) — **NOT TESTED** (no credentials; by design they are `NOT_CONFIGURED`).
- Production cPanel deployment — **NOT TESTED** (environment unavailable; production off-limits).
- Real-world XLSX files — **BLOCKED** (originals lost; synthetic fixtures used).
