# Maryam Roshan v0.3.0 — Regression Report (9 named past fixes)

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Method:** dedicated regression checks (script + suites + E2E markers) executed on the extracted
release tree after the QA fixes were baked in. Evidence: `evidence/regression.md` — **15/15 PASS**.

| # | Named past fix | Dedicated regression check | Evidence | Status |
|---|---|---|---|---|
| R1 | `version_compare` used `==` (installed>target slipped through) | Suite drives `version_target`: installed version **greater** than target ⇒ stage **FAILED** (only `<` proceeds) | `test-suites.log`: «version_target با نسخه نصب‌شده بالاتر FAILED می‌شود» + full-status FAILED assertions | **PASS** |
| R2 | Integrity stage of upgrade wizard | Live wizard run executed integrity: **155 expected tables present, migration checksums matched** | `regression.md` R2 + upgrade state `expected_tables:155` | **PASS** |
| R3 | Final report must count **14/14** stages | Live run → `final_report.stages_ok=14, stages_total=14` | `regression.md` R3 + U5 in `upgrade-scenarios.log` | **PASS** |
| R4 | OOXML mime/structure detection (xlsx/xlsm) | Valid **xlsm** fixture (macro-enabled content type, fixed fixture generator this cycle) accepted by preflight and batch-created; corrupt xlsx still cleanly rejected | `regression.md` R4 + I25 (clean `PREFLIGHT_FAILED`) | **PASS** |
| R5 | XLSX header detection (row 1 = header) | Positive: E2E preview `total_rows=2` from headered xlsx; negative/edge: headerless CSV → preview built with row1 consumed as header (documented behavior) | `e2e-import.log` «PASS: total_rows=2» + `regression.md` R5/R5b | **PASS** |
| R6 | Integrations module schema mismatch (`uq_integration_code`, `retireLegacyIntegrations`) | DB: `integrations.code` exists; unique index `uq_integration_code` present; `ModuleSchema::retireLegacyIntegrations` present in shipped code | `regression.md` R6a/R6b/R6c (SHOW INDEX / grep on extracted ZIP tree) | **PASS** |
| R7 | `settings.manage` on wizard + import (not the non-seeded `import.manage`) | Code: `authorize('settings.manage')` present in both controllers; runtime: both surfaces 200 for authorized admin | `regression.md` R7a/R7b/R7c | **PASS** |
| R8 | Import column-0 mapping (`empty(0)` trap) | E2E confirm with mapping `{"first_name":0,…}` accepted and rows imported | `e2e-import.log` «PASS: confirm accepted (empty(0) regression)» | **PASS** |
| R9 | Upgrade concurrency lock (flock) | U11 concurrent run while lock held → graceful JSON (no fatal, no corrupt state); after all runs `flock -n` shows lock **free**; U18 parallel runs left valid state JSON | `upgrade-scenarios.log` U11/U18 + `regression.md` R9/R9b | **PASS** |

## Supporting suite groups re-run green on this artifact

- Upgrade wizard group: MigrationRunner + Orchestrator suites (75 checks) — includes R1/R2/R3/R9 semantics.
- Legacy import group: input/preflight/reader/reflection/autoMap/orientation suites (54 checks) — includes R4/R5/R8 semantics.
- Full battery: **51 suites / 425 checks PASS**, lint **337 files / 0 errors**.

## New fixes made *by this QA cycle* (also regression-guarded going forward)

| ID | Fix | Guard now |
|---|---|---|
| BUG-001 | `.htaccess` upload/post limits 6M/8M → 32M/40M (align with import cap) | security S7 (directives review) + I16 oversize + import suite battery |
| BUG-002 | top-bar search flex chain `min-width: 0` (+`max-width:100%`) → no 360 px overflow | UI real-browser test asserts zero horizontal overflow at 360/390/430/768/1366/1440 |

**Regression verdict: 9/9 named fixes hold on SHA `3f066a48…87f99` (15 dedicated checks PASS).**
