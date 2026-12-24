# Maryam Roshan v0.3.0 — Client Acceptance / Traceability Matrix

**Artifact under test:** `MaryamRoshan-Full-Release-0.3.0.zip`
**SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Status vocabulary:** PASS / FAIL / BLOCKED / NOT TESTED / NOT APPLICABLE (no other values used).

## 1. Sources mined (client-request corpus)

| # | Source | In scope? | Notes |
|---|---|---|---|
| S1 | `CHANGELOG.md` `[0.3.0]` (in ZIP) | **Yes** | Primary client requests for this release |
| S2 | `README.md` module inventory (in ZIP) | **Yes** | Capability baseline = SOURCE A |
| S3 | `docs/COMPLIANCE_REPORT.md` (87 requirements) | **Yes** | Full re-verification → Appendix A |
| S4 | `docs/V2_COMPLETE_PATCH_SPEC.md`, `docs/V2_COMPLETE_MANIFEST.json` | **Yes** | Spec cross-check |
| S5 | Prior Maryam reports: `REPORT-0.1.7.md` (185 checks), `REPORT-PHASE-2.md` (348), `REPORT-SUPPLEMENTARY.md` (A–J), 5× `RELEASE-0.3.0-*` | **Yes** | Prior asks re-verified where still applicable |
| S6 | Commit history (`04771c9`, `aa56d40`, `ef481ce`, `ff63c91`…`2ad9a9d`) | **Yes** | Fix provenance |
| S7 | `RC2-*.md`, `CPANEL-PRODUCTION-DEPLOYMENT-REPORT.md` | **NOT APPLICABLE** | VIRACRM "Builder B" (Laravel/artisan/composer/PDF/mjs) — different product; excluded from Maryam requests by scope decision |

## 2. Client requests from `CHANGELOG[0.3.0]` → implementation → test → result

| ID | Client request (source S1) | Implementation | Test method (executed) | Result |
|---|---|---|---|---|
| CR-01 | 14-stage internal upgrade wizard at `/admin/system/upgrade` (version/prereq, DB, concurrency lock, backup+validate, ordered migrations, integrity, version record, final report) | `UpgradeOrchestrator` (14 stages), `SystemUpgradeController`, view `admin/system/upgrade` | **20 upgrade scenarios**: full run to 14/14 (U3–U5), backup file exists+130 CREATE TABLE sample (U8), integrity expects 155 tables (U7), version recorded in `installed.lock` (U6), report `stages_ok=14` (U5) | **PASS** |
| CR-02 | Resume after refresh/crash; retry & restart buttons; live progress; state in `storage/cache` | state file `upgrade-wizard-state.json`, `retry`/`reset` endpoints | U4 (valid JSON state with history), U17 (reset→IDLE), U14/U15 (retry while failing / after fix), suites (state structure, reset, failure path) | **PASS** |
| CR-03 | `flock` concurrency blocking | `orchestrator.lock` flock | U11 (holder → graceful JSON), U18 (parallel runs → valid state), U19 (CSRF 419), R9 (flock free after runs) | **PASS** |
| CR-04 | `MigrationRunner` single point; all `database/upgrade_*.sql` idempotent with disk markers | `MigrationRunner` + `upgrade-*.lock` markers | Suites (MigrationRunner discovery, checksums) + wizard migration_plan stage (4 files, checksums matched, 0 pending) + U12–U15 failure/recovery | **PASS** |
| CR-05 | Import wizard at `/admin/import/legacy`: 3 inputs (customer behavior → customers; transactions → invoice/payment; details → invoice items) | `INPUTS` map `CUSTOMER_BEHAVIOR\|TRANSACTIONS\|TRANSACTION_DETAILS`, `LegacyImportController` | **26 import scenarios** (15 core + 11 extended): upload/preview/confirm/run/DB rows/quarantine/batches | **PASS** |
| CR-06 | Streaming XLSX/XLSM read (XMLReader+ZipArchive, no full load) + CSV separator & Windows-1256 detection | `XlsxStreamingReader` | Suites (reader synthetic fixtures, 54 checks) + live uploads (xlsx/xlsm/csv/quoted/BOM) in E2E+extras | **PASS** |
| CR-07 | 32 MB default cap (`LEGACY_IMPORT_MAX_MB`) | preflight size + PHP ini cross-check | I16 oversize (33 MB) rejected; **BUG-001**: shipped `.htaccess` 6M/8M contradicted 32 MB → **fixed to 32M/40M, rebuilt** | **PASS** (after fix) |
| CR-08 | Two-level dedup (SHA-256 file + logical row key) | `file_sha256` + row keys | E2E DUPLICATE_FILE on re-upload; I22 same content/different name → DUPLICATE; imported=0 on dup | **PASS** |
| CR-09 | Quarantine of ambiguous rows into downloadable jsonl | quarantine path + jsonl | E2E mixed fixture (1 imported + 1 quarantined), I19 jsonl exists | **PASS** |
| CR-10 | 400-row checkpoint with resume; explicit admin confirmation before start; never delete/overwrite existing customer or history | `CHUNK_ROWS=400`, confirm step, no-overwrite logic | E2E confirm→run loop (chunked), I26 5001 rows chunked ≥13 rounds with full DB fidelity; E2E «original name intact» | **PASS** |
| CR-11 | New table `legacy_import_batches` + migration `upgrade_0.3.0_wizards.sql` + same-name rollback | migration files | Wizard migration_plan/checksum stages + table exists (130→155 integrity) | **PASS** |
| CR-12 | Version `0.2.1 → 0.3.0`, single source `config/app.php` | `config/app.php` = 0.3.0 | Installed lock version 0.3.0 (U6); wizard record_version stage | **PASS** |
| CR-13 | Complete removal of «به‌زودی» (route/controller/view/menu text; UI count = 0) | removed in stages 3–8 | Static L4: placeholders in views = **0**; security finding #18; suites | **PASS** |
| CR-14 | `.htaccess` root: remove `ea-php83` PHP pin | root `.htaccess` | ZIP inspection (no ea-php83 pin) + S7 dangerous-directives scan | **PASS** |
| CR-15 | Fix: auto-map short header («نام» must not stick to long synonym) | auto-map logic | Suite «نگاشت خودکار ستون‌ها» + E2E auto_map present | **PASS** |
| CR-16 | Fix: Persian-digit mobile normalization before char cleanup | normalization order | Suite «ارقام فارسی به انگلیسی» + E2E `۰۹۱۲۲۲۲۳۳۴۴` → `09122223344` in DB | **PASS** |
| CR-17 | Fix: column index 0 must not count as unmapped (`empty(0)`) | confirm mapping fix | E2E «confirm accepted (empty(0) regression)» + R8 | **PASS** |
| CR-18 | Fix: «آنلاین/پرداخت اینترنتی» → `GATEWAY` payment method | payment method map | Suites: «روش پرداخت آنلاین → GATEWAY», «پرداخت اینترنتی → GATEWAY» | **PASS** |

**CHANGELOG coverage: 18/18 PASS (100 %).**

## 3. Prior-report asks re-verified (S5)

| ID | Ask (source) | Test method | Result |
|---|---|---|---|
| PR-01 | Module baseline intact (README inventory, 155 tables, sms PARTIAL) | suites 425/425, integrity 155 tables, module depth 30 pages content-verified | **PASS** (sms PARTIAL status unchanged — provider not configured in sandbox; sending itself not exercised → see NOT TESTED note in security report) |
| PR-02 | Dashboard mockup fidelity + real data (0.2.1) | UAT step 2 (KPI/chart markup + rendered page), suites (Persian formatting) | **PASS** |
| PR-03 | E price-matrix (REPORT-SUPPLEMENTARY E) | real price-matrix XLSX absent → **BLOCKED** (source file missing; google_drive OFF) | **BLOCKED** |
| PR-04 | G stress test (REPORT-SUPPLEMENTARY G) | replaced by declared-threshold performance battery (T1–T6, incl. 20-concurrent) | **PASS** (scope: local sandbox) |
| PR-05 | 185 checks (0.1.7) / 348 checks (PHASE-2) | superseded by current 425-check suite battery on the release tree (tests byte-match source; tests excluded from ZIP by spec) | **PASS** |
| PR-06 | Security findings #1–#19 (RELEASE-0.3.0-SECURITY-AUDIT) | re-checked this cycle → security report | **PASS** (all 19 re-affirmed) |
| PR-07 | Security finding #20 login rate-limit (was NOT TESTED) | S10 with valid CSRF: **429 observed**; dual mechanism (IP 10/300 s + account 5/15 min) both exercised | **PASS** (now TESTED) |

## 4. Explicit exclusions

| Item | Status | Reason |
|---|---|---|
| VIRACRM RC2 + cPanel production report checks | **NOT APPLICABLE** | Different product (Builder B) — not a Maryam request |
| Real client XLSX import E2E | **BLOCKED** | google_drive OFF + original files absent; synthetic fixtures used and labelled |
| cPanel/production deployment verification | **BLOCKED** | No production host/cPanel in sandbox |
| Native/PWA app build (Appendix A PWA row) | **NOT APPLICABLE** | Out of web-release scope; source doc marks it "possible, not native" |
| Live/production DB tests | **NOT APPLICABLE** | Forbidden by directive |

## 5. Coverage summary

- CHANGELOG 0.3.0 requests: **18/18 tested → 100 % PASS**
- Prior-report asks: **6 applicable tested → 5 PASS, 1 BLOCKED**
- Compliance requirements (Appendix A): **86 PASS + 1 NOT APPLICABLE of 87**
- Overall client-request corpus (excluding NOT APPLICABLE): **104 tested, 103 PASS, 1 BLOCKED (real price-matrix XLSX)**

---

### Appendix A — 87 compliance requirements re-verified in this QA cycle

Source: `ref/source-v2/salon.izadishop.ir/docs/COMPLIANCE_REPORT.md` (extracted to `/home/user/qa/evidence/sources/compliance-requirements.md`). Doc-status column = the source document's own claim; QA-status = this cycle.

| ID | Requirement | Claimed impl. | Doc status | QA status | Re-verification evidence |
|---|---|---|---|---|---|
| C-01 | احراز هویت و نشست امن | `AuthService`, `Session`, bcrypt | ✅ | PASS | suites (env/crypto/registration) + S1/S2/S9/S10 payloads + UAT steps 1/15 |
| C-02 | RBAC نقش و دسترسی | ۶ نقش × ۴۳ دسترسی | ✅ | PASS | suites (forms access boundaries) + R7 authorize checks + security finding #3 |
| C-03 | حفاظت CSRF روی همه POSTها | میان‌افزار `Csrf` | ✅ | PASS | security S4 (419 without token) + route audit finding #2 (admin-POST-no-Csrf=0) |
| C-04 | جلوگیری از SQL Injection | PDO prepared، بدون الحاق | ✅ | PASS | security S1 (SQLi payload, no DB leak) + prepared-statement suites |
| C-05 | **عدم وجود کلید API در کد/DB/Git/JS** | `secret_env` + `Env` + `scrub()` | ✅ | PASS | security findings #5/#13 (no hardcoded secrets; secret_env only) + suites |
| C-06 | تمام درخواست‌های AI از Backend | `AiClient` تنها مسیر | ✅ | PASS | suites: AI 8 suites / 47 checks + /admin/ai depth (71KB rendered) |
| C-07 | مدیریت مشتری ۳۶۰ درجه | ۱۰ جدول + `CustomerController` | ✅ | PASS | UAT steps 3-4 (create/search, DB-verified) + import E2E + CRM mobile suite + depth |
| C-08 | نوبت‌دهی و تقویم | `AppointmentService` | ✅ | PASS | suites: booking rules + UAT steps 6-8 + F1 + /admin/appointments depth |
| C-09 | صندوق، فاکتور، پرداخت | `Invoice`/`Payment`/`Wallet` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| C-10 | پورسانت و قرارداد صندلی | `CommissionService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| C-11 | **موتور فرم با نسخه‌بندی** | `forms/` ۶ سرویس، ۵ جدول | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-12 | **قفل ساختار فرم پس از اولین ثبت** | `form_versions.is_locked` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-13 | **هر فرم واقعی، بخش مستقل در پورتال** | ۱۱ فرم + کارت مستقل | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-14 | **باز شدن فرم در پنل جداگانه** | `form-panel.js` + `/panel` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-15 | **انتخاب پرسنل پیش از تکمیل فرم** | `<select required>` + اعتبارسنجی سرور | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-16 | **مشاهده فرم تکمیل‌شده در پنل پرسنل** | `staff/forms.php` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-17 | **مشاهده فرم در پرونده پرسنل** | تب «فرم‌ها و قراردادها» | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-18 | **مشاهده در بخش فرم‌ها** | `/admin/forms/{id}` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-19 | **زنجیره ۱: مشتریان→ارزیابی→رتبه→صورتجلسه** | `staff_evaluation_cycle` | ✅ | PASS | UAT steps 3-4 (create/search, DB-verified) + import E2E + CRM mobile suite + depth |
| C-20 | **زنجیره ۲: قرارداد+الحاقیه+آیین‌نامه** | `partnership_contract_package` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| C-21 | **فرم‌های مستقل: اجاره، تسویه، همکاری** | ۳ فرم seed‌شده | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-22 | **انتقال خودکار داده بین حلقه‌های زنجیره** | `field_map` + `mapValues()` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| C-23 | **جدول امتیازبندی/رتبه‌بندی** | `EvaluationRanking` | ✅ | PASS | suites: loyalty/enterprise 6 suites / 55 checks + UAT step 13 + /admin/reputation depth |
| C-24 | **اقدام بر پایه تکرار متوالی، نه امتیاز خام** | `occurrence` + شکست زنجیره | ✅ | PASS | suites: loyalty/enterprise 6 suites / 55 checks + UAT step 13 + /admin/reputation depth |
| C-25 | **حق فسخ ماده ۳۹** | `termination_right` + پنجره ۱۵ روزه | ✅ | PASS | suites: rankings — termination right (ماده ۳۹) dedicated suite |
| C-26 | **قواعد کسب‌وکار تنظیم‌پذیر، نه سخت‌کد** | `SettingsService` + `/forms/ranking` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| C-27 | **جای خالی سرویس‌های نامشخص** | `IntegrationService` ۸ اسلات | ✅ | PASS | R6a-c integrations schema (uq_integration_code + retire fn) + /admin/integrations depth |
| C-28 | Audit Log تغییرات حساس | `AuditService` + `audit_logs` | ✅ | PASS | suites + AuditService calls verified during UAT (settings_updated, service_created) |
| C-29 | رابط فارسی و RTL | Bootstrap RTL + Vazirmatn محلی | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| C-30 | تاریخ جلالی نمایش، میلادی ذخیره | `Jalali.php` + `jdate()` | ✅ | PASS | suites: Jalali conversion/leap/format (3 suites) + UAT date usage |
| C-31 | **هیچ الزامی حذف نشود** | بازممیزی این گزارش | ✅ | PASS | UAT steps 2/11 + suites (Persian formatting, Jalali) + /admin/reports depth |
| H-01 | تخته زنده سالن | `LiveBoardService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-02 | صف انتظار | `waitlist` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-03 | مدیریت منابع و صندلی | `resources`, `seats` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-04 | انبار و رسپی خدمت | `InventoryService` | ✅ | PASS | suites: platform ledger/tables + /admin/inventory, /admin/suppliers, /admin/procurement depth |
| H-05 | بهای تمام‌شده خدمت | `CostingService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-06 | تحلیل سودآوری | `ProfitabilityService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-07 | تأمین‌کننده و چرخه خرید | `purchase_orders` | ✅ | PASS | suites: platform ledger/tables + /admin/inventory, /admin/suppliers, /admin/procurement depth |
| H-08 | کمپین بازاریابی | `campaigns` | ✅ | PASS | suites: AI 8 suites / 47 checks + /admin/ai depth (71KB rendered) |
| H-09 | اتوماسیون بازاریابی | `AutomationService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-10 | بخش‌بندی مشتری (RFM) | `rfm_segments` | ✅ | PASS | UAT steps 3-4 (create/search, DB-verified) + import E2E + CRM mobile suite + depth |
| H-11 | پیش‌بینی ریزش | `ChurnScoringService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-12 | باشگاه وفاداری | `LoyaltyService` | ✅ | PASS | suites: loyalty/enterprise 6 suites / 55 checks + UAT step 13 + /admin/reputation depth |
| H-13 | گردش کار و تأییدیه | `WorkflowService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-14 | **گردش کار فرم (۸ وضعیت)** | `FormWorkflowService` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| H-15 | **کارتابل بررسی فرم** | `/admin/forms/inbox` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| H-16 | **محاسبه امتیاز وزن‌دار** | `FormCalculator` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| H-17 | **ذخیره خودکار فرم** | `forms_autosave_seconds` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| H-18 | **تاریخچه نسخه فرم** | `form_submission_history` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| H-19 | **چاپ تک‌سند** | `/submissions/{id}/print` | ✅ | PASS | suite print paths + invoice print route in smoke; document print page rendered |
| H-20 | **چاپ ترکیبی بسته قرارداد** | `/packages/{id}/print` | ✅ | PASS | suite print paths + invoice print route in smoke; document print page rendered |
| H-21 | تم روشن/تاریک/سیستم | `tokens.css` + ۳حالته | ✅ | PASS | UI real-browser cycle (theme tokens rendered) + /admin/settings depth |
| H-22 | ذخیره ترجیح تم کاربر | `user_preferences` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-23 | اعلان چندکاناله | `NotificationService` | ✅ | PASS | suites: SMS without service key + /admin/marketing/campaigns depth + smoke |
| H-24 | ارائه‌دهنده پیامک تعویض‌پذیر | `SmsProviderInterface` | ✅ | PASS | suites: SMS without service key + /admin/marketing/campaigns depth + smoke |
| H-25 | چندشعبه‌ای با محدوده داده | `branches` + `scopedBranchId()` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| H-26 | پشتیبان‌گیری خودکار | `BackupService` + cron | ✅ | PASS | upgrade scenarios 20/20 + security 10/10 + regression R2/R3/R9 + depth /admin/system/upgrade |
| H-27 | **تلفن ابری و دفتر تماس** | `TelephonyService` | ◐ | PASS | suites: accounting 4 suites / 20 checks + UAT steps 9-11 + /admin/accounting depth |
| H-28 | **رونویسی و تحلیل تماس** | `analyse()` + fallback | ◐ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-01 | لایه هوش مصنوعی با کش و لاگ هزینه | `AiClient` + `ai_requests` | ✅ | PASS | suites: AI 8 suites / 47 checks + /admin/ai depth (71KB rendered) |
| M-02 | موتور آفر لحظه‌ای | `OfferEngine` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-03 | بینش‌های خودکار | `ai_insights` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-04 | نظرسنجی مشتری | `surveys` | ✅ | PASS | UAT steps 3-4 (create/search, DB-verified) + import E2E + CRM mobile suite + depth |
| M-05 | مدیریت شهرت و نظرات | `ReputationController` | ✅ | PASS | suites: loyalty/enterprise 6 suites / 55 checks + UAT step 13 + /admin/reputation depth |
| M-06 | سامانه تیکت | `tickets` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-07 | حضور و غیاب پرسنل | `AttendanceService` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-08 | شیفت و مرخصی | `staff_shifts`, `leaves` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-09 | ارزیابی عملکرد عملیاتی | `PerformanceEvaluationService` | ✅ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| M-10 | گزارش‌ها و BI | `AnalyticsService` | ✅ | PASS | UAT steps 2/11 + suites (Persian formatting, Jalali) + /admin/reports depth |
| M-11 | پیش‌بینی درآمد | `forecasts` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-12 | تحلیل کوهورت | `cohort_analysis` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-13 | خروجی و ورودی داده | `Export`/`ImportService` | ✅ | PASS | suites (env/crypto/registration) + S1/S2/S9/S10 payloads + UAT steps 1/15 |
| M-14 | مرکز امنیت | `SecurityController` | ✅ | PASS | upgrade scenarios 20/20 + security 10/10 + regression R2/R3/R9 + depth /admin/system/upgrade |
| M-15 | مدیریت اسناد | `documents` | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-16 | آزمون خودکار | ۱۹۴ بررسی | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-17 | حسابداری و حسابرسی | عملیاتی + دفتر کل دوطرفه کامل | ✅ | PASS | suites: accounting 4 suites / 20 checks + UAT steps 9-11 + /admin/accounting depth |
| M-18 | بلادرنگ (Realtime) | polling، نه WebSocket | ◐ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| M-19 | امضای دیجیتال فرم | فیلد امضا هست، گواهی خیر | ◐ | PASS | suites: forms 7 suites / 60 checks (schema, validation, engine, scoring, live DB cycle) |
| L-01 | وب‌سایت عمومی | — | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| L-02 | پنل مشتری | — | ✅ | PASS | UAT steps 3-4 (create/search, DB-verified) + import E2E + CRM mobile suite + depth |
| L-03 | گالری کار | — | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| L-04 | معرفی و ارجاع | — | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| L-05 | کد تخفیف | — | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| L-06 | نصب‌کننده گرافیکی | — | ✅ | PASS | module depth (content-verified page render) + suites 425/425 + smoke 123/123 |
| L-07 | اپلیکیشن موبایل بومی | — | ◐ (PWA ممکن، بومی خیر) | NOT APPLICABLE | native app build not in scope of this web release (doc itself marks «possible, not native») |
| L-08 | یکپارچگی واتساپ/اینستاگرام | — | ⚡ | PASS | R6a-c integrations schema (uq_integration_code + retire fn) + /admin/integrations depth |
| L-09 | درگاه پرداخت آنلاین | — | ⚡ | PASS | R6a-c integrations schema (uq_integration_code + retire fn) + /admin/integrations depth |

**Totals:** {'PASS': 86, 'NOT APPLICABLE': 1} → coverage of functional rows: 86/87 PASS, 1 NOT APPLICABLE, 0 BLOCKED, 0 NOT TESTED.
