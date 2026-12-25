# FINAL — Requirements Traceability (Phase 1)

**Date:** 2026-12-25 · **Branch:** `arena/0bb4a5cc-maryam-roshan`
**Method:** requirements were *recovered* exclusively from artifacts inside this repository
(change logs, compliance report, prior QA reports, module registries, git history).
Nothing below was invented; gaps are flagged as gaps.

## 1. Recoverable sources

| # | Source (in repo) | What it contributed |
|---|---|---|
| S1 | `ref/source-v2/salon.izadishop.ir/CHANGELOG.md` `[0.3.0]` | The 18 client requests of the 0.3.0 release (CR-01…18 below) |
| S2 | `…/README.md` + `README_V2_COMPLETE_FA.md` | Module/capability inventory baseline |
| S3 | `…/docs/COMPLIANCE_REPORT.md` (87 requirements A–L groups) | Full requirement registry; had audited statuses (80 ✅ full, 5 ◐ partial, 2 ⚡ conflicting) |
| S4 | `…/docs/V2_COMPLETE_PATCH_SPEC.md`, `V2_COMPLETE_MANIFEST.json`, `ARCHITECTURE.md`, `ACCOUNTING_TRAINING_FA.md` | Architecture/spec decisions |
| S5 | Prior QA cycle reports: `MARYAM-ROSHAN-CLIENT-ACCEPTANCE-MATRIX.md` (CR-01…18, §3 prior asks, Appendix A 87), `REPORT-0.1.7.md`, `REPORT-PHASE-2.md`, `REPORT-SUPPLEMENTARY.md`, `RELEASE-0.3.0-*`, `RC2-*`, `MARYAM-ROSHAN-BUG-REGISTER.md`, `SMS-PROVIDER-VERIFICATION.md`, `PDF-CAPABILITY-ACCEPTANCE.md`, `CPANEL-*`, `GO-LIVE-CHECKLIST.md` | Defect reports, corrections, acceptance criteria, install requirements from earlier rounds |
| S6 | Git history + tag `v0.3.0` (`c25d559…`) | Fix provenance (BUG-001/BUG-002), release immutability |
| S7 | `MARYAM-ROSHAN-DEPLOYMENT-EVIDENCE/customer-import-results.md`, `CUSTOMER-XLSX-VALIDATION.md` §7, `FINAL-DEPLOYMENT-READINESS.md` passes 1–4 | BLK-001 real-data import decisions (2026-12-25) |

**Explicitly excluded (scope decision recorded in prior rounds):** `RC2-*` /
`CPANEL-PRODUCTION-DEPLOYMENT-REPORT.md` describe a *different product* (VIRACRM “Builder B”,
Laravel/Composer/PDF) and are **NOT** Maryam Roshan requirements.

**Unrecoverable / not found (flagged, not invented):**
- No standalone “original brief” document or chat transcript exists in the repo; the Master
  Prompt referenced by `COMPLIANCE_REPORT.md` is not itself present.
- No record of *rejected* design alternatives was found. One design artifact survives:
  `design/maryamroshan.html` (single mockup) shipped in the ZIP.
- Approved UI/UX changes are recoverable only through CHANGELOG entries + QA reports
  (e.g., removal of «به‌زودی», top-bar overflow fix) — there is no separate UX spec.

## 2. Client requests (S1) → implementation → evidence → status

Historical evidence = prior QA cycle on v0.3.0 ZIP `3f066a48…`; **Today** = re-executed
2026-12-25 on byte-identical code (and on v0.3.1 where noted). See `FINAL-QA-REPORT.md`.

| ID | Requirement (source) | Implementation | Evidence | Status |
|---|---|---|---|---|
| CR-01 | 14-stage internal upgrade wizard `/admin/system/upgrade` | `UpgradeOrchestrator`, `SystemUpgradeController` | Historical upgrade suite 20/20; Today: suites section “UpgradeOrchestrator” PASS (in 425) | PASS (historical + suite today) |
| CR-02 | Resume after refresh/crash; retry/restart; live progress; state in `storage/cache` | `upgrade-wizard-state.json`, retry/reset endpoints | Historical U4/U14/U15/U17; Today: suite state/reset checks PASS | PASS |
| CR-03 | `flock` concurrency blocking | `orchestrator.lock` | Historical U11/U18/U19 | PASS (historical) |
| CR-04 | `MigrationRunner` single point; idempotent `database/upgrade_*.sql` with disk markers | `MigrationRunner` | Today: suite “MigrationRunner — کشف فایل‌های ارتقا” PASS | PASS |
| CR-05 | Legacy Excel import wizard: 3 inputs (behavior→customers, transactions→invoice/payment, details→items) | `LegacyImportService`, `LegacyImportController` | Historical import 26/26; Today: suite LegacyImport sections PASS | PASS |
| CR-06 | Streaming XLSX/XLSM (XMLReader+ZipArchive), CSV separator + Windows-1256 detection | `XlsxStreamingReader` | Historical live uploads; Today: suite synthetic XLSX read PASS | PASS |
| CR-07 | 32 MB default cap (`LEGACY_IMPORT_MAX_MB`) | Preflight + `.htaccess` 32M/40M (BUG-001 fix, verified in tree today) | Historical I16; Today: `.htaccess` lines 63–64 confirmed | PASS |
| CR-08 | Two-level dedup (file SHA-256 + logical row key) | `file_sha256` + row keys | Historical DUPLICATE_FILE tests | PASS (historical) |
| CR-09 | Quarantine ambiguous rows → downloadable jsonl | Quarantine path | Historical mixed fixture + I19 | PASS (historical) |
| CR-10 | 400-row checkpoints + resume; explicit admin confirm; never overwrite existing customer/history | `CHUNK_ROWS=400` | Historical I26 (5,001 rows) | PASS (historical) |
| CR-11 | `legacy_import_batches` table + `upgrade_0.3.0_wizards.sql` + same-name rollback | Migration files in ZIP | Today: table exists in translated rehearsal DB (154 tables) | PASS |
| CR-12 | Version single source `config/app.php` (0.2.1→0.3.0) | `config/app.php` | Today: 0.3.0 in v0.3.0 ZIP; **0.3.1 in v0.3.1 ZIP** | PASS |
| CR-13 | Complete removal of «به‌زودی» placeholders | Removed routes/views/menu | Historical static L4 = 0 | PASS (historical) |
| CR-14 | Root `.htaccess`: no `ea-php83` pin (host-portable) | Root `.htaccess` | ZIP inspection today | PASS |
| CR-15 | Auto-map: short header «نام» must not stick to long synonym | Auto-map logic | Today: suite “نگاشت خودکار ستون‌ها” PASS | PASS |
| CR-16 | Persian-digit mobile normalization before cleanup | `Format::mobile` order | Today: rehearsal import `۰۹۱۲…` → `0912…`; suite PASS | PASS |
| CR-17 | Column index 0 must not count as unmapped | Confirm-mapping fix | Historical E2E + R8 | PASS (historical) |
| CR-18 | «آنلاین/پرداخت اینترنتی» → `GATEWAY` method | Payment-method map | Today: suites PASS | PASS |

## 3. Compliance registry (S3): 87 requirements re-verified

Prior cycle Appendix A re-verified all 87 against the running system: **86 PASS, 1 NOT APPLICABLE**
(L-07 native mobile app — PWA instead, by decision). Document-claimed partials/conflicts that
remain *product-scope* items, not defects:

| ID | Requirement | Doc status | Disposition |
|---|---|---|---|
| H-27 | Cloud telephony / call log | ◐ Partial (`TelephonyService`) | Accepted scope; no live telephony test possible here |
| H-28 | Call transcription & analysis | ◐ Partial (`analyse()` + fallback) | Accepted scope |
| M-18 | Realtime | ◐ Partial (polling, not WebSocket) | Accepted scope (shared-hosting constraint) |
| M-19 | Digital form signature | ◐ Partial (signature field, no certificate) | Accepted scope |
| L-07 | Native mobile app | ◐ (PWA possible, native no) → QA: NOT APPLICABLE | Decided: PWA |
| L-08 | WhatsApp/Instagram integration | ⚡ Conflicting | Open product decision; not implemented as native integration |
| L-09 | Online payment gateway | ⚡ Conflicting | Gateway *method* exists (CR-18); live gateway = BLK-003-class external |

## 4. BLK-001 owner decisions recovered (S7, 2026-12-25)

- Real customer CSV: 8,979 source rows → **8,653 imported, 326 quarantined, 0 failed**
  (reasons: SINGLE_NAME 231, NO_NAME 88, BAD_MOBILE 6, DUP_MOBILE 2). Verified in DB both
  over HTTP and via CLI with identical results.
- 16-digit card column, credit balances, RFM scores: **excluded from import by design**
  (no app columns; wallets start at 0.00; loyalty recomputed from appointments).
- Services: 85 distinct services / 8 categories imported; only 6 carry prices — **owner must
  price the remaining 79 before selling** (operations task, not a code defect).
- **BUG-IMP-001** (HIGH UX): CSV import required English headers while UI copy documented
  Persian titles → fixed in v0.3.1 (see `FINAL-DEFECT-REGISTER.md` DEF-01), verified today.

## 5. Gaps in recoverability (explicit)

1. Original Master Prompt text: **not in repo** — compliance report is the surviving proxy.
2. Rejected design alternatives: **no records found**.
3. Verbal/chat approvals beyond the documents above: **not recoverable**; statuses above rest
   only on written artifacts + executed evidence.
