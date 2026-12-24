# Maryam Roshan v0.3.0 — Module Test Matrix

**Artifact:** `MaryamRoshan-Full-Release-0.3.0.zip` · **SHA-256:** `3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99`
**Rule applied:** HTTP 200 alone is never PASS. Each module row names the *operational* evidence
(DB mutation, computed render, suite checks) behind its status.

## 1. Evidence layers

| Layer | What it proves | Result on this ZIP |
|---|---|---|
| L-Route smoke (`qa_module_smoke.sh`) | auth'd routing answers correctly, no 5xx, no error text | **123/123** |
| L-Depth (`qa_module_depth.sh`) | page executes its queries and renders real Persian content (title + label + ≥2 KB body), plus write cycles | **32/32** (30 pages + attendance save + waitlist save) |
| L-Suites (`tests/run.php`) | DB-level functional checks | **425/425** (51 suites) |
| L-E2E (install/import/upgrade/UAT) | full business flows across modules | **14/14 + 26/26 + 20/20 + 19/19** |

## 2. Module matrix

| Module (route file) | Representative pages exercised | Operational evidence | Status |
|---|---|---|---|
| **accounting** | `/admin/accounting` (20 KB render), entries routes in smoke | suites: accounting 4 suites / 20 checks (ledger balance, P&L math, account nature, artifact cleanup) + UAT invoice postings | **PASS** |
| **ai** | `/admin/ai` (71 KB render) | suites: AI 8 suites / 47 checks (offers, caps, thresholds, offline client, anomaly, campaign) | **PASS** |
| **crm** | `/admin/tickets` (55 KB), `/admin/waitlist` + **write: waitlist entry persisted (DB rows=2)**, `/admin/reputation`, `/admin/surveys`, `/admin/churn` (93 KB) | depth renders + UAT customer cycle + CRM mobile-normalization suite (11 checks) | **PASS** |
| **dedicated (platform)** | health/ledger pages via suites | suites: «ماژول‌های اختصاصی — سلامت دفتر ثبت», «نام جدول و گروه‌بندی», rankings 6 suites / 55 checks incl. termination-right (ماده ۳۹) | **PASS** |
| **documents** | `/admin/documents` (53 KB) | depth render + smoke (incl. print route) | **PASS** |
| **enterprise** | `/admin/suppliers` (57 KB), branch-scoped routes in smoke | suites: enterprise/loyalty 6 suites / 55 checks + multi-branch scoping (`scopedBranchId`) | **PASS** |
| **finance** | `/admin/payments` (61 KB), `/admin/invoices` (56 KB) | **UAT steps 9/10/13**: invoice created, payment row in DB, loyalty +10 persisted; invoice detail shows payment | **PASS** |
| **forms** | `/admin/forms` (77 KB) | suites: forms 7 suites / 60 checks (schema, validation, engine, computed, weighted scoring, live DB cycle, access boundaries) | **PASS** |
| **integrations** | `/admin/integrations` (title «یکپارچه‌سازی‌ها…») | regression R6a–c: `integrations.code` + unique `uq_integration_code` + `retireLegacyIntegrations()` verified in DB/code | **PASS** |
| **operations** | `/admin/live` (55 KB), `/admin/resources`, `/admin/attendance` + **write: attendance save accepted (302)**, `/admin/booking-rules` (60 KB), `/admin/waitlist` | depth renders + booking-rules suite + UAT appointments flow | **PASS** |
| **system** | `/admin/system/upgrade` (64 KB), `/admin/import/legacy`, `/admin/settings` | **upgrade 20/20**, **import 26/26**, settings write persisted (UAT 12) | **PASS** |
| **core:web — dashboard** | `/admin` | UAT step 2 (KPI/chart markup) + performance T2/T6 | **PASS** |
| **core:web — customers** | `/admin/customers` (80 KB) | UAT 3/4 create+search DB-verified; import 26 scenarios write customers; dedup/quarantine proven | **PASS** |
| **core:web — appointments** | `/admin/appointments` (55 KB) | UAT 6–8 + F1: book → CHECKED_IN → COMPLETED, invalid booking 422 with data untouched; DOUBLE_BOOKING 409 proven | **PASS** |
| **core:web — services / staff** | `/admin/services` (68 KB), `/admin/staff` (53 KB) | catalog read (11 services), staff↔service assignment exercised in UAT setup, staff edit endpoint called | **PASS** |
| **core:web — reports** | `/admin/reports` (56 KB) | UAT 11 appointments report 200 with computed data; suites (Persian/Jalali formatting) | **PASS** |
| **core:web — inventory** | `/admin/inventory`, `/admin/inventory/transactions` | UAT 10c (200) + depth render + platform-ledger suites | **PASS** |
| **core:web — marketing** | `/admin/marketing/campaigns` (55 KB) | depth render + SMS suite (no service key → safe failure) | **PASS** |
| **core:web — cost / profitability / commission** | `/admin/cost` (73 KB), `/admin/profitability` (62 KB), `/admin/commission` (58 KB) | depth renders + accounting/math suites (cost basis, P&L) | **PASS** |
| **core:web — public/portal** | login, install, booking/contact rate-limited routes | install E2E + security S1–S4 + suites (router/API coverage) | **PASS** |
| **api** | API response-shape suite («پوشش پاسخ API») | suites + route inventory (21 declarations) | **PASS** |

**Totals on this artifact:** smoke 123/123 · depth 32/32 · suites 425/425 · no module row FAIL.

## 3. Notes (honest limits)

- **sms sending** remains PARTIAL by design in this environment (no provider credentials): the
  *safe-failure* path is suite-verified; live carrier delivery is NOT APPLICABLE/BLOCKED here.
- `tests/` is excluded from the ZIP **by release spec** (dev harness); suites were run from the
  byte-identical source copy against the extracted release tree (337 PHP files linted:
  323 release + 14 harness).
- Write-cycles proven end-to-end this cycle: customers, appointments, invoices, payments,
  loyalty points, settings, staff-service link, attendance, waitlist, legacy import batches,
  upgrade state machine (14 stages).
