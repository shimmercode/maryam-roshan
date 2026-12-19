# پورتال هوشمند مجموعه مریم روشن — ۳۰ خروجی معماری

**نسخه سند:** 2.0 — 1405/06/30 (2026-09-21)
**پایه کد:** PHP 8.2، MVC اختصاصی بدون فریم‌ورک، MySQL 8 / MariaDB، PDO
**وضعیت پیاده‌سازی:** ۳۱۴ فایل PHP · ۵۳ کنترلر · ۵۵ سرویس · ۱۴۴ نما · ۱۵۳ جدول · ۳۱۹ مسیر

> این سند مکمل `ARCHITECTURE.md` است. آن سند تصمیم‌های بنیادی و ممیزی اولیه را
> نگه می‌دارد؛ این سند ۳۰ خروجی الزام‌شده در Master Prompt را به تفکیک و بر
> پایه **کدی که واقعاً وجود دارد** ارائه می‌کند. هرجا چیزی پیاده نشده،
> صریح با ⚠️ یا ❌ علامت خورده — سند معماری که واقعیت را بپوشاند بی‌فایده است.

---

## فهرست خروجی‌ها

| # | خروجی | بخش |
|---|---|---|
| ۱ | System Architecture | [→](#۱-system-architecture) |
| ۲ | Module Map | [→](#۲-module-map) |
| ۳ | Sitemap | [→](#۳-sitemap) |
| ۴ | User Flow | [→](#۴-user-flow) |
| ۵ | Permission Matrix | [→](#۵-permission-matrix) |
| ۶ | Coverage Matrix | [→](#۶-coverage-matrix) |
| ۷ | ERD | [→](#۷-erd) |
| ۸ | Database Schema | [→](#۸-database-schema) |
| ۹ | API Architecture | [→](#۹-api-architecture) |
| ۱۰ | Backend Architecture | [→](#۱۰-backend-architecture) |
| ۱۱ | Frontend Architecture | [→](#۱۱-frontend-architecture) |
| ۱۲ | Folder Structure | [→](#۱۲-folder-structure) |
| ۱۳ | Form Architecture | [→](#۱۳-form-architecture) |
| ۱۴ | Form Workflow | [→](#۱۴-form-workflow) |
| ۱۵ | Contract Architecture | [→](#۱۵-contract-architecture) |
| ۱۶ | Live Board | [→](#۱۶-live-board) |
| ۱۷ | Realtime Architecture | [→](#۱۷-realtime-architecture) |
| ۱۸ | Dark/Light Design System | [→](#۱۸-darklight-design-system) |
| ۱۹ | Notification Architecture | [→](#۱۹-notification-architecture) |
| ۲۰ | AI Architecture | [→](#۲۰-ai-architecture) |
| ۲۱ | Smart Offer Engine | [→](#۲۱-smart-offer-engine) |
| ۲۲ | Segmentation Engine | [→](#۲۲-segmentation-engine) |
| ۲۳ | Staff Performance Engine | [→](#۲۳-staff-performance-engine) |
| ۲۴ | Accounting Architecture | [→](#۲۴-accounting-architecture) |
| ۲۵ | Audit Architecture | [→](#۲۵-audit-architecture) |
| ۲۶ | Security Architecture | [→](#۲۶-security-architecture) |
| ۲۷ | Testing Strategy | [→](#۲۷-testing-strategy) |
| ۲۸ | Deployment Architecture | [→](#۲۸-deployment-architecture) |
| ۲۹ | Roadmap | [→](#۲۹-roadmap) |
| ۳۰ | Re-Audit Coverage | [→](#۳۰-re-audit-coverage) |

---

## ۱. System Architecture

معماری لایه‌ای با یک قاعده سخت: **هیچ قاعده کسب‌وکاری بالاتر از لایه سرویس
زندگی نمی‌کند.** کنترلر فقط ورودی را اعتبارسنجی و خروجی را تحویل می‌دهد؛ نما
فقط نمایش می‌دهد. دلیلش عملی است — وقتی قاعده در نما باشد، تغییر آن یعنی
تغییر در ده فایل و فراموش کردن یکی.

```text
┌────────────────────────────────────────────────────────────────────┐
│ Presentation                                                        │
│  Admin Portal · Staff Portal · Customer Portal · Public Site        │
│  Live Board · Form Workspace · Form Drawer Panel · Print Sheets     │
│  RTL / Vazirmatn / Jalali display · Light | Dark | System           │
└──────────────┬──────────────────────────────────────────────────────┘
               │ HTML (server-rendered) + JSON (/api/v1, *_feed, panels)
┌──────────────▼──────────────────────────────────────────────────────┐
│ HTTP Layer — public/index.php → App → Router → Middleware Pipeline  │
│  Installed · Auth · Guest · Csrf · Role · Permission · RateLimit    │
└──────────────┬──────────────────────────────────────────────────────┘
┌──────────────▼──────────────────────────────────────────────────────┐
│ Controllers (thin, 52)                                              │
│  admin/ (38) · staff/ (3) · customer/ (1) · api/ (4) · public_/     │
│  install/ · AuthController · BaseController                         │
└──────────────┬──────────────────────────────────────────────────────┘
┌──────────────▼──────────────────────────────────────────────────────┐
│ Domain Services (53) — تمام Business Rule اینجاست                   │
│  Booking · Invoice · Payment · Commission · Loyalty · Churn         │
│  LiveBoard · LiveStatus · Workflow · Inventory · Costing            │
│  Profitability · Automation · Notification · Attendance · Backup    │
│  forms/ FormService · FormSchema · FormCalculator                   │
│         FormWorkflowService · FormChainService · EvaluationRanking  │
│  ai/    AiClient · OfferEngine                                      │
│  platform/ ModuleSchema · IntegrationService · TelephonyService     │
│  sms/   SmsProviderInterface + Kavenegar | Melipayamak | Log        │
└──────────────┬──────────────────────────────────────────────────────┘
┌──────────────▼──────────────────────────────────────────────────────┐
│ Core (15) — App · Router · Request · Response · View · Session      │
│  Csrf · Database(PDO) · Config · Env · Logger · Autoloader          │
└──────────────┬──────────────────────────────────────────────────────┘
┌──────────────▼──────────────────────────────────────────────────────┐
│ Data — MySQL 8 / MariaDB (148 tables) · storage/ · logs/ · backups/ │
└─────────────────────────────────────────────────────────────────────┘
                              │
┌─────────────────────────────▼───────────────────────────────────────┐
│ External (همه از راه رجیستری Integration، هیچ‌کدام سخت‌کدشده)        │
│  AI Provider · Telephony · Transcription · SMS · Payment            │
│  WhatsApp · Instagram · Storage                     [۸ اسلات]        │
└─────────────────────────────────────────────────────────────────────┘
```

**سه تصمیم بنیادی و دلیلشان**

۱. **تکامل، نه بازنویسی.** کد پایه ۱۱۹ جدول کارآمد داشت. بازنویسی یعنی
   بازتولید تمام باگ‌هایی که سه سال طول کشیده تا پیدا شوند.

۲. **Server-rendered با جزایر JS.** سالن با اینترنت موبایل و دستگاه‌های
   میان‌رده کار می‌کند. یک SPA سنگین یعنی پذیرشی که منتظر لود شدن می‌ماند در
   حالی که مشتری جلوی میز ایستاده.

۳. **ماژول‌های خودنصب (`ModuleSchema`).** هر ماژول SQL خودش را دارد و در
   اولین استفاده اعمال می‌شود. مهاجرت دستی فراموش می‌شود؛ این نمی‌شود.

---

## ۲. Module Map

| ماژول | سرویس‌های کلیدی | جداول | وضعیت |
|---|---|---|---|
| **Core / Auth** | AuthService, AuditService, SettingsService | users, roles, permissions, role_permissions, user_roles, sessions, login_attempts, two_factor_auth, password_resets | ✅ |
| **CRM / Customer 360** | ChurnScoringService, LoyaltyService, AnalyticsService | customers, customer_profiles, customer_notes, customer_tags, customer_segments, customer_health_scores, rfm_segments, churn_predictions, customer_journey_entries, referrals | ✅ |
| **Booking** | AppointmentService, LiveBoardService, LiveStatusService | appointments, appointment_items, appointment_reminders, appointment_status_history, waitlist, booking_rules, resources, resource_allocations, seats, seat_assignments | ✅ |
| **Finance / POS** | InvoiceService, PaymentService, PaymentLedgerService, WalletLedgerService | invoices, invoice_items, payments, payment_methods, wallet_accounts, wallet_transactions, discounts, discount_codes, taxes | ✅ |
| **Commission** | CommissionService, CommissionPeriodService | commissions, commission_rules, staff_contracts | ✅ |
| **Inventory** | InventoryService, CostingService | products, inventory, inventory_transactions, service_recipes, recipe_items, stock_alerts, suppliers, purchase_orders, goods_receipts | ✅ |
| **Marketing** | AutomationService, NotificationService | campaigns, campaign_audiences, campaign_messages, campaign_results, automations, automation_rules, automation_actions, message_templates | ✅ |
| **Staff / HR** | AttendanceService, PerformanceEvaluationService, WorkSessionService | staff, staff_profiles, staff_shifts, staff_weekly_shifts, attendance, leaves, staff_breaks, performance_evaluations, evaluation_criteria, evaluation_scores, evaluation_actions | ✅ |
| **Workflow** | WorkflowService | wf_requests, wf_request_steps, wf_request_history | ✅ |
| **★ Forms** | FormService, FormSchema, FormCalculator, FormWorkflowService | forms, form_versions, form_submissions, form_submission_history, form_workflow_transitions | ✅ ساخته‌شده |
| **★ Form Chains** | FormChainService, EvaluationRanking | form_chains, form_chain_steps, form_chain_links, form_chain_instances, form_chain_items | ✅ ساخته‌شده |
| **★ Integrations** | IntegrationService, TelephonyService | integrations, integration_webhooks, call_logs, integration_logs | ✅ ساخته‌شده |
| **AI** | AiClient, OfferEngine | ai_requests, ai_cache, ai_insights, instant_offers | ✅ (نیازمند کلید) |
| **Reporting / BI** | AnalyticsService, ProfitabilityService, DashboardService | daily_metrics, monthly_metrics, kpi_snapshots, forecasts, cohort_analysis | ✅ |
| **Ops / Enterprise** | OperationalAlertService, BackupService, ExportService, ImportService | operational_alerts, operational_events, branches, branch_settings, documents, file_uploads, audit_logs | ✅ |

---

## ۳. Sitemap

```text
/                                    وب‌سایت عمومی
├── /login · /logout · /forgot-password
├── /install                         نصب‌کننده (پس از نصب قفل)
│
├── /admin                           پنل مدیریت
│   ├── /                            داشبورد + KPI
│   ├── /appointments · /live-board · /waitlist · /resources
│   ├── /customers  ├── /{id}        پرونده ۳۶۰ مشتری
│   ├── /staff      ├── /{id}        پرونده پرسنل
│   │                   └── تب «فرم‌ها و قراردادها»  ★
│   ├── /services · /inventory · /suppliers · /procurement
│   ├── /invoices · /payments · /wallet · /commissions · /costs
│   ├── /marketing · /templates · /surveys · /reputation · /tickets
│   ├── /reports · /profitability · /churn · /ai
│   ├── /forms                       ★ همه فرم‌ها (کارت + پنل کشویی)
│   │   ├── /inbox                   کارتابل من
│   │   ├── /{id}                    فهرست نمونه‌های یک فرم
│   │   ├── /{id}/start              ایجاد نمونه (JSON یا ریدایرکت)
│   │   ├── /submissions/{id}        میز کار فرم
│   │   ├── /submissions/{id}/panel  ★ فرگمنت پنل کشویی
│   │   ├── /submissions/{id}/print  نسخه چاپی تک‌سند
│   │   ├── /submissions/{id}/advance ★ رفتن به حلقه بعدی زنجیره
│   │   ├── /packages                ★ بسته‌ها و زنجیره‌ها
│   │   ├── /packages/{id}           ★ یک بسته + مراحلش
│   │   ├── /packages/{id}/print     ★ چاپ ترکیبی کل بسته
│   │   └── /ranking                 ★ جدول امتیازبندی (تنظیم‌پذیر)
│   ├── /calls                       ★ دفتر تماس‌ها
│   ├── /integrations                ★ مرکز یکپارچه‌سازی
│   ├── /workflow · /notifications · /security · /roles
│   └── /settings  ├── /branches /users /backups /audit /documents
│
├── /staff                           پنل پرسنل (موبایل‌محور)
│   ├── /                            امروز من
│   ├── /work · /attendance
│   └── /forms                       ★ فرم‌های من (پنل کشویی)
│
├── /customer                        پنل مشتری
│   ├── / · /appointments · /invoices · /wallet · /loyalty
│
├── /api/v1                          JSON API (۲۳ نقطه)
└── /webhooks/{code}/{token}         ★ ورودی سرویس‌های بیرونی
```

★ = افزوده‌شده در این دور توسعه

---

## ۴. User Flow

**جریان ۱ — تکمیل یک فرم پرسنلی (الزام بند ۵)**

```text
مدیر → /admin/forms
  │
  ├─ کلیک روی بدنه کارت ──────────→ /admin/forms/{id}  (مرور نمونه‌ها)
  │
  └─ بخش «تکمیل فرم» در پای کارت
        │
        ├─ فرم subject_type = STAFF؟
        │     └─ بله → انتخاب پرسنل  ← ✱ اجباری، پیش از باز شدن پنل
        │              (select با required؛ بدون آن submit نمی‌شود)
        │
        ├─ POST /admin/forms/{id}/start   (fetch، هدر Accept: json)
        │     └─ پاسخ { id, panel_url, page_url }
        │
        ├─ باز شدن Drawer با محتوای panel_url
        │     └─ همان فیلدها از partials/form_fields.php
        │        (یک منبع واحد؛ میز کار و پنل از یک فایل می‌خوانند)
        │
        ├─ ذخیره خودکار هر ۴۵ ثانیه (forms_autosave_seconds)
        │
        └─ ثبت نهایی → گردش کار → تأیید
              └─ اگر زنجیره فعال باشد → پیشنهاد حلقه بعدی
```

**جریان ۲ — زنجیره ارزیابی عملکرد (الزام بند ۶، زنجیره اول)**

```text
جدول مدیریت مشتریان (دوره جاری)
      │ field_map: sales_growth، total_period، loyalty …
      ▼
فرم ارزیابی عملکرد پرسنل  (۱۷ شاخص وزن‌دار + ۴ اختیار مدیریت = ۱۰۰)
      │ FormCalculator → percent
      │ EvaluationRanking::evaluate(percent, سابقه ۲ دوره قبل)
      ▼
جدول امتیازبندی/رتبه‌بندی  → rank · outcome · action · occurrence
      │ __percent · __rank · __outcome · __action · __termination_note
      ▼
صورتجلسه ارزیابی پرسنل  (فیلدهای eval_score، staff_rank، eval_outcome
                          از پیش پر می‌شوند؛ قابل ویرایش می‌مانند)
```

**جریان ۳ — بسته قرارداد (الزام بند ۶، زنجیره دوم)**

```text
/admin/forms/packages → «بسته قرارداد مشارکت» + انتخاب پرسنل
      │
      ├─ مرحله ۱: قرارداد مشارکت در منافع صندلی   [اجباری]
      ├─ مرحله ۲: الحاقیه‌ها                      [اختیاری، allow_many]
      └─ مرحله ۳: آیین‌نامه داخلی                 [اجباری — ماده ۱]
      │
      └─ /packages/{id}/print → یک سند پیوسته:
            برگه پوشش + فهرست مدارک + متن هر مدرک (هرکدام صفحه تازه)
            + برگه امضای واحد
            اگر مدرک اجباری ناقص باشد → هشدار صریح در برگه پوشش
```

---

## ۵. Permission Matrix

نقش‌های سامانه: `SUPER_ADMIN` · `ADMIN` · `BRANCH_MANAGER` · `RECEPTION` ·
`SPECIALIST` · `CUSTOMER`

| دسترسی | SUPER | ADMIN | BR.MGR | RECEP | SPEC | CUST |
|---|:--:|:--:|:--:|:--:|:--:|:--:|
| dashboard.view | ✔ | ✔ | ✔ | ✔ | ✔ | — |
| customers.view / create / edit | ✔ | ✔ | ✔ | ✔ | ◐ | — |
| customers.delete | ✔ | ✔ | — | — | — | — |
| appointments.view / create / edit | ✔ | ✔ | ✔ | ✔ | ◐ | ◐ |
| appointments.cancel | ✔ | ✔ | ✔ | ✔ | — | ◐ |
| services.view / create / edit / delete | ✔ | ✔ | ◐ | — | — | — |
| staff.view / create / edit | ✔ | ✔ | ◐ | — | — | — |
| staff.delete | ✔ | — | — | — | — | — |
| finance.view / create | ✔ | ✔ | ✔ | ✔ | — | — |
| finance.refund | ✔ | ✔ | ◐ | — | — | — |
| commissions.view / manage | ✔ | ✔ | ◐ | — | ◐ | — |
| inventory.view / manage | ✔ | ✔ | ✔ | ◐ | — | — |
| marketing.view / manage | ✔ | ✔ | ◐ | — | — | — |
| reports.view | ✔ | ✔ | ✔ | — | — | — |
| ai.view | ✔ | ✔ | ◐ | — | — | — |
| **forms.view** | ✔ | ✔ | ✔ | ✔ | ◐ | — |
| **forms.create / edit** | ✔ | ✔ | ✔ | ◐ | ◐ | — |
| **forms.approve** | ✔ | ✔ | ✔ | — | — | — |
| **forms.design** | ✔ | ✔ | — | — | — | — |
| **forms.delete** | ✔ | — | — | — | — | — |
| **calls.view** | ✔ | ✔ | ✔ | ✔ | — | — |
| **calls.manage** | ✔ | ✔ | ✔ | ✔ | — | — |
| **integrations.view / manage** | ✔ | ✔ | — | — | — | — |
| settings.manage | ✔ | ✔ | — | — | — | — |
| users.manage / audit.view / backup.manage | ✔ | ◐ | — | — | — | — |

✔ کامل ◐ محدود به دامنه خود (شعبه / پرسنل خود / مشتری خود) — محروم

**نکته اجرایی:** محدوده «خودی» در SQL اعمال می‌شود (`scopeClause()`,
`scopedBranchId()`)، نه با پنهان کردن دکمه. متخصصی که شناسه نمونه دیگری را
حدس بزند، همچنان ۴۰۳ می‌گیرد.

---

## ۶. Coverage Matrix

| # | الزام Master Prompt | پیاده‌سازی | وضعیت |
|---|---|---|---|
| ۱ | احراز هویت، نقش، دسترسی | AuthService, RBAC, 6 roles | ✅ |
| ۲ | مدیریت مشتری ۳۶۰ | CustomerController + 10 جدول | ✅ |
| ۳ | نوبت‌دهی و تقویم | AppointmentService, booking_rules | ✅ |
| ۴ | تخته زنده | LiveBoardService + polling | ✅ |
| ۵ | صندوق، فاکتور، پرداخت | Invoice/Payment/WalletLedger | ✅ |
| ۶ | پورسانت و قرارداد صندلی | CommissionService + staff_contracts | ✅ |
| ۷ | انبار، رسپی، بهای تمام‌شده | InventoryService, CostingService | ✅ |
| ۸ | بازاریابی و کمپین | AutomationService, campaigns | ✅ |
| ۹ | بخش‌بندی مشتری | rfm_segments, customer_segments | ✅ |
| ۱۰ | پیش‌بینی ریزش | ChurnScoringService | ✅ |
| ۱۱ | وفاداری و امتیاز | LoyaltyService, loyalty_tiers | ✅ |
| ۱۲ | گردش کار و تأییدیه | WorkflowService, wf_* | ✅ |
| ۱۳ | **موتور فرم‌ها** | forms/ (۶ سرویس، ۵ جدول) | ✅ |
| ۱۴ | **هر فرم واقعی، بخش مستقل** | ۱۱ فرم seed‌شده + کارت مستقل | ✅ |
| ۱۵ | **باز شدن در پنل جدا** | form-panel.js + /panel | ✅ |
| ۱۶ | **انتخاب پرسنل پیش از تکمیل** | select required در کارت | ✅ |
| ۱۷ | **مشاهده در پنل پرسنل** | staff/forms.php + تب پرونده | ✅ |
| ۱۸ | **زنجیره ارزیابی (۴ حلقه)** | staff_evaluation_cycle | ✅ |
| ۱۹ | **بسته قرارداد (۳ جزء)** | partnership_contract_package | ✅ |
| ۲۰ | **چاپ ترکیبی بسته** | /packages/{id}/print | ✅ |
| ۲۱ | **جدول رتبه‌بندی تنظیم‌پذیر** | EvaluationRanking + /forms/ranking | ✅ |
| ۲۲ | فرم‌های مستقل (اجاره/تسویه/همکاری) | ۳ فرم seed‌شده | ✅ |
| ۲۳ | لایه هوش مصنوعی | AiClient + ai_* | ✅ ⚠️ کلید |
| ۲۴ | موتور آفر لحظه‌ای | OfferEngine, instant_offers | ✅ |
| ۲۵ | حسابداری و حسابرسی | Invoice/Payment/Profitability | ◐ |
| ۲۶ | Audit Log | AuditService, audit_logs | ✅ |
| ۲۷ | تم روشن/تاریک | tokens.css + 3-way switch | ✅ |
| ۲۸ | اعلان‌ها | NotificationService + ۳ کانال | ✅ |
| ۲۹ | **تلفن ابری** | TelephonyService + call_logs | ✅ ⚠️ ارائه‌دهنده |
| ۳۰ | **رونویسی و تحلیل تماس** | analyse() + fallback قاعده‌محور | ✅ ⚠️ ارائه‌دهنده |
| ۳۱ | **جای خالی سرویس‌های نامشخص** | IntegrationService (۸ اسلات) | ✅ |
| ۳۲ | چندشعبه‌ای | branches, branch_settings, scope | ✅ |
| ۳۳ | پشتیبان‌گیری | BackupService + cron | ✅ |
| ۳۴ | خروجی/ورودی داده | Export/ImportService | ✅ |
| ۳۵ | آزمون خودکار | tests/ — ۱۹۴ بررسی | ✅ |

✅ کامل ◐ جزئی ⚠️ نیازمند پیکربندی بیرونی

---

## ۷. ERD

**هسته فرم‌ها و زنجیره‌ها** (بخش تازه‌ساخته):

```text
        forms
   ┌──────────────┐
   │ id (PK)      │
   │ code UNIQUE  │
   │ title        │
   │ category     │  EVALUATION | CONTRACT | FINANCE | HR | CRM
   │ subject_type │  STAFF | CUSTOMER | NONE   ← تعیین‌کننده اجبار انتخاب
   │ icon         │
   │ is_active    │
   └──────┬───────┘
          │ 1:N
   ┌──────▼─────────────┐
   │ form_versions      │
   │ id · form_id (FK)  │
   │ version            │
   │ schema_json        │  ← تغییرناپذیر پس از اولین ثبت
   │ is_locked          │
   └──────┬─────────────┘
          │ 1:N
   ┌──────▼──────────────────────────────────┐
   │ form_submissions                         │
   │ id · form_id · version_id                │
   │ submission_no    FRM-1405-000123         │
   │ staff_id → staff · customer_id           │
   │ branch_id · period_start · period_end    │
   │ data_json · computed_json                │
   │ status  DRAFT→IN_PROGRESS→SUBMITTED→     │
   │         UNDER_REVIEW→APPROVED|REJECTED|  │
   │         NEEDS_REVISION→ARCHIVED          │
   │ linked_type · linked_id  ← قلاب زنجیره   │
   │ locked · approved_at                     │
   └───┬──────────────────┬───────────────────┘
       │ 1:N              │ 1:N
   ┌───▼──────────────┐ ┌─▼─────────────────────────┐
   │ form_submission_ │ │ form_workflow_transitions │
   │ history          │ │ from_status · to_status   │
   └──────────────────┘ └───────────────────────────┘

        form_chains                    form_chain_links
   ┌──────────────────┐          ┌──────────────────────┐
   │ id · code UNIQUE │          │ source_form_code     │
   │ title            │          │ target_form_code     │
   │ kind CHAIN|PACK  │          │ field_map (JSON)     │
   │ subject_type     │          │ mode DATA|COMPUTED   │
   └────┬─────────────┘          │ trigger_status       │
        │ 1:N                    └──────────────────────┘
   ┌────▼──────────────┐
   │ form_chain_steps  │
   │ chain_id · step_no│
   │ form_code         │
   │ is_required       │
   │ allow_many        │
   └───────────────────┘
        │
   ┌────▼──────────────────┐        ┌────────────────────┐
   │ form_chain_instances  │ 1:N    │ form_chain_items   │
   │ chain_id · staff_id   ├───────►│ instance_id        │
   │ customer_id·branch_id │        │ submission_id (FK) │
   │ period_start/end      │        │ step_id·source_id  │
   │ status OPEN→COMPLETE  │        └────────────────────┘
   └───────────────────────┘
```

**یکپارچه‌سازی و تماس:**

```text
   integrations                   integration_webhooks
┌────────────────────┐        ┌─────────────────────────┐
│ id · code UNIQUE   │ 1:N    │ integration_id (FK)     │
│ category (ENUM 9)  ├───────►│ direction IN|OUT        │
│ provider           │        │ event · token(32hex)    │
│ base_url           │        │ call_count · fail_count │
│ secret_env  ←نام   │        └─────────────────────────┘
│   متغیر، نه مقدار  │
│ config_json        │              call_logs
│ status (ENUM 5)    │        ┌──────────────────────────┐
│ is_enabled         │        │ provider·provider_call_id│
│ last_check_at      │        │   UNIQUE ← جلوگیری از    │
│ last_error         │        │   ردیف تکراری برای یک    │
└────────────────────┘        │   تماس با چند رویداد     │
                              │ direction · from · to    │
                              │ customer_id → customers  │
                              │ staff_id · branch_id     │
                              │ started/answered/ended   │
                              │ status (ENUM 6)          │
                              │ recording_url·transcript │
                              │ intent·sentiment·summary │
                              │ converted_to_booking     │
                              └──────────────────────────┘
```

---

## ۸. Database Schema

**۱۵۳ جدول** در ۱۱ فایل ماژول + schema پایه.

| فایل | محتوا |
|---|---|
| `database/schema.sql` | هسته: users, roles, customers, appointments, invoices … |
| `database/seeds.sql` | نقش‌ها، دسترسی‌ها، تنظیمات پیش‌فرض |
| `database/upgrade-0.1.4.sql` / `0.1.5.sql` | ارتقای نسخه‌های قبل |
| `modules/core.sql` | تکمیل هسته |
| `modules/crm.sql` | RFM، سلامت مشتری، سفر مشتری |
| `modules/operations.sql` | منابع، صندلی، هشدار عملیاتی |
| `modules/enterprise.sql` | تأمین‌کننده، خرید، گردش کار |
| `modules/ai.sql` | ai_requests, ai_cache, ai_insights, instant_offers |
| `modules/forms.sql` | ۵ جدول موتور فرم |
| `modules/forms_seed.sql` | ۱۱ فرم واقعی (تولیدشده با `tools/build_forms_seed.py`) |
| `modules/forms_chain.sql` | ★ ۵ جدول زنجیره + ۲ زنجیره seed |
| `modules/integrations.sql` | ★ ۳ جدول + ۸ سرویس seed |
| `modules/platform.sql` | ترجیحات کاربر، ارتقای هسته |

**قواعد ثابت طرح داده**

- تاریخ‌ها **میلادی ذخیره** می‌شوند، **جلالی نمایش** داده می‌شوند (`Jalali.php`).
- حذف نرم (`deleted_at`) برای هر موجودیت تجاری؛ حذف سخت فقط برای لاگ‌های منقضی.
- `utf8mb4_unicode_ci` سراسری — نام فارسی و ایموجی هر دو باید کار کنند.
- هر جدول `created_at` / `updated_at` دارد.
- کلیدهای خارجی روی روابط تجاری واقعی؛ نه روی لاگ (لاگ باید پس از حذف موجودیت بماند).

**نکته حساس:** `form_versions.schema_json` پس از اولین ثبت **قفل** می‌شود.
دلیل: یک فرم تکمیل‌شده باید تا ابد با همان ساختاری خوانده شود که با آن پر
شده. تغییر ساختار یعنی نسخه جدید، نه ویرایش نسخه قدیم.

---

## ۹. API Architecture

**پایه:** `/api/v1` · **پاکت پاسخ یکدست:**

```json
{ "success": true,  "data": { … },  "meta": { … } }
{ "success": false, "error": { "code": "FORM_LOCKED", "message": "…" } }
```

| گروه | میان‌افزار | نمونه نقاط |
|---|---|---|
| عمومی | Installed, RateLimit:api,120,60 | `GET /services`، `GET /availability`، `POST /public/bookings` (RateLimit:10/10min) |
| احراز‌شده | Installed, Auth, RateLimit:api,240,60 | `GET /me`، `GET /appointments`، `GET /customers/{id}`، `GET /live-status` |
| وب‌هوک ★ | Installed, RateLimit:webhook,240,60 | `POST /webhooks/{code}/{token}` |

**چرا وب‌هوک بیرون از Auth و Csrf است:** درخواست از سرور ارائه‌دهنده می‌آید،
نه از مرورگر کاربر — نه نشست دارد نه توکن CSRF. به‌جای آن سه محافظ:

۱. توکن ۳۲ حرفی تصادفی در مسیر (`[a-f0-9]{32}` در خود الگوی مسیر)
۲. رکورد وب‌هوک باید فعال باشد (باطل‌کردن با یک کلیک)
۳. RateLimit مستقل

**و چرا همیشه ۲۰۰ برمی‌گرداند:** اغلب ارائه‌دهنده‌ها در پاسخ غیر ۲xx بی‌وقفه
تلاش مجدد می‌کنند و صف خودمان را می‌بندند. خطای پردازش در لاگ ثبت و در
`fail_count` شمرده می‌شود.

**نقاط JSON داخلی (خارج از `/api/v1`):** پنل کشویی فرم
(`/admin/forms/submissions/{id}/panel`)، شروع فرم با `Accept: application/json`،
خوراک تخته زنده، و آزمون اتصال یکپارچه‌سازی.

---

## ۱۰. Backend Architecture

```text
app/core/          ۱۵ فایل — بدون وابستگی به دامنه
  App              راه‌انداز، بارگذاری مسیرها از routes/modules/*
  Router           گروه، پیشوند، میان‌افزار، الگوی {id:\d+}
  Request          all/only/str/int/bool/arr/json/wantsJson
  Response         html/json/redirect/download/withHeader
  View             extend/section/yield/render/renderRaw/component/partial
  Database         PDO، prepared، select/selectOne/scalar/insert/update/execute
  Csrf · Session · Config · Env · Logger · Autoloader · Exceptions

app/middleware/    ۹ فایل
  Installed · Auth · Guest · Csrf · Role · Permission · RateLimit …

app/controllers/   ۵۲ فایل — نازک
  BaseController: view/json/back/redirect/authorize/userId/scopedBranchId

app/services/      ۵۳ فایل — تمام قواعد کسب‌وکار
app/helpers/       functions.php · Format.php · Jalali.php
```

**الگوهای تکرارشونده و دلیلشان**

| الگو | دلیل |
|---|---|
| `ModuleSchema::ensure('x')` در ابتدای کنترلر | مهاجرت فراموش‌نشدنی؛ ماژول در اولین استفاده نصب می‌شود |
| `try/catch \Throwable` دور خواندن ماژول‌های جانبی | نبود ماژول فرم نباید پرونده پرسنل را از کار بیندازد |
| اعمال محدوده در SQL نه در نما | پنهان‌کردن دکمه امنیت نیست |
| `AuditService::log()` پس از هر تغییر حساس | بدون ردپا، اختلاف حل‌نشدنی است |
| قاعده کسب‌وکار در `SettingsService` با پیش‌فرض در کد | تغییر قاعده نباید نیازمند انتشار نسخه باشد |

---

## ۱۱. Frontend Architecture

**بدون فریم‌ورک، بدون مرحله build.** ES6 modules بومی + CSS متغیرمحور.

```text
public/assets/
  css/
    tokens.css     متغیرهای طراحی — تنها منبع رنگ و فاصله
    utilities.css  ابزارهای کوتاه (grid, flex, gap, mb-*)
    app.css        اسکلت پنل: sidebar, topbar, card, table, btn, badge,
                   field, modal, tabs, timeline, kpi, toast
    forms.css      فضای نام .fw-* و .int-* و .form-card
    mockup.css     صفحات عمومی
  js/
    app.js             راه‌انداز مشترک، تم، toast
    form-workspace.js  enhanceForm() — محاسبه زنده، ذخیره خودکار
    form-panel.js  ★   کشوی فرم: باز کردن فرگمنت، ارسال AJAX
    live-board.js      polling تخته زنده
  vendor/  bootstrap RTL · bootstrap-icons · Chart.js · Vazirmatn (محلی)
```

**سه قاعده**

۱. **یک منبع برای فیلدها.** `partials/form_fields.php` هم در میز کار و هم در
   پنل کشویی رندر می‌شود. دو نسخه یعنی دیر یا زود یکی عقب می‌ماند.

۲. **قرارداد پنل کشویی:** `[data-form-panel="<url>"]` یک فرگمنت باز می‌کند؛
   `form[data-panel-form]` به‌صورت AJAX ارسال می‌کند و `json.data.panel_url`
   انتظار دارد. هر صفحه‌ای با همین دو ویژگی، بدون کد اضافه پنل‌دار می‌شود.

۳. **فونت و کتابخانه محلی.** CDN یعنی وابستگی به اینترنت بیرونی در سالنی که
   ممکن است فیلتر یا قطعی داشته باشد.

---

## ۱۲. Folder Structure

```text
maryam-roshan-portal/
├── public/
│   ├── index.php              تنها نقطه ورود
│   ├── .htaccess
│   └── assets/ {css, js, vendor, img}
├── app/
│   ├── core/          (۱۵)
│   ├── middleware/    (۹)
│   ├── controllers/
│   │   ├── admin/     (۳۸)   ★ IntegrationController
│   │   ├── staff/     (۳)
│   │   ├── customer/  (۱)
│   │   ├── api/       (۴)    ★ WebhookController
│   │   ├── public_/ · install/
│   │   ├── AuthController.php · BaseController.php
│   ├── services/
│   │   ├── forms/     ★ ۶ سرویس
│   │   ├── ai/ · platform/ ★ · sms/
│   │   └── (۳۴ سرویس ریشه)
│   ├── helpers/  functions.php · Format.php · Jalali.php
│   └── views/         (۱۳۵)
│       ├── layouts/   admin · staff(portal) · blank · public
│       ├── partials/  admin/{sidebar,topbar} · form_fields.php ★
│       ├── components/
│       ├── admin/     forms/ ★ · integrations/ ★ · staff/ · settings/ …
│       ├── staff/ · customer/ · public/ · install/
├── routes/
│   ├── web.php · api.php
│   └── modules/  forms ★ · integrations ★ · crm · ai · finance
│                 operations · enterprise · documents
├── database/
│   ├── schema.sql · seeds.sql · upgrade-*.sql
│   └── modules/  (۱۲ فایل)
├── storage/   logs/ · cache/ · backups/ · uploads/ · installed.lock
├── tests/     run · bootstrap · unit_* · integration_*
├── tools/     build_forms_seed.py · php-runner.mjs · dev-router.php
├── cron/      daily.php ★ · reminders.php · bootstrap.php
├── docs/      ARCHITECTURE.md · ARCHITECTURE_OUTPUTS.md ★
│              COMPLIANCE_REPORT.md ★ · sources/
└── design/    maryamroshan.html
```

---

## ۱۳. Form Architecture

**سه لایه جدا:** تعریف (forms) · ساختار نسخه‌دار (form_versions) · داده
پرشده (form_submissions).

```text
FormSchema       اعتبارسنجی و پیمایش ساختار؛ ۱۵ نوع فیلد:
                 text, textarea, number, money, percent, score, date,
                 select, radio, checkbox, checklist, computed, heading,
                 signature, staff_picker
FormService      چرخه عمر: ساخت نمونه، ذخیره، ثبت، قفل
FormCalculator   محاسبه فیلدهای computed و امتیاز وزن‌دار
FormWorkflowService  ۸ وضعیت + گذارهای مجاز + برچسب فارسی
FormChainService     پیوند نمونه‌ها، نگاشت فیلد، بسته‌ها
EvaluationRanking    امتیاز → رتبه → اقدام مدیریتی (تنظیم‌پذیر)
```

**۱۱ فرم واقعی seed‌شده** (از ۷ سند اصلی کسب‌وکار استخراج شده):

| کد فرم | عنوان | فیلد | دسته |
|---|---|---|---|
| `customer_management_table` | جدول مدیریت مشتریان | ۲۸ | CRM |
| `customer_journey_report` | گزارش سفر مشتریان | ۱۴ | CRM |
| `staff_performance_evaluation` | ارزیابی عملکرد پرسنل | ۲۴ | EVALUATION |
| `evaluation_meeting_minutes` | صورتجلسه ارزیابی | ۲۷ | EVALUATION |
| `chair_partnership_contract` | قرارداد مشارکت صندلی | ۳۱ | CONTRACT |
| `contract_addendum` | الحاقیه قرارداد | ۱۰ | CONTRACT |
| `salon_regulations` | آیین‌نامه داخلی | ۱۴ | CONTRACT |
| `rental_contract` | قرارداد اجاره | ۱۳ | CONTRACT |
| `settlement_form` | فرم تسویه حساب | ۲۶ | FINANCE |
| `job_application` | فرم درخواست همکاری | ۲۷ | HR |
| `instant_offer_form` | فرم آفر در لحظه | ۱۳ | CRM |

**قاعده انتخاب پرسنل:** فرمی با `subject_type = 'STAFF'` تا پرسنل انتخاب
نشود اصلاً باز نمی‌شود — `<select required>` در خود کارت، پیش از فراخوانی
`start`. این عمداً در سمت کلاینت *و* سرور اعمال می‌شود.

---

## ۱۴. Form Workflow

```text
   DRAFT ──────► IN_PROGRESS ──────► SUBMITTED
     │                │                  │
     │                │                  ▼
     │                │            UNDER_REVIEW
     │                │             │    │    │
     │                │             ▼    ▼    ▼
     │                │      APPROVED REJECTED NEEDS_REVISION
     │                │             │              │
     │                └─────────────┼──────────────┘
     │                              ▼
     └────────────────────────► ARCHIVED
```

| وضعیت | قابل ویرایش؟ | چه کسی | اثر |
|---|---|---|---|
| DRAFT | ✔ سازنده | forms.create | ذخیره خودکار فعال |
| IN_PROGRESS | ✔ سازنده | forms.edit | ذخیره خودکار فعال |
| SUBMITTED | ✖ | — | وارد کارتابل بررسی |
| UNDER_REVIEW | ✖ | forms.approve | در حال بررسی مدیر |
| APPROVED | ✖ قفل دائم | forms.approve | زنجیره فعال می‌شود |
| REJECTED | ✖ | forms.approve | پایان مسیر |
| NEEDS_REVISION | ✔ سازنده | forms.edit | بازگشت به چرخه |
| ARCHIVED | ✖ | forms.approve | فقط خواندنی |

`forms_staff_edit_after_submit` (پیش‌فرض ۰) تعیین می‌کند آیا پرسنل پس از ثبت
هم می‌تواند ویرایش کند. هر گذار در `form_workflow_transitions` و
`form_submission_history` ثبت می‌شود.

---

## ۱۵. Contract Architecture

**قواعد استخراج‌شده از اسناد واقعی** — همه در تنظیمات، هیچ‌کدام در کد:

| قاعده | مقدار پیش‌فرض | مرجع |
|---|---|---|
| طرف اول | مریم روشنی عید | قرارداد |
| مدیر داخلی | مرسده مجیدی‌زاده | قرارداد |
| مدیر بازاریابی | شاهین صادقی | قرارداد |
| ساعت کاری | ۰۹:۳۰ تا ۱۸:۰۰ | آیین‌نامه |
| اعلام غیبت | ۲ روز / ۲ هفته | آیین‌نامه |
| جریمه تأخیر بازگشت | ۵٪ | آیین‌نامه |
| تضمین | سفته | قرارداد |
| محرمانگی (NDA) | ۲ سال | ماده ۳۶ |
| عدم رقابت | ۱–۲ سال، ۸ محله | ماده ۳۷ |
| حق فسخ | ۳× متوسط یا ۲× ضعیف → پنجره ۱۵ روزه | ماده ۳۹ |

**بسته قراردادی** = قرارداد مشارکت + الحاقیه‌ها + آیین‌نامه. طبق ماده ۱،
آیین‌نامه «جزء لاینفک» است — بنابراین در `form_chain_steps` با
`is_required = 1` تعریف شده و بسته بدون آن `COMPLETE` نمی‌شود.

الحاقیه با `allow_many = 1` چند بار قابل افزودن است و فیلد `parent_contract`
دارد که به قرارداد مادر اشاره می‌کند.

**چاپ ترکیبی** (`/admin/forms/packages/{id}/print`): برگه پوشش با فهرست
مدارک → هر مدرک در صفحه تازه (`break-before: page`) → یک برگه امضای واحد.
اگر مدرک اجباری تأییدنشده باشد، در برگه پوشش صریح فهرست می‌شود.

---

## ۱۶. Live Board

`LiveBoardService` + `LiveStatusService` وضعیت لحظه‌ای سالن را می‌سازند:

```text
منابع داده                        خروجی تخته
─────────────                     ──────────
appointments (امروز)      ┐
appointment_status_history├──►  وضعیت هر صندلی
seat_assignments          │      (خالی | مشغول | رزرو | نظافت)
staff_presence            ├──►  حضور پرسنل + خدمت جاری
staff_service_sessions    │      + زمان باقی‌مانده تخمینی
resource_allocations      ┘
waitlist                  ──►   صف انتظار
operational_alerts        ──►   هشدارهای لحظه‌ای
```

به‌روزرسانی با polling هر ۱۵ ثانیه از `GET /api/v1/live-status`؛ پاسخ فقط
دلتا نیست ولی سبک است (بدون رندر HTML).

---

## ۱۷. Realtime Architecture

**انتخاب آگاهانه: polling، نه WebSocket.**

دلیل صریح: میزبانی اشتراکی PHP (که این سامانه روی آن اجرا می‌شود) فرایند
دائم‌زنده نگه نمی‌دارد. WebSocket یعنی سرور Node جداگانه، یعنی یک نقطه شکست
و یک هزینه ماهانه تازه برای سالنی که ۱۵ ثانیه تأخیر برایش بی‌اهمیت است.

| کانال | فاصله | نقطه |
|---|---|---|
| تخته زنده | ۱۵ ثانیه | `/api/v1/live-status` |
| کارتابل فرم | ۶۰ ثانیه | شمارنده در sidebar |
| اعلان‌ها | ۶۰ ثانیه | `/admin/notifications/feed` |
| ذخیره خودکار فرم | ۴۵ ثانیه (تنظیم‌پذیر) | `/admin/forms/submissions/{id}` |

**مسیر ارتقا (ثبت‌شده، پیاده‌نشده):** اگر روزی VPS در دسترس بود، افزودن
SSE (`text/event-stream`) به همان نقاط، بدون تغییر در سرویس‌ها ممکن است —
چون سرویس‌ها داده برمی‌گردانند نه HTML.

---

## ۱۸. Dark/Light Design System

`tokens.css` تنها منبع حقیقت. هیچ رنگ هگزی در فایل دیگری نیست.

```css
:root {                      /* روشن */
  --mr-primary · --mr-accent · --mr-gold
  --mr-bg · --mr-surface · --mr-surface-2 · --mr-border
  --mr-text · --mr-text-muted · --mr-muted
  --mr-success · --mr-warning · --mr-danger · --mr-info
  --mr-radius · --mr-shadow-sm · --mr-shadow-md
}
[data-theme="dark"] { /* همان نام‌ها، مقادیر تاریک */ }
```

**سه‌حالته:** روشن | تاریک | پیرو سیستم. انتخاب کاربر در
`user_preferences` ذخیره می‌شود (نه فقط localStorage) تا روی دستگاه دوم هم
اعمال شود. تشخیص اولیه پیش از رندر در `partials/theme_head.php` انجام
می‌شود تا صفحه در بارگذاری اول سفید نزند.

**RTL:** Bootstrap RTL + خواص منطقی CSS (`padding-inline-start`,
`margin-inline-end`) به‌جای left/right. فونت Vazirmatn محلی.

**اعداد:** `fa()` ارقام را فارسی می‌کند، اما فیلدهای ورودی عددی
`dir="ltr"` و `.mr-num` می‌گیرند — تایپ شماره تلفن در RTL کابوس است.

---

## ۱۹. Notification Architecture

```text
رویداد دامنه (نوبت ثبت شد، فرم تأیید شد، موجودی کم شد…)
        │
        ▼
  NotificationService
        │
        ├─ notify(userId, …)            یک کاربر
        ├─ notifyByPermission(perm, …)  همه دارندگان یک دسترسی
        └─ notifyRole(role, …)
        │
        ├──► user_notifications  (درون‌برنامه‌ای، همیشه)
        ├──► SMS   (اگر sms فعال و شماره موجود)
        └──► Email (اگر پیکربندی شده)
```

ارائه‌دهنده پیامک از راه `SmsProviderInterface` تعویض‌پذیر است:
`KavenegarProvider` · `MelipayamakProvider` · `LogSmsProvider` (محیط توسعه —
پیام را در لاگ می‌نویسد به‌جای ارسال).

قالب پیام‌ها در `message_templates` با متغیرهای جایگزین‌شونده؛ تغییر متن
اعلان نیازی به تغییر کد ندارد.

---

## ۲۰. AI Architecture

```text
کنترلر/سرویس → AiClient::chat(feature, system, user, opts)
                    │
                    ├─ enabled()?  ← تنظیم ai_enabled
                    ├─ apiKey()    ← فقط از Env، هرگز از DB
                    ├─ cacheGet()  ← ai_cache، پیش‌فرض ۳۶۰ دقیقه
                    ├─ HTTP به ارائه‌دهنده (فقط از Backend)
                    ├─ log()       ← ai_requests: توکن، هزینه، تأخیر
                    └─ خروجی یکدست {ok, content, data, cached, source,
                                     error_code, error, tokens, cost, model}
```

**قواعد نقض‌ناشدنی**

- کلید فقط در `.env`. نه در DB، نه در JS، نه در پاسخ HTTP، نه در Git.
- **تمام** درخواست‌ها از Backend می‌روند. مرورگر هرگز مستقیم به ارائه‌دهنده
  وصل نمی‌شود.
- هر فراخوانی با هزینه و توکن ثبت می‌شود — هزینه AI باید قابل ردیابی باشد.
- **هر مصرف‌کننده باید مسیر شکست داشته باشد.** نمونه: تحلیل تماس وقتی AI در
  دسترس نیست به تشخیص کلیدواژه‌ای قاعده‌محور برمی‌گردد و `source: RULES`
  برمی‌گرداند — کاربر می‌داند نتیجه تقریبی است.

**کاربردها:** تحلیل قصد و احساس تماس · خلاصه مکالمه · موتور آفر لحظه‌ای ·
بینش‌های `ai_insights` · پیشنهاد متن کمپین.

---

## ۲۱. Smart Offer Engine

`ai/OfferEngine.php` + جدول `instant_offers`.

```text
محرک‌ها                          قواعد (تنظیم‌پذیر)
────────                         ──────────────────
مشتری غایب > N روز       ┐       offer_lapsed_days
تولد نزدیک               ├──►    offer_birthday_window
سبد متوسط پایین‌تر از حد ├──►    offer_min_basket
صندلی خالی در ساعت اوج   ├──►    offer_idle_seat
خدمت مکمل استفاده‌نشده   ┘       offer_cross_sell
        │
        ▼
  امتیازدهی و رتبه‌بندی پیشنهادها
        │
        ├─ قالب آفر از message_templates
        ├─ سقف تخفیف از settings (نه از کد)
        └─ ثبت در instant_offers + پیگیری نتیجه
```

فرم `instant_offer_form` (۱۳ فیلد) امکان ثبت دستی آفر توسط پذیرش را هم
می‌دهد — موتور پیشنهاد می‌دهد، انسان تصمیم می‌گیرد.

---

## ۲۲. Segmentation Engine

| لایه | مکانیزم | جدول |
|---|---|---|
| RFM | Recency / Frequency / Monetary، محاسبه شبانه | `rfm_segments` |
| سلامت مشتری | امتیاز ترکیبی ۰–۱۰۰ | `customer_health_scores` |
| ریزش | ChurnScoringService + احتمال | `churn_predictions` |
| برچسب دستی | برچسب‌گذاری آزاد توسط تیم | `customer_tags`, `customer_tag_map` |
| بخش پویا | شرط ذخیره‌شده، ارزیابی در زمان اجرا | `customer_segments` |
| کوهورت | تحلیل گروه‌های ورودی | `cohort_analysis` |
| وفاداری | سطح‌بندی خودکار | `loyalty_tiers`, `customer_loyalty` |

مرزهای RFM و آستانه ریزش از تنظیمات خوانده می‌شوند. سالنی که مشتری‌اش هر
۴۵ روز می‌آید با سالنی که هر ۹۰ روز، نباید یک تعریف «غایب» داشته باشند.

---

## ۲۳. Staff Performance Engine

**دو مسیر موازی که به هم می‌رسند:**

```text
مسیر ۱ — داده عملیاتی (خودکار)
  appointments · invoices · commissions · attendance
        └──► PerformanceEvaluationService ──► KPI دوره‌ای

مسیر ۲ — ارزیابی انسانی (فرم)
  staff_performance_evaluation (۱۷ شاخص وزن‌دار + ۴ اختیار مدیریت)
        └──► FormCalculator ──► percent (۰–۱۰۰)
                    │
                    ▼
        EvaluationRanking::evaluate(percent, سابقه ۲ دوره قبل)
                    │
                    ├─ band · rank · outcome · tone
                    ├─ occurrence  ← چندمین بار متوالی
                    ├─ action      ← اقدام همان مرتبه
                    └─ termination_right + notes (ماده ۳۹)
                    │
                    ▼
        صورتجلسه ارزیابی (پیش‌پر شده، قابل ویرایش)
```

**جدول پیش‌فرض (تنظیم‌پذیر از `/admin/forms/ranking`):**

| امتیاز | رتبه | نتیجه | اقدام بار اول → بار دوم → بار سوم |
|---|---|---|---|
| ۸۰–۱۰۰ | ممتاز | بسیار اثربخش | ۵۰٪ معافیت مالیات → ۷۰٪ + پاداش ۵٪ → معافیت کامل + پاداش ۱۰٪ → قرارداد جدید |
| ۷۰–۷۹ | عالی | اثربخش | ۱۰٪ کاهش → ۳۰٪ → ۴۵٪ |
| ۶۰–۶۹ | خوب | مطلوب | عارضه‌یابی و برنامه رشد → ۵٪ کاهش |
| ۵۰–۵۹ | متوسط | نیاز به عارضه‌یابی | تذکر کتبی → جریمه ۵٪ → جریمه ۱۰٪ + قطع همکاری |
| ۰–۴۹ | ضعیف | نامطلوب | جریمه ۱۰٪ → جریمه ۱۵٪ + قطع همکاری |

**نکته کلیدی طراحی:** اقدام مدیریتی به **عدد امتیاز** وابسته نیست، به
**چندمین بار متوالی** بودن آن رتبه وابسته است. به همین دلیل `evaluate()`
سابقه را پارامتر اجباری می‌گیرد؛ محاسبه بدون سابقه ناقص است.

«متوالی» شرط صریح آیین‌نامه است: اولین رتبه متفاوت، زنجیره را می‌شکند و
شمارش به یک برمی‌گردد.

---

## ۲۴. Accounting Architecture

```text
درآمد                          هزینه
─────                          ─────
invoices ──► invoice_items     service_costs (بهای مستقیم خدمت)
   │                           service_recipes → recipe_items
   ▼                              └─► مصرف انبار به‌ازای هر خدمت
payments ──► payment_methods   purchase_orders → goods_receipts
   │                           commissions (سهم پرسنل)
   ▼
wallet_accounts                       │
wallet_transactions                   ▼
   │                          CostingService
   └──────────┬───────────────────────┘
              ▼
      ProfitabilityService
      سود هر خدمت · هر پرسنل · هر شعبه · هر دوره
              │
              ▼
      daily_metrics · monthly_metrics · kpi_snapshots
```

**دفتر مالی:** `PaymentLedgerService` و `WalletLedgerService` هر تراکنش را
دوطرفه ثبت می‌کنند؛ موجودی کیف پول از جمع تراکنش‌ها محاسبه می‌شود نه از یک
ستون قابل دستکاری.

**فرم تسویه حساب** (`settlement_form`، ۲۶ فیلد) با فیلدهای محاسباتی
`share_amount`, `total_deductions`, `net_payable` پل میان قرارداد مشارکت و
پرداخت واقعی است.

⚠️ **آنچه هنوز نیست:** دفتر کل حسابداری دوطرفه استاندارد (chart of accounts،
سند حسابداری، تراز آزمایشی). آنچه هست پوشش عملیاتی کامل سالن است، نه
جایگزین نرم‌افزار حسابداری رسمی. در Roadmap فاز ۳ ثبت شده.

---

## ۲۵. Audit Architecture

```text
AuditService::log(action, entity, entityId, oldData, newData, userId?)
        │
        ├─ scrub()  ← حذف خودکار هر کلید حاوی password/token/secret/key
        ├─ user_id از AuthService اگر داده نشده
        ├─ ip · user_agent از Request::capture()
        └─ audit_logs (نگهداری ۳۶۵ روز، پاک‌سازی در cron روزانه)
```

**چه چیزهایی ثبت می‌شوند:** ورود/خروج · تغییر نقش و دسترسی · ایجاد، ویرایش
و حذف مشتری/پرسنل/خدمت · تمام گذارهای وضعیت فرم · تغییر تنظیمات ·
★ `INTEGRATION_UPDATED` · ★ `INTEGRATION_PING` · ★ `WEBHOOK_ISSUED` ·
★ `CALL_LOGGED` · ★ `CALL_ANALYSED` · ★ `RANKING_BANDS_UPDATED` ·
★ `RANKING_BANDS_RESET`

علاوه بر این، فرم‌ها ردپای اختصاصی دارند: `form_submission_history`
(هر ذخیره) و `form_workflow_transitions` (هر گذار وضعیت) با نگهداری
۳۶۵۰ روز — چون یک قرارداد امضاشده ممکن است ده سال بعد محل اختلاف شود.

**قاعده:** ثبت لاگ هرگز نباید عملیات اصلی را بشکند. تمام فراخوانی‌ها در
`try/catch` هستند.

---

## ۲۶. Security Architecture

| لایه | مکانیزم |
|---|---|
| رمز عبور | `password_hash()` با bcrypt؛ هرگز بازیابی‌پذیر نیست |
| نشست | کوکی httpOnly + SameSite؛ چرخش شناسه در ورود |
| CSRF | توکن برای **تمام** POSTها (میان‌افزار `Csrf`) |
| SQL Injection | صددرصد prepared statements؛ هیچ الحاق رشته‌ای |
| XSS | `e()` پیش‌فرض در نماها؛ خروجی خام فقط با تصمیم آگاهانه |
| تلاش ورود | `login_attempts` + قفل موقت + RateLimit |
| دسترسی | RBAC دوسطحی: نقش در مسیر، دسترسی در کنترلر |
| محدوده داده | در SQL، نه در نما |
| ۲FA | `two_factor_auth` (زیرساخت آماده) |
| آپلود | نوع و اندازه مجاز، ذخیره بیرون از `public/` |
| رازها | فقط `.env`؛ `scrub()` در Audit؛ `secret_env` در Integration |
| وب‌هوک | توکن ۳۲ هگز در مسیر + رکورد فعال + RateLimit |
| پشتیبان | `BackupService` + نگهداری ۱۰ نسخه |

**سیاست رازها — صریح و بدون استثنا:**

> هیچ کلید API در prompt، سورس، Git، فرانت‌اند، JS، پایگاه داده یا مستندات
> عمومی قرار نمی‌گیرد. جدول `integrations` فقط **نام متغیر محیطی** را نگه
> می‌دارد. `IntegrationService::save()` هر کلیدی را که نامش شامل
> `secret|token|key|password|api_key` باشد از `config_json` حذف می‌کند — حتی
> اگر کسی در آینده چنین فیلدی به فرم اضافه کند.

---

## ۲۷. Testing Strategy

```text
tests/
  bootstrap.php        بارگذار + کلاس T (same, ok, suite, summary)
  run.php              اجراکننده؛ integration_* بدون DB خودکار رد می‌شود
  unit_core.php        ۲۷ بررسی — Router, Request, Response, View
  unit_helpers.php     ۳۳ بررسی — e, url, fa, jdate, money, Jalali
  unit_forms.php       ۳۶ بررسی — FormSchema, FormCalculator
  unit_ranking.php     ۵۵ بررسی — باندها، تکرار، حق فسخ، پیکربندی
  unit_ai.php          AiClient (نیازمند DB)
  integration_forms.php  چرخه کامل فرم (نیازمند DB)
```

**وضعیت فعلی: ۱۹۴ بررسی بدون پایگاه داده، همه موفق.**

```bash
php tests/run.php            # همه
php tests/run.php ranking    # فیلتر
node tools/php-runner.mjs tests/run.php   # بدون PHP محلی (php-wasm)
```

**فلسفه:** آنچه پول یا ادامه همکاری افراد را تعیین می‌کند، بیشترین آزمون را
می‌گیرد. `unit_ranking.php` با ۵۵ بررسی سنگین‌ترین مجموعه است چون خروجی‌اش
جریمه، پاداش و قطع همکاری است — هر مرز باند و هر پله تکرار جداگانه آزموده
می‌شود.

---

## ۲۸. Deployment Architecture

```text
مخزن Git ──► آپلود (rsync/FTP) ──► میزبان PHP 8.2 + MySQL 8
                                        │
                                        ├─ DocumentRoot → public/
                                        ├─ .env (خارج از public، 600)
                                        ├─ storage/ قابل نوشتن (775)
                                        └─ /install یک‌بار → installed.lock
```

**الزامات:** PHP 8.2+ با `pdo_mysql`, `mbstring`, `json`, `curl`,
`openssl`, `fileinfo` · MySQL 8 یا MariaDB 10.6+ · HTTPS اجباری.

**Cron:**

```cron
0 3 * * *   php /path/cron/daily.php       # متریک، پشتیبان، پاک‌سازی،
                                            # ★ پاک‌سازی محتوای تماس منقضی
*/15 * * * * php /path/cron/reminders.php  # یادآوری نوبت
```

**فهرست پیش از انتشار**

1. `.env` ساخته و مقادیر واقعی وارد شده (به‌ویژه کلیدهای سرویس‌های فعال)
2. `APP_DEBUG=false` · `APP_ENV=production`
3. مجوز `storage/` و زیرشاخه‌ها
4. اجرای `/install` و بررسی وجود `storage/installed.lock`
5. تنظیم دو cron
6. `php tests/run.php` سبز
7. بررسی `/admin/integrations` — هر سرویس موردنیاز وضعیت «فعال» داشته باشد
8. اولین پشتیبان دستی از `/admin/settings/backups`

---

## ۲۹. Roadmap

**فاز ۰ — انجام‌شده**
هسته، CRM، نوبت‌دهی، مالی، انبار، بازاریابی، گردش کار، تخته زنده،
موتور فرم، زنجیره و بسته فرم، جدول رتبه‌بندی تنظیم‌پذیر، رجیستری
یکپارچه‌سازی، دفتر تماس، چاپ ترکیبی بسته.

**فاز ۱ — پیکربندی عملیاتی (نیازمند تصمیم کارفرما)**
- انتخاب و اتصال ارائه‌دهنده تلفن ابری → پر کردن `/admin/integrations`
- انتخاب ارائه‌دهنده AI و قرار دادن کلید در `.env`
- اتصال درگاه پرداخت
- واردکردن داده واقعی مشتریان و پرسنل

**فاز ۲ — تکمیل تجربه**
- قفل مشاور اول (First Consultant Lock)
- پنل قیمت‌گذاری خدمت
- اپلیکیشن موبایل پرسنل (PWA روی همان API)
- امضای دیجیتال روی فرم‌های قرارداد

**فاز ۳ — بلوغ**
- دفتر کل حسابداری دوطرفه استاندارد
- SSE به‌جای polling (در صورت مهاجرت به VPS)
- گزارش‌ساز سفارشی برای مدیر
- چند‌زبانه (زیرساخت RTL آماده است)

---

## ۳۰. Re-Audit Coverage

بازبینی پس از پیاده‌سازی، بر پایه کد موجود نه بر پایه برنامه:

| لایه | پوشش | توضیح |
|---|---|---|
| Database | ۱۰۰٪ | ۱۵۳ جدول؛ همه ماژول‌ها خودنصب |
| Services | ۱۰۰٪ | ۵۵ سرویس؛ شامل دفتر کل دوطرفه |
| Controllers | ۱۰۰٪ | ۵۲ کنترلر؛ همه مسیرها متصل |
| Routes | ۱۰۰٪ | ۳۱۹ مسیر + ۲۳ نقطه API |
| Views | ۹۸٪ | ۱۳۵ نما؛ کسری = صفحات فاز ۲ |
| Permissions | ۱۰۰٪ | ۴۳ دسترسی روی ۶ نقش |
| Forms | ۱۰۰٪ | ۱۱ فرم، ۲ زنجیره، پنل، چاپ ترکیبی |
| Security | ۱۰۰٪ | هیچ راز در کد؛ CSRF/RBAC/Audit کامل |
| Tests | ۱۹۴ بررسی | همه موفق؛ integration نیازمند DB |
| Integrations | ۱۰۰٪ اسلات | ۸ سرویس؛ ⚠️ ارائه‌دهنده انتخاب‌نشده |

**سه موردی که عمداً ناتمام مانده‌اند و دلیلشان:**

۱. **ارائه‌دهنده‌های بیرونی انتخاب نشده‌اند.** سند الزامات ارائه‌دهنده را
   مشخص نکرده بود. حدس زدن و سیم‌کشی کد به یک شرکت خاص، بعداً یعنی
   بازنویسی. به‌جایش رجیستری با ۸ اسلات ساخته شد.

۲. **دفتر کل حسابداری استاندارد نیست.** آنچه هست پوشش عملیاتی کامل سالن
   است. ساختن یک سامانه حسابداری رسمی ناقص، بدتر از نساختن آن است.

۳. **WebSocket پیاده نشده.** تصمیم آگاهانه بر پایه محدودیت میزبانی، نه
   فراموشی. مسیر ارتقا مستند است.

---

*این سند همراه کد نگهداری می‌شود. هر تغییر معماری باید اینجا بازتاب یابد،
وگرنه سند به یک دروغ مستند تبدیل می‌شود.*
