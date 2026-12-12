# RC2 — FULL SYSTEM HEALTH & REGRESSION AUDIT
**Vira CRM (Builder B RC2) · 2026-12-12 · Session arena/0bb4a5cc-maryam-roshan**
**Mode:** audit only — no feature implemented, no source edited, no dependency installed, no migration added, no production contact.

**Artifact integrity (rule 7):** RC2 zip hash **at start** = `910f9ac4186a0bd0058f5d110c27132a8ea0277963c0232f1a5b22925b0cde0a` (`vira/dist/viracrm-1.0.0-99e3939bfdd6.zip`); **at end** = identical → **unchanged**. The documented *official* RC2 hash (`4d191cf17ba00d256ea06e915cbf3e4c6b6f7250f784a8b9940b6caf527a3611`, `docs/ACCEPTANCE_REPORT_RC2_BUILDER_B.md`) — **the official file's bytes are no longer present in this workspace**; only a source-ref-identical rebuild exists (same git ref `99e3939bfdd6`, different build environment). Recorded as a release-discipline finding (P-6).

---

## 1. Architecture reviewed

| Area | What was inspected | Result |
|---|---|---|
| Routes | 183 routes (`routes/web.php` + conditional `routes/review.php`; no `api.php`) | Inventory complete — no REST API by design |
| Controllers | 35 controllers in 17 namespaces (Accounting, Audit, Auth, Contracts, Credentials, Customers, Documents, Files, Hr, Install, Invoices, Notes, Organization, Projects, Reports, Review, Settings, WorkItems) | Read for inventory + exercised by suites |
| Services | 46 services: Accounting (ledger/invoice/payroll/financial-report), Backup (+snapshot sources), Contracts, Export (XlsxWriter), Files (7 services), I18n, Install, Payroll, Pdf (engine/password/4 document types), Projects, Reminders, Security (audit/vault/envelope/permission-catalog) | Exercised by suites (§4) |
| Models | 55 models incl. full accounting (JournalEntry/JournalLine/LedgerAccount/CostCenter/FiscalPeriod), payroll (Payslip/PayslipVersion…), file workspace, credentials | Schema covered by 22 migrations + suites |
| Middleware / auth | Laravel middleware via `bootstrap/app.php` (TrustPreviewProxy → SecurityHeaders chain), `permission:` route middleware, guest/auth groups, per-route `throttle:` | Exercised: authz-flow 11/11, route-permissions ✓, policies ✓ |
| Frontend | 133 Blade views, `lang="fa" dir="rtl"` layouts, token CSS, built assets CSS 200 KB / JS 48 KB / fonts 164 KB | Static UI suites ✓ (§6) |
| Background/cron | **0 queue jobs (deliberate `sync` — documented in `.env.example`)**; scheduler: `vira:generate-work-items`, `vira:sync-reminders` + 3 `$schedule->call` closures; cron needs hosting (BLOCKED) | scheduler-flow 6/6 ✓ |
| Notifications | No Laravel notification classes; custom in-app reminder inbox (`ReminderService` + `WorkItemReminder`) | reminder-e2e 13/13 ✓ |
| PDF | `PdfEngine` + `PdfPassword` (HMAC domain `pdf:v1:`), contract/payslip/credential/project renderers | pdf-flow 44/44, acceptance 16/16, vectors 14/14 ✓ |
| Backup/restore | `vira:backup`/`vira:restore`, AES-256-GCM `.vbk1`, retention, snapshot sources | backup-hardening 16/16 ✓; MySQL-8 leg blocked (G-2) |
| Logging/audit | `AuditRecorder` (created/updated/deleted/revealed/exported/login events, redaction) + audit log page | audit-log-page ✓, decision-audit 19/19 ✓ |
| Tests | 108-suite runner (`run-all.mjs`) + 59-test PHP suite + standalone flows | §4 |

---

## 2. Feature inventory (name · UI path · files · implementation · real behaviour · tests · issues)

### Dashboard
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Dashboard counters (customers, live/expiring contracts, active projects, overdue tasks) | `/` | `DashboardController`, `views/dashboard` | Done | Permission-gated counts, eager-loaded | owner-acceptance ✓, e2e W-01 ✓ | Counts-only — no trends (gap G4) |
| Work inbox (4 due-buckets over work items, reminder financial notes) | `/` inbox section | `DashboardController` L60–127 | Done | Buckets computed from rows, not typed | work-item-report 13/13 ✓ | No cross-module queue (gap G2) |

### Authentication & User Management
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Login (+ throttle, audit of failures) | `/login` | `LoginController` | Done | 419 CSRF enforced; `throttle:10,1` + per-username 5/300 s | login-flow ✓, security-headers 16/16 ✓, unit C4 (env note P-8) | Throttle isolation in shared file cache breaks full runs (I-7) |
| Password change / lock screen / logout | `/password`, `/lock` | `PasswordController`, views/auth | Done | Session rotation on login | flow-authed ✓ | — |
| Admin password reset (CLI) | `php artisan vira:reset-admin-password` | `ResetAdminPassword.php` | Done | — | (command exercised via install flows) | — |
| Install wizard | `/install/*` | `InstallController`, `Installer` | Done | Env/DB/keys checks, refuses unsafe state | install-check 25/0/7 ✓ (extract boot) | — |

### CRM & Customers
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Customer CRUD + dossier | `/customers` | `CustomerController`, `views/customers` | Done | Create/read/update/delete, dossier stats | customer-create ✓, customer-dossier 16/16 ✓, crud-flow ✓ | — |
| Duplicate prevention | on create | `customer-dedup` service/probe | Done | Search+refusal logic | customer-dedup ✓ | Inline *hint* opportunity (idea Q/H — innovation report) |
| Status lifecycle incl. **lead (سرنخ)** | customer form | `CustomerStatus` enum | Done | 5 states, neutral colour for lead | covered by customer suites | No pipeline stages (by design) |
| Global search | sidebar/search | `global-search` route+ctrl | Done | Domain/name search | global-search 9/9 ✓ | — |

### Contacts & Customer Profiles
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Contacts / phones / websites | dossier tabs | `CustomerContact/Phone/Website` models + views | Done | Relational CRUD | customer-dossier ✓ (stats), suite covers phones (C-4 migration skip noted) | `customer_phones` migration skipped by owner decision C-4 — documented |

### Leads & Sales Pipeline
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Lead = customer status only | customer form filter | `CustomerStatus::Lead` | Partial (as designed) | Filter by status | customer suites ✓ | **No stage pipeline/kanban — module does not exist** (not assumed either way) |

### Tasks & Activities
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Work items CRUD + assign + status | `/work-items` | `WorkItemController` | Done | Report buckets due/done/overdue/unscheduled | work-item-flow 16/16 ✓, work-item-report ✓ | — |
| Auto-generation from schedules | CLI/cron | `GenerateWorkItems` (lock, `--backfill`) | Done | Idempotent | scheduler-flow 6/6 ✓ | Cron infra BLOCKED on hosting |
| Reminders + reschedule | inbox | `ReminderService`, `reschedule` | Done | Transactional, supersede, window | reminder-window 13/13, reminder-e2e 13/13, reschedule 10/10 ✓ | Only work items get reminders (gap G10) |
| Notes | `/notes`, dossier | `NoteController`, `Note` | Done | CRUD | phase4 ✓ | — |

### Products / Services
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| SEO packages | settings | `SeoPackageController` | Done | Admin + keyword-ceiling effect | seo-packages ✓ | Stands in for a product catalogue |
| Contract types / project types / keywords | settings + project | ContractType/ProjectType/Keyword ctrls | Done | — | seo-website ✓, project-keyword ✓, admin-config 24/24 ✓ | — |

### Invoices & Payments
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Invoice create (line items, tax, transaction) | `/invoices/create` | `InvoiceController::store` L142 | Done | DB transaction, item parsing, validation | accounting-flow 19/19, phase4 ✓ | No draft-autosave/guard (gap G7) |
| Issue / record payment / void | invoice page | `issue`, `recordPayment`, `void` routes | Done | Ledger posting via `InvoiceAccountingService` | accounting-flow ✓ (balanced journal asserted) | **No aging report** (gap G1) |
| Payments list | `/payments` | route+ctrl | Done | — | accounting-flow ✓ | — |

### Reports & Analytics
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Contract-expiry report | `/reports/contracts` | `ContractReportController` | Done | Derived state, reconciled buckets | contract-report ✓ | — |
| Expert workload | `/expert-workload` | `ExpertWorkloadController` | Done | Reconciled vs SQL | expert-workload ✓ | No ageing/WIP (gap G3) |
| Work-item report | `/work-items` report | `WorkItemReportController` | Done | Owner filter, buckets | work-item-report ✓ | — |
| XLSX exports (work-items/contracts/projects + reports) | export links | `ReportExportController`, `XlsxWriter` | Done | Same query as screen; permission gate | xlsx-flow 16/16, xlsx-format ✓ | — |
| Accounting statements (journal, trial balance, P&L, balance sheet, chart) | `/journal` etc. | `AccountingController`, `FinancialReportService` | Done | Double-entry reconciled | accounting-flow ✓ | No visual trends (gap G9) |

### Notifications
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| In-app reminder inbox | dashboard inbox | `WorkItemReminder` + views | Done | Schedule → generator → inbox | reminder-e2e 13/13 ✓ | No escalation ladder (idea S1) |
| Email/SMS/webhook | — | — | **Absent by policy** | Outbound suppressed | — | Requires management authorization (R5) |

### Settings
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Settings screens persist + drive behaviour | `/settings` | `SettingController` + history | Done | `contracts.expiry_warning_days` etc. | settings-page 24/24 ✓, admin-config ✓ | — |
| Contract template bank (+1 default invariant) | `/templates` | `ContractTemplateController` | Done | Enforced by migration | contracts-flow ✓, invariant test in suite ✓ | — |

### User Roles & Permissions
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Roles +91-permission catalog | `/roles` | `RoleController`, `PermissionCatalog` | Done | Route+record level | authz-flow 11/11, policies ✓, route-permissions ✓, non-superadmin 9/9 ✓ | — |
| Cross-record (IDOR) refusals | — | policies | Done | — | security-throttle-idor 9/12 (2 fails = login/auth issue, see P-11) | Needs re-verification |

### File Management
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| File workspace: folders, versions, trash/restore, locks, permissions, retention, rate limit | `/files` | 7 file services + workspace views | Done | Upload→version→restore full chain | file-retention 10/10, attachments-flow 14/14 ✓ | — |
| Attachments (contract/employee/invoice) | per-record | `AttachmentService` | Done | Signed/employee/invoice scans | attachments-flow ✓ | — |

### PDF Documents
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Contract/payslip/credential/project PDFs + per-doc passwords | record pages | `Pdf/*`, `ExportController` | Done | 409 without key; password routes; no leakage | pdf-flow 44/44, template-to-pdf 12/12, acceptance 16/16, vectors 14/14 ✓ | — |

### Backup & Restore
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| Encrypted backup/restore + retention | CLI (`vira:backup/restore`) | `Backup/*` | Done | Refuses without key/inside docroot; tamper audited | backup-hardening 16/16, pure-backup 26/26 ✓ | MySQL-8 leg untested (G-2); MariaDB banner = Finding 2 |

### Integrations
| Feature | UI path | Files | Impl. | Behaviour | Tests | Issues |
|---|---|---|---|---|---|---|
| External integrations | — | — | **Absent** (no api.php, no outbound) | By policy | — | R4/R5 roadmap only |

### Other modules present
| Module | Path | Tests | Notes |
|---|---|---|---|
| Payroll lifecycle (period → build → compute → publish → amend w/ snapshots, journal) | `/payroll/*` | payroll-flow 27/27 ✓ | Publish gated on computed; amend-reason enforced |
| HR/Organization (employees, contracts, departments) | `/employees`, `/departments` | org-flow 15/15 ✓ | — |
| Accounting ledger | `/journal` … | accounting-flow ✓ | Balanced-entry assertions |
| Audit log page | `/audit` | audit-log-page ✓ | Redaction verified |
| Credential vault (envelope encryption, reveal audit) | `/credentials` | credential-flow ✓, credential-export ✓, key-management 11/11 ✓ | — |
| Review surface (demo, disabled in prod) | `/review` (config-gated) | review-* suites ✓ | `VIRA_REVIEW_ENABLED=false` in `.env.example` |
| Calendar (Jalali) | view | calendar suite **NOT RUN (browser)** | Blocked |

---

## 3. Functional testing performed (isolated DB only, synthetic data)

- **PHP suite:** 59 tests / 2,511 assertions — **PASS** standalone (`APP_ENV=local`, real intl). Under the runner’s pinned `APP_ENV=testing`: C4WebSecurity fails (P-8).
- **Full project regression** (`run-all --fast`) run **twice** (§4) with the runner’s own isolation (private flow DBs from `/tmp/vira-regression.sqlite`, shared repository DB fingerprint-verified untouched: digest `c6f79f6dc4d056b3…`).
- **All33 failed suites re-run individually** with clean cache and the runner’s exact environment → **24 PASS / 9 FAIL** (`/tmp/isolated_results.log`).
- CRUD/search/filter/sort/pagination/validation/empty/duplicate/relation/financial/date/upload/error/permission scenarios are covered inside those suites (e.g., payroll formula through HTTP + balanced journal, invoice transaction, dedup refusal, Persian validation messages, IDOR refusals, upload rate limit).

## 4. Regression suite results (authoritative data)

| Run | Command | Result | Suites |
|---|---|---|---|
| RA-1 | `node tools/checks/run-all.mjs --fast` | **INCOMPLETE (exit 2)** | 108 total · 91 executed · 57 pass · 34 fail · 17 skip (stale `:8080` orphan present; killed after) |
| RA-2 | same, clean env | **INCOMPLETE (exit 2)** | 108 total · 91 executed · **58 pass · 33 fail · 17 skip**; assertions 1,097 reported / 1,028 pass / 69 fail; isolation OK |
| ISO | all33 failures re-run one-by-one | **24 pass / 9 fail** | proves24 failures were shared-state interference |

**Why `--fast` can never be PASSED:** the runner itself defines it as INCOMPLETE —17 **required** browser suites did not run. They are **NOT RUN**, not passed (browser binaries absent; playwright CDN outside the egress allowlist).

### Failure classification after isolation

| Class | Suites | Verdict |
|---|---|---|
| **Shared-state interference (test-infra)** — login throttles in the app-root **file cache** (`CACHE_STORE=file`) accumulate across suites inside one run; per-suite `CACHE_PREFIX` did not isolate here; product throttles behaved *correctly* by refusing | admin-config, work-item-report, phase4, security-headers, flow-projects, settings-page, global-search, contracts-flow, attachments-flow, reminder-window, reminder-e2e, reschedule, non-superadmin, rtl-static, a11y-static, form-progressive, customer-dossier, template-to-pdf, pdf-flow, payroll-flow, accounting-flow, organization-flow, work-item-flow, e2e-workflows (**24**) | **PASS in isolation** — product OK; runner isolation needs fixing |
| **Real product/release defects** | composer-lock-fresh, ext-declarations (lock content-hash `84d94cf…` vs composer.json `a61e9bcd…` + 7 require-dev missing), docs-integrity (stale `DEPLOYMENT_READINESS.json`, `RELEASE_MANIFEST.md` vs tree), gates (`tools/gates.json` stale: composerBinary false→true) | **FAIL — genuine** (ties to G-5) |
| **Runner/environment config mismatch** | unit + php-feature (C4 CSRF419 behaves differently under `APP_ENV=testing`; 59/59 with `APP_ENV=local`), security-deployment (expects DB sessions; `.env` has `SESSION_DRIVER=file`) | **FAIL in runner, PASS in real config** — record both |
| **Undetermined (needs follow-up)** | tls-proxy (local TLS handshake `CURL_FAILED` — product vs sandbox TLS stack), security-throttle-idor (2 checks: restricted login bounced to `/login` even isolated) | **FAIL — investigate before release sign-off** |

---

## 5. End-to-end journeys

| Journey | Suite | Result |
|---|---|---|
| Login → dashboard → core actions | flow-login/authed/authz/crud | PASS (in run) |
| Customer create → dossier → financial gate | customer-create, customer-dossier | PASS |
| Contract create → template → finalise → PDF → password | contracts-flow, pdf-flow, template-to-pdf | PASS (25/25, 44/44, 12/12) |
| Project → assignment → expert report | project-flow, project-assignment, expert-workload | PASS (33/33 …) |
| Work item → assign → status → complete → report | work-item-flow, work-item-report | PASS (16/16, 13/13) |
| Payroll period → build → compute → publish → amend | payroll-flow | PASS (27/27) |
| Invoice → issue → payment → ledger → statements | accounting-flow | PASS (19/19) |
| Departments/org structure | organization-flow | PASS (15/15) |
| Reminder schedule → generator → inbox → reschedule | reminder-e2e, reminder-window, reschedule | PASS (13/13, 13/13, 10/10) |
| **10 mixed journeys in one session** | e2e-workflows | **PASS in isolation (32/32)**; failed only in full run (interference) |
| Owner acceptance walk (22 steps, one session) | owner-acceptance | PASS (22/22, in run) |
| XLSX export over real HTTP + permission gate | xlsx-flow | PASS (16/16) |

## 6. UI / UX audit (static evidence; browser layer NOT RUN)

**PASS (executed):** design-system (stylesheet integrity, focus rings), tokens90/90, contrast 8/8, css-audit42/42, css-built (bundle≡sources), unstyled, rtl-static 8/8 (RTL + Persian fonts + labels), a11y-static 9/9 over rendered documents, form-progressive 5/5 (works without JS), navigation-clarity (every enabled sidebar entry reaches a real page; **no false “coming soon”** — verified also by grep: zero TODO/coming-soon markers in views), route-smoke (every GET/POST responds without fatal), filter-chips design (URL-state, no-JS, keyboard-reachable).

**Layout/design system:** single RTL layout (`lang="fa" dir="rtl"`), Vazirmatn woff2 shipped, token-driven CSS, error pages 403/404/429/500/503 + `pdf-unavailable`, pagination + filter-chips components, permission-aware sidebar with honest disabled states.

**NOT RUN (blocked):** responsive screenshots (11 pages × 7 widths), mobile/tablet overflow at 768/1024/1440, table→cards on phones, browser a11y (22 pages), console-error/page-timing (`console-perf`), Jalali calendar rendering, credential-shots, review-authz/embed, asset-origin/basepath — **17 browser suites**, all `NOT RUN` (no browser binaries). **No claim is made about console/network errors or visual rendering on real browsers.**

## 7. Security & data integrity status

| Area | Evidence | Status |
|---|---|---|
| Authentication (login, throttle, session rotation) | login-flow, flow-authed, security-headers 16/16 (cookie flags over real HTTP) | PASS |
| CSRF | exact-419 test in suite (PASS under real env `APP_ENV=local`; differs under `testing` — P-8) | PASS in real config |
| Authorization (route + record + role) | authz-flow 11/11, policies, route-permissions, non-superadmin 9/9, review-authz NOT RUN (browser) | PASS (browser leg not run) |
| IDOR / cross-record | security-throttle-idor 9/12 — **2 failures need follow-up** (P-11) | PARTIAL |
| XSS / SQLi | parameterised queries + escaping reviewed; e2e asserts no secret in DOM (credential suites PASS); no destructive probing performed per rules | Reviewed, not penetration-tested |
| Passwords / keys | key-management 11/11 (separation, absence, rotation); no key printed anywhere in this session | PASS |
| Secure headers / proxy | security-headers 16/16; tls-proxy 9/12 (handshake fail — P-10) | PARTIAL |
| Audit trail | audit-log-page ✓, decision-audit 19/19, AuditRecorder redaction | PASS |
| Backup integrity | backup-hardening 16/16 (entropy7.99 bits/byte, tamper/wrong-key audited,65-table reconcile) | PASS (MySQL-8 leg blocked) |
| Race/lock handling | lock-concurrency 15/15, scheduler idempotency 6/6, GenerateWorkItems lock | PASS |
| Referential integrity | add_missing_foreign_keys migration; suite relations; **except Finding 1 FK order defect** | PARTIAL (P-2) |
| Repository isolation | run fingerprint: shared DB identical after every pass | PASS |

## 8. Performance & reliability

- **N+1/query budget:** `query-performance` suite (isolated volume DB) **PASS** in both runs; dashboard uses eager loads.
- **Pagination:** enforced on lists (component + suites).
- **Asset weight:** CSS 200 KB, JS 48 KB, fonts 164 KB, img 12 KB — **light**; css-built suite proves bundle≡sources.
- **Memory:** suite needs `-d memory_limit=2048M` (default 128M OOMs the harness — environment note, not product).
- **Console errors / page timing:** **NOT RUN** (browser suite).
- **Controlled load test:** not performed (no isolated harness approved beyond existing suites; rules favour non-destructive checks) — **NOT RUN**.
- **Error recovery:** error pages present; failed-transaction paths asserted (invoice transaction, backup refusals, restore audits).

## 9. Problems discovered (classified)

### Product / release defects (real — do not patch silently)
- **P-1 `composer.lock` stale** — content-hash `84d94cf70615fb88488180e98d89b2cc` ≠ composer.json `a61e9bcd5723bbd89f902c4825d8954f`; 7 require-dev packages absent from lock → `composer-lock-fresh`, `ext-declarations` FAIL; blocks **G-5** (needs network `composer update --lock`).
- **P-2 Migration FK order** (Finding 1): `project_assignments` (…000400) → `employees` (…000600) — errno150 on strict fresh migrate.
- **P-3 MariaDB dump banner refusal** (Finding 2): `vira:backup` requires literal `MySQL dump`; MySQL-8 behaviour **untested** (G-2).
- **P-4 Docs drift:** `docs/audits/DEPLOYMENT_READINESS.json` stale; `docs/RELEASE_MANIFEST.md` mismatch with working tree (docs-integrity 66/68).
- **P-5 `tools/gates.json` stale** (composerBinary false→true) — register must be regenerated (tooling change; not done per rules).
- **P-6 Official RC2 artifact bytes absent** — only the source-ref rebuild remains in `dist/`; documented official sha lives in the acceptance doc. Management should decide which zip ships (both Builder B, same ref).

### Test-infrastructure issues (not product)
- **I-7 Full-run login-throttle interference** — shared file-cache counters across suites (24 suites rescued by isolation). Runner’s per-suite `CACHE_PREFIX` did not isolate in this environment; product throttles worked as designed.
- **I-8 `APP_ENV=testing` vs C4 CSRF test** — runner pins testing; real env (`local`) = 59/59.
- **I-9 Session driver mismatch** — suite expects database sessions; `.env` uses `SESSION_DRIVER=file` (security-deployment 14/16).
- **I-12 Orphan `:8080` dev-server** from a prior session polluted run RA-1 (killed; RA-2 clean).

### Needs follow-up (undetermined)
- **P-10 tls-proxy** local TLS handshake `CURL_FAILED` (9/12) — product terminator vs sandbox TLS.
- **P-11 security-throttle-idor** 9/12 even isolated (restricted login bounced) — authenticate-vs-authorize assertion failing; investigate before sign-off.

### Infrastructure blocks (unchanged, carried)
- **G-2** MySQL 8 (no environment obtainable), **G-3** TLS infra (no domain), **G-5** packagist network, **G-6** cPanel access, **browser suites** (no binaries). None bypassed; none claimed PASS.

## 10. Evidence index (reviewable)

- Full runs: `/tmp/rc2_runall_fast.log` (RA-1), `/tmp/rc2_runall_fast2.log` (RA-2)
- Isolated re-runs: `/tmp/isolated_results.log` + `/tmp/failed_map.json`
- Standalone: `/tmp/final_suite.out` (59/59·2511), backup-hardening/pdf-flow outputs (this session), `/tmp/rc2_pdf_verify.py` results (14/14 + behavioural)
- G-2 harness: `/tmp/g2_harness_run1.log` (14/17 on MariaDB)
- Extract boot: `/tmp/rc2-extract/viracrm-1.0.0` (install-check 25/0/7 READY)
- Machine-readable: **`RC2-TEST-EVIDENCE.json`** (91 suite results + 33 isolated + 7 standalone + 5 blocked)
- Artifact: `vira/dist/viracrm-1.0.0-99e3939bfdd6.zip` sha256 `910f9ac4…` unchanged start→end
