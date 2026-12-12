# RC2 — PRODUCT INNOVATION & PRACTICAL UX REVIEW
**Vira CRM (Builder B RC2) · 2026-12-12 · Session arena/0bb4a5cc-maryam-roshan**
*Audit-only: no feature was implemented; no source was changed. Every claim below is grounded in code, routes, or executed suites named inline.*

---

## 1. Product analysis — what the product actually is

**Vira** is a Persian/RTL CRM + operations suite for an SEO/digital agency, with an unusually deep back-office:

| Layer | Reality (verified in code) |
|---|---|
| Domain | 55 models: customers (+contacts/phones/websites, **status includes `lead` = سرنخ**), contracts (templates, versions, finalise, renew, files, PDF), projects (SEO details, keywords, assignments), work items (+reminders), notes, credentials vault, file workspace (folders, versions, locks, permissions, retention, trash), invoices (+items, issue, void), payments (+allocations), double-entry accounting (journal, trial balance, P&L, balance sheet, cost centres, fiscal periods), payroll (periods → build → compute → publish → amend with version snapshots), HR (employees, contracts, departments), roles/permissions (**91-permission catalog**), audit log, settings (+history) |
| HTTP surface | **183 routes** (85 GET / 56 POST / 18 PUT / 21 DELETE / 3 PATCH) in `routes/web.php` + conditional `routes/review.php` (off in production). **No REST API** (`routes/api.php` does not exist) |
| UI | 133 Blade views across 21 module directories; `lang="fa" dir="rtl"` layouts; token-based CSS (`tokens.css`, design-system suite 42/42); built assets **CSS 200 KB + JS 48 KB + fonts 164 KB** (light) |
| Automation that exists | Scheduler-driven work-item generation (`vira:generate-work-items`, lock-safe, `--backfill`), reminder engine (`ReminderService`: ensure/activate/supersede, transactional), contract expiry warnings (`contracts.expiry_warning_days`), payroll lifecycle gates, file retention pruners, backup/restore commands, `vira:install-check` (25 checks) |
| Deliberate non-features | **No queue** (`QUEUE_CONNECTION=sync` documented at length in `.env.example` — a worker-less design chosen for shared hosting), **no Laravel jobs/notifications classes** (custom in-app inbox instead), **no outbound email/SMS/webhooks** (policy: outbound suppressed), no multi-tenancy |
| Leads & products | Leads exist **only as `CustomerStatus::Lead`** — there is no pipeline/stage module. No product catalogue (SEO packages + contract types play that role) |

**UX posture already strong (do not re-propose):** permission-filtered sidebar with honest disabled states, URL-based no-JS filter chips, progressive forms (suite `form-progressive`), empty/error pages 403/404/429/500/503 + `pdf-unavailable`, Jalali date handling, pagination component, global customer search (REQ-09.01), audit trail with redaction (`AuditRecorder`: created/updated/deleted/revealed/exported).

---

## 2. Functional gaps discovered (evidence-linked)

| # | Gap | Evidence it is a gap |
|---|---|---|
| G1 | **No invoice aging / receivables view.** Payments and `PaymentAllocation` rows exist; no report lists open invoices by age | `Reports/` has contract-expiry, expert-workload, work-item reports only; no aging query anywhere (`grep aging` → 0) |
| G2 | **No unified “next actions” queue.** Data exists in four places: work-item inbox buckets (dashboard), reminder activation, contract expiry warnings, overdue invoices — but each lives on its own screen | `DashboardController` counts them; no cross-module prioritised list route |
| G3 | **No bottleneck/WIP visibility.** `expert-workload` report shows assigned volume, not ageing or stage stalls | `ExpertWorkloadController` (3 functions) reconciles counts only |
| G4 | **Dashboard is counts-only.** Five counters + inbox buckets; no trend, no personal recent activity despite `audit_logs` recording every action | `DashboardController::__invoke` lines 30–127; `AuditLogController` is a separate page |
| G5 | **No saved/named filters.** Filter chips are excellent but ephemeral (querystring only) | `filter-chips.blade.php` documents URL-only state |
| G6 | **No bulk operations.** Every work-item/invoice/note action is one row at a time | No bulk routes among the 183 |
| G7 | **No unsaved-changes guard or draft persistence** on the long forms (invoice create with line items, payroll amendments) | No `beforeunload`/autosave in `resources/js` (4 files: app, bootstrap, table-cards, workspace) |
| G8 | **No API/tokens** for future integrations | `routes/` = web, console, review only |
| G9 | **Analytics stops at tables.** Reports export to XLSX; no visual trend surfaces (the `/chart` route is the accounting *chart of accounts*, not analytics) | `routes/web.php:573`, `ReportExportController` |
| G10 | **Reminders are one-directional.** Work items get reminders; invoices/contracts get only dashboard counts (no escalation schedule) | `WorkItemReminder` model; no equivalent tables for invoice/contract follow-ups |

---

## 3. Feature ideas reviewed → kept (15 considered, 12 kept, grounded)

Candidates dropped as **already implemented or wrong fit**: quick actions on dossier (exists via dossier links), global search (exists), filter chips (exists), progressive forms (exists), skeleton-for-everything without measured slow queries (query-performance suite already gates N+1), “more animations/gradients” (rejected by brief), email/SMS automation (outbound suppression policy), AI without privacy analysis (see §6), bulk *financial* operations (mission forbids unapproved cash movements), REST API in this phase (no consumer yet).

### 3.1 QUICK WINS (low cost, high return)

| ID | Idea | Existing? | Module | DB change? | External API? | Maint. | Success metric |
|---|---|---|---|---|---|---|---|
| Q1 | **Personal “recent activity” widget** on dashboard from `audit_logs` (own last 10 actions, link to full log) | Data+page exist; widget new | Dashboard | No | No | Low | Click-through to audit log from dashboard > 0/wk; time-to-find “what changed” ↓ |
| Q2 | **Named saved filters** (store per-user filter sets in existing `settings`/`settings_history` pattern) | Partially (chips exist) | All list screens | Small (JSON in settings) | No | Low | Repeat filter use ↓; adoption = saved filters/user |
| Q3 | **Unsaved-changes guard** on invoice-create + payroll-amend forms (`beforeunload` + CSS dirty dot) | New | Invoices, Payroll | No | No | Low | Accidental data-loss reports → 0 |
| Q4 | **Focus-to-first-error** on server validation failures (per-form; verify current state — server returns errors, JS focus behaviour unverified) | Partial | All forms | No | No | Low | Error-to-fix time ↓; a11y score ↑ |
| Q5 | **Empty states with next-step CTA** audit across list screens (some exist; systematise: “No invoices yet → Create first invoice”) | Partial | All lists | No | No | Low | Creation rate from empty lists ↑ |
| Q6 | **Keyboard shortcut layer** (⌘/Ctrl+K → global search; `g d/i/c` jump dashboard/invoices/contracts) using existing search route | New | Global | No | No | Low | Power-user task time ↓ |

### 3.2 HIGH VALUE (worth a release slot)

| ID | Idea | Existing? | Module | DB change? | External API? | Maint. | Success metric |
|---|---|---|---|---|---|---|---|
| H1 | **Contract-expiry renewal cockpit**: dashboard card listing contracts expiring within warning window, one-click → existing `/contracts/{id}/renew` with prefilled terms + audit note | Route+warning count exist (`expiringWithin`, `renew`) | Dashboard/Contracts | No | No | Low | Days-to-renewal ↓; expired-without-renewal → 0 |
| H2 | **Receivables aging report** (0–30/31–60/61–90/90+ by customer, from `invoices`+`payments`+`payment_allocation`) + XLSX export using existing exporter | **New** (gap G1) | Reports/Accounting | No (SQL over existing tables) | No | Low | DSO ↓; report weekly users > 0 |
| H3 | **Cross-module next-actions queue**: merge inbox buckets, expiring contracts, overdue invoices, unassigned work items into one prioritised list with inline complete/act | Data exists (gap G2) | Dashboard | No (SQL view) | No | Medium | Daily active use of queue; overdue age ↓ |
| H4 | **Workload/bottleneck view**: ageing of open work items per expert + WIP flags, extending the reconciled `expert-workload` report | Partial (gap G3) | Reports | No | No | Medium | Stall time ↓; supervisor uses it in weekly review |
| H5 | **Invoice → reminder hook**: optional “follow up on due date” toggle when creating an invoice; generates a work item via the **existing** generator/reminder engine (keeps one reminder implementation) | Engine exists (gap G10) | Invoices | Tiny (flag or convention) | No | Medium | Overdue invoices contacted before escalation ↓ |
| H6 | **Dashboard trend sparklines** (customers/contracts/invoices over 6 months) computed from existing rows, rendered as static SVG (no chart library) | New (gap G4/D9) | Dashboard | No | No | Medium | Dashboard dwell time ↑; no JS bundle growth (SVG server-rendered) |

### 3.3 FUTURE ROADMAP (design + approval required)

| ID | Idea | Why future |
|---|---|---|
| R1 | **Document field extraction** (contract PDF → structured fields) | Requires an AI pipeline; Vira policy has **no outbound channels** — must be self-hosted model; Persian OCR quality unproven; privacy review mandatory (credentials PDFs must never leave) |
| R2 | **Semantic search** over notes/audit | Needs embeddings store + re-embed job → first real queue consumer → per `.env.example` rule, queue introduction must ship with `QUEUE_CONNECTION=database` + cron in the same commit |
| R3 | **Client portal** (customer views own contracts/invoices) | New auth surface + invitation flow + audit design; credential-reveal policy must extend; staging-first, management approval |
| R4 | **REST API + tokens** | No consumer yet; design tokens/rate-limit/audit first |
| R5 | **Scheduled report delivery** (email/Telegram) | **Outbound suppression policy** — needs explicit management authorization and provider choice |

---

## 4. Practical Motion Design (function-first)

Each proposal: problem → page → trigger → comprehension/error benefit → perf cost → mobile → reduced-motion.

| ID | Motion | Problem solved | Page | Trigger | Benefit | Perf cost | Mobile | Reduced-motion |
|---|---|---|---|---|---|---|---|---|
| M1 | **Payroll lifecycle stepper** — animated state pill (built→computed→published) + progress bar while `POST periods/{id}/build/compute` runs (N slips) | User can't tell if a 40-slip build worked | Payroll period detail | After build/compute POST returns; server already returns counts | Cuts “did it apply?” re-refreshes; shows real progress from existing counts | CSS + existing response data; ~0 KB JS | Stepper collapses to vertical; bar full-width | Instant state swap, no slide |
| M2 | **Save confirmation micro-feedback** — button → spinner → check morph with `aria-live` text | Long forms give no proof of success until redirect | Settings, notes, payroll amend | On submit, until redirect | Eliminates double-submit anxiety; error path shows X + focus field | <1 KB inline JS | Same; button sticky | Opacity only, ≤120 ms |
| M3 | **New-row highlight** — inserted table row flashes in (2 s background fade) after create | User can't find the record they just made | Invoices, work items, customers lists | On redirect back to list with `?created=id` (pattern already used for scroll) | Removes visual search; confirms WHERE | CSS animation only | Same | Instant row, no fade |
| M4 | **Skeleton rows** for dossier financial tables and report bodies | Layout jump while queries run (query-performance gates keep queries fast, but first paint still pops) | Customer dossier, reports | On page load until tables render (server-rendered → use CSS `content-visibility` + reserved height) | Zero layout shift; honest placeholder | CSS only; reserve heights | Same | Static placeholder blocks |
| M5 | **Status pill transition** on work-item complete / invoice void (colour+icon cross-fade) | State change is easy to miss on long tables | Work item list, invoice list | After status POST | Reduces “did my click register?” retries | CSS only | Same | Instant colour swap |
| M6 | **Focus handoff to first invalid field** with error summary link | Validation errors scattered; keyboard users hunt | All validated forms | On server422/302-back with errors | Direct measure: error-fix time ↓; WCAG 2.4.3 win | Tiny JS | Scroll+focus works | `scroll-behavior: auto` |
| M7 | **Filter panel expand** (height transition, `aria-expanded`) | On mobile the filter bar wraps off-screen (documented in filter-chips) | List screens | Tapping “Filters” | Keeps context; fewer off-screen filter surprises | CSS grid `0fr→1fr` trick | Sheet-style full-width | Instant toggle |
| M8 | **Count-up on dashboard counters** (300 ms, once) | Five static numbers don't draw attention to what changed | Dashboard | First paint only | Draws eye to overdue/expiring — the actionable numbers | ~0.5 KB JS, rAF | Same | Render final value |

**Rejected motion:** parallax, page-transition wipes, perpetual loops, hover-only affordances, long chart animations — decorative or harmful to RTL dense tables.

---

## 5. Smart-automation ideas (grounded in existing engines)

1. **Escalation ladder for reminders** — `ReminderService` already superschedules (`supersedeStaleFor`); add a configurable 2nd rung (e.g., +3 days → notify project assignee’s manager inbox row). Uses existing inbox; no outbound.
2. **Unassigned-work detector** — nightly closure already exists (`sync-reminders`); surface “open work items with no assignee older than N days” as an inbox bucket (data: `work_items.assignee_id IS NULL`).
3. **Duplicate-adjacent guard at entry** — `customer-dedup` suite proves search exists; propose *inline* near-duplicate hint on customer create (same domain/phone) as non-blocking suggestion (audit: dedup refusal already tested — keep hint-only to avoid false blocking).
4. **Contract renewal lead-time ladder** — warning window exists (30 d); add second threshold (60 d) feeding H1 cockpit, both from existing setting.
5. **Payroll pre-flight checklist** — before `publish`, show computed vs uncomputed, missing employees, journal-balance preview (all queries exist in `PayrollController` gates) → prevents amend/reopen churn.

**AI (only with privacy/cost analysis):** first defensible use = **private, local summarisation of a customer’s audit trail + notes into a dossier header** — but requires a self-hosted model (no outbound policy), estimated ~2 GB RAM on staging, quality risk on Persian short notes. **Not proposed for the next phase**; listed as R1-b with explicit go/no-go criteria: management approves hosting cost + privacy review passes + golden-set quality ≥ agreed threshold.

---

## 6. Prioritised roadmap (for management decision)

### Top 5 execution priorities
1. **H2 Receivables aging report** — pure SQL over existing tables, fills the largest *financial* blind spot, XLSX via existing exporter.
2. **H1 Contract-expiry renewal cockpit** — converts an existing warning into action; touches zero new tables.
3. **H3 Cross-module next-actions queue** — the single highest-leverage UX consolidation; everything it needs already exists.
4. **Q3+Q4+M2+M6 form-UX hardening pack** — one focused release: unsaved guard, focus-to-error, save feedback; measurable error reduction, tiny diff.
5. **H4 Workload/bottleneck view** — management value; extends a reconciled report rather than inventing metrics.

### Sequencing rules respected
- No outbound channels (R5 blocked by policy), no queue without the documented `QUEUE_CONNECTION`+cron commit pair (R2), no bulk financial operations, no changes to backup/credential/PDF security engines, staging-first with the existing gates re-run for any release (`run-all.mjs` authoritative, browser suites included).

### Health caveat
Innovation sequencing assumes the health audit’s findings (see `RC2-FULL-SYSTEM-HEALTH-AUDIT.md`) are triaged first — in particular the composer.lock freshness failure and any product defects that survive isolated re-runs.
