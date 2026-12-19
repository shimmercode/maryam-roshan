# معماری «پورتال هوشمند مجموعه مریم روشن»

**نسخه سند:** 1.0 — 1405/06/30 (2026-09-21)
**پایه:** کد موجود `salon.izadishop.ir` (PHP 8.2، MVC اختصاصی، MySQL، بدون فریم‌ورک)
**تصمیم بنیادین:** تکامل (Evolution) نه بازنویسی (Rewrite). ۱۱۹ جدول، ۳۵ سرویس و ۳۴ کنترلر مدیریتی موجود حفظ و ماژول‌های غایب روی همان هسته افزوده می‌شوند.

---

## 0. ممیزی وضعیت موجود در برابر ۶۰ بند Master Prompt

| حوزه | وضعیت | اقدام |
|---|---|---|
| Auth / RBAC / Permission / Session / CSRF / RateLimit | ✅ موجود | گسترش Permission Matrix |
| Customer 360، وفاداری، سطح‌بندی، ریزش | ✅ موجود | افزودن Segmentation داینامیک |
| Booking Engine، Waitlist، منابع، تخته زنده | ✅ موجود | افزودن Smart Staff Selection |
| POS، فاکتور، پرداخت، کیف پول، پورسانت | ✅ موجود | Transaction Lock + Invoice Fix |
| انبار، رسپی، تأمین‌کننده، خرید | ✅ موجود | اتصال به سود خدمت |
| بازاریابی، کمپین، اتوماسیون، پیامک | ✅ موجود | Notification Engine قابل تنظیم |
| Workflow / تأییدیه (`wf_*`) | ✅ موجود | استفاده مجدد برای فرم‌ها |
| Design Tokens + Dark Mode متغیرها | ⚠️ ناقص | افزودن Theme Switcher سه‌حالته + ذخیره |
| **Forms Engine** (forms/versions/submissions) | ❌ غایب | **ساخت کامل** |
| **قراردادها، الحاقیه، آیین‌نامه، تسویه، درخواست همکاری** | ❌ غایب | **ساخت کامل** |
| **Smart Offer Engine** (offers/rules/logs) | ❌ غایب | **ساخت کامل** |
| **KPI / Score / Ranking / صورت‌جلسه** | ❌ غایب | **ساخت کامل** |
| **حسابداری و حسابرسی، هزینه، دارایی، CAPEX** | ❌ غایب | **ساخت کامل** |
| **تلفن ابری، Transcript، تحلیل تماس** | ❌ غایب | **ساخت کامل** |
| **مشاوره مشتری + First Consultant Lock** | ❌ غایب | **ساخت کامل** |
| **پنل قیمت‌گذاری خدمت (Pricing Panel)** | ❌ غایب | **ساخت کامل** |

---

## 1. System Architecture

```text
┌──────────────────────────────────────────────────────────────────┐
│  Presentation                                                    │
│  Admin Portal · Staff Portal (Mobile-First) · Customer Portal    │
│  Public Website · Live Board · Form Workspace                    │
│  Design Tokens → Light / Dark / System                           │
└───────────────┬──────────────────────────────────────────────────┘
                │ HTTP (server-rendered) + JSON (/api/v1, /admin/*/feed)
┌───────────────▼──────────────────────────────────────────────────┐
│  HTTP Layer — public/index.php → App → Router                    │
│  Middleware: Installed · Auth · Guest · Csrf · Role · Permission │
│              · RateLimit                                          │
└───────────────┬──────────────────────────────────────────────────┘
┌───────────────▼──────────────────────────────────────────────────┐
│  Controllers (thin)  — admin / staff / customer / api / public   │
└───────────────┬──────────────────────────────────────────────────┘
┌───────────────▼──────────────────────────────────────────────────┐
│  Domain Services (کل Business Rule اینجاست)                      │
│  Booking · Invoice · Payment · Commission · Loyalty · Churn      │
│  LiveBoard · Workflow · Inventory · Costing · Profitability      │
│  ★ OfferEngine ★ Segmentation ★ Kpi ★ Forms ★ Contract           │
│  ★ Accounting ★ Consultation ★ Pricing ★ Telephony ★ Ai          │
└───────────────┬──────────────────────────────────────────────────┘
┌───────────────▼──────────────────────────────────────────────────┐
│  Repositories + Core\Database (PDO, prepared, transactions)      │
└───────────────┬──────────────────────────────────────────────────┘
┌───────────────▼──────────────────────────────────────────────────┐
│  MySQL 8 / MariaDB 10.6  ·  storage/ (logs, cache, uploads)      │
│  Cron: reminders.php (۵ دقیقه‌ای) · daily.php (شبانه)            │
└──────────────────────────────────────────────────────────────────┘

Cross-Cutting: AuditService · SettingsService · NotificationService · Logger
```

**اصل حاکم:** هیچ Business Rule در View یا Controller نیست؛ هر عدد از `SettingsService::get()` می‌آید و هر تغییر حساس از `AuditService::log()` عبور می‌کند.

### چرا WebSocket نه (فعلاً)
میزبانی هدف، هاست اشتراکی cPanel است. Live Board با **Polling قابل تنظیم** (`ops_live_poll_seconds`) کار می‌کند و لایه انتقال پشت `LiveBoardService::snapshot()` مخفی است؛ روز مهاجرت به VPS فقط یک Adapter (SSE/WebSocket) جای Polling می‌نشیند، بدون تغییر منطق.

---

## 2. Module Map

```text
CORE            auth · rbac · settings · audit · notifications · files
CRM             customers · profiles · segments · levels · loyalty · churn
                surveys · reputation · tickets · ★consultations
BOOKING         calendar · appointments · waitlist · resources · rules
                ★smart-staff-selection
OPERATIONS      live-board · work-sessions · attendance · shifts · leaves
SALES           pos · checkout · ★pricing-panel · invoices · payments
                wallet · discounts · ★day-close + transaction-lock
HR              staff · services-map · commissions · ★kpi · ★scores
                ★ranking · performance-evaluations
FORMS           ★forms · ★versions · ★submissions · ★workflow
                ★contracts · ★addendums · ★regulations · ★settlements
                ★job-applications
FINANCE         ★accounting-entries · ★expenses · ★assets(CAPEX)
                ★profit-loss · ★reconciliation · costing · profitability
INVENTORY       products · stock · recipes · suppliers · procurement
MARKETING       campaigns · automations · templates · sms · ★offers
INTELLIGENCE    ★offer-engine · ★segmentation-engine · churn-scoring
                ★staff-analytics · ★ai-insights
TELEPHONY       ★calls · ★transcripts · ★call-analysis
REPORTS         dashboards · tables · charts · exports (CSV/Excel/PDF)

★ = افزوده این فاز
```

**قانون اتصال:** هیچ ماژول جزیره‌ای نیست. هر ماژول جدید حداقل یک FK به `customers`, `staff`, `appointments` یا `invoices` دارد و رویدادهایش در `audit_logs` می‌نشیند.

---

## 3. Sitemap و Navigation (Pillar / Cluster)

```text
داشبورد                         /admin
تخته وضعیت زنده                 /admin/live

مشتریان
 ├ مشتریان                      /admin/customers
 ├ Customer 360                 /admin/customers/{id}
 ├ ورود مشتری (Check-in)        /admin/checkin          ★
 ├ پیشنهادهای هوشمند            /admin/offers           ★
 ├ قوانین پیشنهاد               /admin/offers/rules     ★
 ├ سطح‌بندی و وفاداری           /admin/loyalty
 ├ دسته‌بندی رفتاری             /admin/segments         ★
 ├ مدیریت ریزش                  /admin/churn
 ├ مشاوره‌ها                    /admin/consultations    ★
 └ نظرسنجی / نظرات / تیکت       /admin/surveys · reputation · tickets

رزرو
 ├ تقویم · رزروها · لیست انتظار · منابع · موتور رزرو

پرسنل
 ├ پرسنل · شیفت · مرخصی · حضور و غیاب
 ├ عملکرد                       /admin/performance
 ├ شاخص‌ها (KPI)                /admin/kpi              ★
 ├ امتیازبندی                   /admin/scores           ★
 ├ رتبه‌بندی                    /admin/ranking          ★
 └ فرم‌های پرسنلی               /admin/forms?scope=staff

فروش و POS
 ├ Checkout · POS · فاکتورها · پرداخت‌ها · تراکنش‌ها
 └ بستن روز                     /admin/day-close        ★

مالی
 ├ درآمد · هزینه ★ · سود و زیان ★ · پورسانت
 ├ دارایی و CAPEX               /admin/assets           ★
 ├ مغایرت‌گیری                  /admin/reconciliation   ★
 └ حسابداری و حسابرسی           /admin/accounting       ★

فرم‌ها                           /admin/forms            ★
 ├ کارتابل من                   /admin/forms/inbox
 ├ ارزیابی · قراردادها · تسویه · درخواست همکاری
 └ Form Workspace               /admin/forms/{id}/workspace

بازاریابی · انبار و تأمین · گزارشات · تنظیمات

پرتال پرسنل (Mobile-First)      /staff
 ├ پنل کار · مشتریان من ★ · تراکنش‌های من ★ · پورسانت
 ├ مرخصی من · شیفت من · عملکرد من · فرم‌های من ★
پرتال مشتری                     /customer
```

---

## 4. Permission Matrix

نقش‌ها: `SUPER_ADMIN` · `ADMIN` · `BRANCH_MANAGER` · `RECEPTION` · `STAFF` · `CUSTOMER` · `TEST_ROLE`

| Permission | SA | ADMIN | BR.MGR | RECEP | STAFF |
|---|:--:|:--:|:--:|:--:|:--:|
| `customers.view / create / edit` | ✔ | ✔ | ✔ | ✔ | خودش |
| `appointments.*` | ✔ | ✔ | ✔ | ✔ | خودش |
| `pos.view` / `pos.manage` | ✔ | ✔ | ✔ | — | ✖ |
| `transactions.view` | ✔ | ✔ | ✔ | — | خودش |
| `transactions.edit` (روز جاری) | ✔ | ✔ | — | — | خودش |
| `transactions.unlock` (پس از بستن روز) | ✔ | ✔ | ✖ | ✖ | ✖ |
| `attendance.view` | ✔ | ✔ | ✔ | — | **فقط خودش** |
| `attendance.manage` | ✔ | ✔ | — | — | ✖ |
| `performance.view` | ✔ | ✔ | ✔ | — | **نتیجه نهایی خودش** |
| `performance.edit` | — | ✔ | — | — | ✖ |
| `performance.report` | ✔ | ✔ | ✔ | — | ✖ |
| `kpi.manage` | ✔ | ✔ | ✖ | ✖ | ✖ |
| `forms.view` | ✔ | ✔ | ✔ | — | فرم‌های خودش |
| `forms.create / edit` | ✔ | ✔ | — | — | پیش‌نویس خودش |
| `forms.approve` | ✔ | ✔ | — | — | ✖ |
| `contracts.view / manage` | ✔ | ✔ | ✖ | ✖ | قرارداد خودش (خواندن) |
| `accounting.view / manage` | ✔ | ✔ | — | ✖ | ✖ |
| `offers.view` | ✔ | ✔ | ✔ | ✔ | مشتریان خودش |
| `offers.manage` (قوانین) | ✔ | ✔ | ✖ | ✖ | ✖ |
| `calls.view` / `calls.analyze` | ✔ | ✔ | — | ✔ | ✖ |
| `pricing.override` (اضافه‌قیمت/تخفیف) | ✔ | ✔ | ✔ | — | تا سقف قابل تنظیم |
| `consultation.reassign` (شکستن First-Consultant Lock) | ✔ | ✔ | ✖ | ✖ | ✖ |
| `settings.manage` / `users.manage` | ✔ | ✔ | ✖ | ✖ | ✖ |

✔ کامل · — طبق Permission قابل واگذاری · ✖ ممنوع · «خودش» = Row-Level Scope

**دو لایه کنترل:**
1. **Permission** (چه کاری) — `role_permissions` + Override کاربر.
2. **Scope** (روی چه ردیفی) — `BaseController::scopedBranchId()` و `scopedStaffId()`؛ کوئری‌ها همیشه با شرط دامنه اجرا می‌شوند، نه فقط مخفی‌کردن دکمه در UI.

---

## 5. Database — ERD ماژول‌های جدید

```text
                     ┌─────────────┐        ┌────────────┐
                     │  customers  │        │   staff    │
                     └──┬───┬───┬──┘        └─┬──┬──┬──┬─┘
                        │   │   │             │  │  │  │
        ┌───────────────┘   │   └──────────┐  │  │  │  └──────────────┐
        ▼                   ▼              ▼  ▼  │  │                 ▼
┌───────────────┐  ┌────────────────┐  ┌──────────────┐      ┌────────────────┐
│ cust_segment_ │  │ offer_          │  │consultations │      │ staff_kpis     │
│ assignments   │  │ suggestions     │  │(First-Cons.  │      │ (تعریف شاخص)   │
└───────┬───────┘  └───┬────────┬────┘  │  Lock)       │      └───────┬────────┘
        │              │        │       └──────────────┘              │
┌───────▼───────┐  ┌───▼────┐ ┌─▼──────────┐              ┌───────────▼────────┐
│cust_segments  │  │offer_  │ │offer_logs  │              │ staff_kpi_scores   │
│(قوانین JSON)  │  │rules   │ │(نمایش/قبول│              │ (امتیاز هر دوره)   │
└───────────────┘  └────────┘ │ /رد)      │              └───────────┬────────┘
                              └───────────┘                          │
                                                          ┌──────────▼─────────┐
┌──────────┐   1..n   ┌───────────────┐                   │ staff_rankings     │
│  forms   ├─────────►│ form_versions │                   └──────────┬─────────┘
│(تعریف)   │          │ (schema JSON) │                              │
└────┬─────┘          └───────┬───────┘              ┌───────────────▼────────┐
     │                        │                      │ evaluation_meetings    │
     │ 1..n                   │                      │ (صورت‌جلسه)            │
┌────▼────────────────┐       │                      └────────────────────────┘
│ form_submissions    │◄──────┘
│ staff_id, customer_ │
│ id, data JSON,      │──┐
│ status, version_id  │  │ 1..n
└────┬────────────────┘  └────►┌──────────────────┐
     │                         │form_submission_  │
     │ 1..1 (نوع قراردادی)     │history (Audit)   │
     ▼                         └──────────────────┘
┌──────────────┐  1..n  ┌────────────────────┐
│  contracts   ├───────►│contract_addendums  │
│(Package)     ├───────►│contract_regulations│
└──────┬───────┘        └────────────────────┘
       │ 1..1
       ▼
┌──────────────┐        ┌────────────────────┐
│ settlements  │        │ job_applications   │──► staff (پس از استخدام)
└──────────────┘        └────────────────────┘

┌──────────────┐ 1..n ┌──────────────────┐ n..1 ┌─────────────┐
│ acc_accounts ├─────►│ acc_entries      │◄─────┤ acc_periods │
│ (کدینگ)      │      │ (دفتر روزنامه)   │      └─────────────┘
└──────────────┘      └───┬──────────┬───┘
                          │          │  polymorphic ref
        ┌─────────────────┘          └────────────┐
        ▼                                         ▼
┌────────────────┐   ┌──────────────┐   ┌──────────────────┐
│ acc_expenses   │   │ acc_assets   │   │ invoices/payments│
│(جاری/متغیر)    │   │(CAPEX+استهلاک)│  │ (موجود)          │
└────────────────┘   └──────────────┘   └──────────────────┘
                     ┌────────────────────┐
                     │ acc_reconciliations│──► payments (مغایرت)
                     └────────────────────┘

┌─────────┐ 1..1 ┌──────────────────┐ 1..1 ┌─────────────────┐
│  calls  ├─────►│ call_transcripts │─────►│ call_analysis   │
└────┬────┘      └──────────────────┘      │ intent, sentiment│
     │ nullable FK → customers, appointments└─────────────────┘
```

### قواعد Database (بند ۴۸)
- کلید اصلی: `BIGINT UNSIGNED AUTO_INCREMENT`؛ شناسه عمومی/قابل‌اشتراک: ستون `public_uid CHAR(26)` (ULID).
- ستون‌های استاندارد: `created_at`, `updated_at`, `created_by`, `updated_by`.
- `deleted_at` **فقط** برای موجودیت‌هایی که حذفشان از نظر کسب‌وکار قابل بازگشت است (مشتری، خدمت، فرم). رکورد مالی هرگز حذف نرم نمی‌شود — ابطال (`VOID`) می‌شود.
- Index روی هر FK، هر ستون فیلتر پرکاربرد (`status`, `*_date`, `branch_id`) و ایندکس مرکب برای کوئری‌های تخته زنده.
- Constraint: یکتایی `invoice_number`، `request_number`، `(form_id, version)`، `(staff_id, kpi_id, period_id)`.
- تاریخ‌ها **میلادی** ذخیره و **شمسی** نمایش داده می‌شوند (`Jalali` helper).

---

## 6. User Flows کلیدی

**A. ورود مشتری تا پیشنهاد هوشمند**
```text
پذیرش شماره موبایل را وارد می‌کند
  → CustomerLookup (موجود؟ بله/خیر → ثبت سریع)
  → OfferEngineService::suggest(customerId)
      ورودی: آخرین مراجعه، RFM، خدمات استفاده‌نشده، سطح، ریسک ریزش، رزرو امروز
      قوانین فعال offer_rules (اولویت‌دار) اجرا → حداکثر N پیشنهاد (Setting)
      فیلترها: سقف نمایش در بازه · حذف تکراری · حذف خدمت رزروشده امروز
  → نمایش ۲ تا ۴ کارت پیشنهاد روی صفحه Check-in
  → عمل پذیرش: قبول / رد / نادیده → offer_logs (برای نرخ تبدیل)
  → قبول → پیش‌نویس نوبت یا افزودن به سبد POS
```

**B. خدمت تا حسابداری**
```text
نوبت → ورود مشتری → شروع کار (WorkSession) → پایان کار
  → ثبت مشاوره (Consultation) + First-Consultant Lock
  → Pricing Panel: قیمت پایه + اضافه − تخفیف = نهایی (محاسبه سرور، Audit)
  → Checkout/POS (فقط Admin/Permission) → Invoice + Payment
  → Commission (سهم پرسنل/سالن) → Loyalty points → Segment recalc
  → AccountingService::postSale() → سند دوطرفه در acc_entries
  → پیامک: تشکر + لینک رضایت‌سنجی + پیشنهاد بعدی (فاکتور ارسال نمی‌شود)
```

**C. زنجیره ارزیابی (بند ۱۷ — بدون Copy/Paste)**
```text
customer_management_reports.id
  → performance_evaluations.source_report_id
      → staff_kpi_scores.evaluation_id   (محاسبه وزنی خودکار)
          → staff_rankings.score_id      (رتبه در دوره)
              → evaluation_meetings.ranking_id (صورت‌جلسه)
هر مرحله ID مرحله قبل را نگه می‌دارد؛ حذف مرحله قبل تا زمانی که مرحله بعد باز است ممنوع.
```

**D. چرخه فرم**
```text
ایجاد فرم (تعریف + نسخه) → انتساب به پرسنل (staff_id اجباری)
  → Form Workspace → Save Draft → Submit
  → Review (forms.approve) → Approved | Needs Revision → Draft
  → Print / Export / Version History (تغییرناپذیر)
```

---

## 7. Form Workflow Engine

```text
NOT_CREATED → DRAFT → IN_PROGRESS → SUBMITTED → UNDER_REVIEW
                ▲                                    │
                │                                    ├─► APPROVED ─► ARCHIVED
                └──────── NEEDS_REVISION ◄───────────┤
                                                     └─► REJECTED
```
- انتقال‌ها داده‌محورند (`form_workflow_transitions`)، نه `if/else` در کد.
- هر انتقال: `actor_id`, `from`, `to`, `comment`, `at` در `form_submission_history` (تغییرناپذیر).
- پس از `APPROVED` داده فرم قفل است؛ تغییر ⇒ نسخه جدید.
- موتور تأیید موجود (`wf_requests`) برای زنجیره چندمرحله‌ای تأیید قرارداد استفاده مجدد می‌شود.

---

## 8. Smart Offer Engine

```text
ورودی  →  Feature Builder  →  Rule Engine  →  Guard Rails  →  Ranking  →  خروجی
```
- **Feature Builder:** `days_since_last_visit`, `visit_count`, `avg_ticket`, `ltv`, `rfm`, `unused_services[]`, `favorite_staff`, `level`, `churn_risk`, `has_booking_today`.
- **Rule Engine:** هر قانون در `offer_rules`:
  `priority`، `conditions` (JSON: عملگرهای `>=`, `<=`, `in`, `not_in`, `between`)، `action` (خدمت/بسته/کمپین بازگشت/ارتقای سطح)، `weight`، `active_from/to`.
- **Guard Rails (همه Configurable):**
  `offer_max_per_visit` (پیش‌فرض ۴) · `offer_min_per_visit` (۲) · `offer_cooldown_days` · `offer_max_repeat_in_window` · حذف خدمتی که همان روز رزرو دارد · احترام به `do_not_disturb` مشتری.
- **Ranking:** امتیاز = `weight × level_multiplier × margin_factor × acceptance_history`.
- **یادگیری:** هر نمایش/قبول/رد در `offer_logs` ⇒ نرخ تبدیل هر قانون ⇒ گزارش «قوانین کم‌بازده».

هیچ عددی Hard-Code نیست؛ همه از `settings` با گروه `offers`.

---

## 9. Customer Segmentation (بند ۹ و ۱۰)

`customer_segments` (تعریف + قانون JSON + رنگ + اولویت) → `customer_segment_assignments` (نتیجه محاسبه، با `computed_at`).
دسته‌های پیش‌فرض (قابل ویرایش کامل): جدید، وفادار، در حال ریزش، از دست‌رفته، پرارزش، کم‌خرید، تک‌خدمتی، چندخدمتی، حساس به قیمت، نیازمند توجه.
محاسبه: رویدادی (پس از هر فاکتور) + دسته‌ای شبانه (`cron/daily.php`).

**سطوح:** جدول موجود `loyalty_tiers` گسترش می‌یابد: `upgrade_rule`, `downgrade_rule`, `warn_before_days`, `gift_credit`, `credit_expiry_days`, `benefits JSON`. افزودن سطح جدید (مثل «VIP روشن») فقط یک ردیف است — بدون تغییر کد.

---

## 10. Live Board Architecture

```text
Client (15s polling، قابل تنظیم)  ──GET /admin/live/feed?branch=──►
  LiveBoardService::snapshot(branchId)
    ├ ستون «در انتظار»    ← appointments (ARRIVED) + waitlist
    ├ ستون «در حال خدمت»  ← work_sessions فعال + مدت سپری‌شده + Overrun
    ├ ستون «پایان خدمت»   ← بسته‌شده‌های امروز + وضعیت پرداخت
    ├ ستون «پرسنل»        ← مشغول / آزاد / حاضرنشده / مرخصی / خارج شیفت
    ├ ستون «منابع»        ← صندلی/اتاق/دستگاه: آزاد/مشغول/تعمیر
    └ Alerts              ← تأخیر · انتظار طولانی · بیکاری · عدم Check-in
                             · پرداخت‌نشده · نیاز به پیگیری · فرصت فروش
  خروجی: JSON با ETag؛ رندر افتراقی سمت کلاینت (بدون پرش صفحه)
```
کارت هر مشتری: نام، خدمت، متخصص، زمان شروع، مدت، Overrun، وضعیت پرداخت، Badge پیشنهاد فعال.
تعامل: Drag & Drop اختیاری برای تخصیص صندلی/متخصص → `POST /admin/live/assign` با اعتبارسنجی ظرفیت سمت سرور (UI هرگز تصمیم‌گیر نیست).
مسیر آینده: جایگزینی Transport با SSE بدون تغییر Service.

---

## 11. Dark / Light Design System

```text
tokens.css
  :root                → Light (پیش‌فرض)
  [data-theme="dark"]  → Override فقط توکن‌های سطح/متن/خط/سایه
html[data-theme] ← ThemeManager (core.js)
  منبع: localStorage('mr-theme') → کوکی(SSR) → prefers-color-scheme
  سه حالت: light | dark | system؛ ذخیره در localStorage + cookie + user_settings
```
- **قانون:** هیچ رنگ Hard-Code در View/CSS کامپوننت‌ها؛ فقط `var(--mr-*)`.
- توکن‌های تکمیلی Dark: `--mr-surface-2`, `--mr-overlay`, `--mr-chart-grid`, `--mr-chart-1..6`.
- Chart.js رنگ‌ها را از `getComputedStyle` می‌خواند تا با تعویض Theme هماهنگ شود.
- کنترل در Topbar (سه‌وضعیتی) + صفحه تنظیمات؛ بدون Flash of Wrong Theme (اسکریپت inline در `<head>`).

---

## 12. API Architecture

```text
/api/v1
  /auth/login · /refresh · /logout
  /customers /{id} /{id}/offers /{id}/timeline /{id}/segments
  /appointments /availability /suggest-staff
  /offers/suggest  /offers/{id}/accept | /reject
  /forms /{id}/submissions /{id}/transition
  /staff/{id}/kpis /scores /ranking
  /accounting/entries /expenses /assets /profit-loss
  /calls /{id}/transcript /{id}/analysis
  /live/board
```
- پاسخ یکنواخت: `{ success, data, meta }` و خطا `{ success:false, error:{ code, message, details } }` — کد ماشین‌خوان + پیام فارسی کاربرپسند (بند ۵۱).
- احراز هویت: Session (پرتال) یا Bearer Token (یکپارچه‌سازی) + Rate Limit + همان Permission Middleware.
- Idempotency-Key برای POSTهای مالی.
- نسخه‌بندی در مسیر؛ شکست سازگاری ⇒ `/api/v2`.

---

## 13. ساختار Backend

```text
app/
  core/         App Router Request Response Database Session Csrf View Env Logger
  middleware/   Auth Guest Csrf Role Permission RateLimit Installed
  controllers/  admin/ staff/ customer/ api/ public_/ install/
  services/
    domain/     Booking Invoice Payment Commission Loyalty Inventory Costing
    intelligence/ OfferEngine Segmentation ChurnScoring StaffAnalytics AiInsight
    forms/      FormDefinition FormSubmission FormWorkflow Contract Settlement
    finance/    Accounting Expense Asset Reconciliation ProfitLoss
    hr/         Kpi Score Ranking EvaluationMeeting Attendance Leave
    ops/        LiveBoard WorkSession Pricing Consultation
    platform/   Settings Audit Notification Export Import Schema*
  repositories/ query layer (بدون منطق)
  validators/   قواعد اعتبارسنجی هر فرم/اکشن
  helpers/      Format Jalali functions
database/
  schema.sql  seeds.sql  modules/*.sql  (idempotent، خودنصب)
routes/ web.php api.php modules/*.php
```
**الگوی Schema خودنصب:** هر ماژول یک `database/modules/<name>.sql` و یک `<Name>SchemaService::ensure()` دارد که بار اول بازدید صفحه اجرا می‌شود و با فایل قفل در `storage/cache` دیگر هزینه‌ای ندارد — چون روی هاست اشتراکی کنسول نداریم.

---

## 14. ساختار Frontend

```text
public/assets/
  css/  tokens.css (منبع یگانه) · app.css · utilities.css · live-board.css
        forms.css ★ · charts.css ★
  js/   core.js (fetch, toast, modal, validation, ThemeManager ★)
        live-board.js · form-workspace.js ★ · datatable.js ★ · charts.js ★
        offer-panel.js ★
```
- بدون build، ES Modules بومی، بدون jQuery.
- `datatable.js`: جستجو، فیلتر، مرتب‌سازی، صفحه‌بندی، نمایش/مخفی ستون، خروجی، عملیات گروهی — یک پیاده‌سازی برای همه جدول‌ها (بند ۵۴).
- Breakpoints: `< 640` موبایل · `640–1024` تبلت · `> 1024` دسکتاپ. پرتال پرسنل Mobile-First با هدف لمسی ≥ ۴۴px.
- حالت‌های UI اجباری هر صفحه: Loading / Empty / Error+Retry / Success / Partial.

---

## 15. AI Layer

```text
                ┌────────────── AI Orchestrator (AiService) ──────────────┐
                │  Provider Adapter (OpenAI-compatible | Local | Off)      │
                │  همه‌چیز پشت Interface → قابل خاموش‌کردن بدون شکستن UI  │
                └───┬───────────┬───────────┬───────────┬─────────────────┘
       Customer AI  │  Staff AI │ Business AI│ Comm. AI  │
  پیشنهاد خدمت      │ تحلیل     │ تحلیل فروش │ تحلیل تماس│
  تشخیص ریزش        │ عملکرد    │ سود/زیان   │ STT       │
  زمان مراجعه       │ نقاط ضعف  │ خدمات کم‌سود│ Intent   │
  متخصص مناسب       │ خلاصه     │ مشتری ارزشمند│ نرخ تبدیل│
                     ارزیابی      پیش‌بینی نیاز
```
- **دو لایه:** (۱) **Deterministic** — قواعد و آمار SQL؛ همیشه فعال، قابل توضیح، بدون هزینه. (۲) **Generative** — خلاصه‌سازی و متن؛ اختیاری با کلید API.
- خروجی مدل هرگز مستقیم به عمل مالی منجر نمی‌شود؛ همیشه «پیشنهاد» است و نیاز به تأیید انسانی دارد.
- هر فراخوانی AI در `ai_requests` لاگ می‌شود (ورودی هش‌شده، توکن، هزینه، تأخیر).
- حریم خصوصی: ماسک شدن شماره موبایل و نام قبل از ارسال به سرویس بیرونی (قابل تنظیم).

---

## 16. امنیت

Argon2id/bcrypt · Session Regeneration + Fingerprint · CSRF توکن‌دار روی همه POSTها · خروجی همیشه `e()` شده · فقط Prepared Statement · Rate Limit روی ورود/OTP/API · آپلود: بررسی MIME واقعی + تغییر نام + خارج از مسیر اجرایی + غیرفعال‌سازی PHP در `uploads/` · هدرها: CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy · `.env` خارج از web root · Audit کامل عملیات حساس · اصل حداقل دسترسی در همه کوئری‌ها.

---

## 17. Roadmap توسعه

| فاز | محتوا | وضعیت |
|---|---|---|
| **0** | ممیزی، معماری، ERD، Permission Matrix (همین سند) | ✅ |
| **1** | Design System: Theme سه‌حالته، توکن‌های Dark، DataTable مشترک | 🔄 |
| **2** | Forms Engine + Workspace + Workflow + Version History | 🔄 |
| **3** | قراردادها (Package: قرارداد+الحاقیه+آیین‌نامه)، تسویه، درخواست همکاری | ⏳ |
| **4** | KPI → Score → Ranking → صورت‌جلسه (زنجیره متصل) | ⏳ |
| **5** | Smart Offer Engine + Segmentation + صفحه Check-in | ⏳ |
| **6** | حسابداری و حسابرسی + هزینه + CAPEX + سود خدمت + مغایرت‌گیری | ⏳ |
| **7** | Pricing Panel + Consultation Lock + Transaction Lock + بستن روز | ⏳ |
| **8** | Invoice Fix + Notification Engine (تشکر/رضایت‌سنجی به‌جای فاکتور) | ⏳ |
| **9** | Live Board نسخه عملیاتی (ستون‌ها، Drag&Drop، Alerts) | ⏳ |
| **10** | تلفن ابری + Transcript + تحلیل تماس | ⏳ |
| **11** | AI Layer (Deterministic سپس Generative) | ⏳ |
| **12** | تست‌ها: واحد، یکپارچه، دسترسی، گردش کار، مالی، امنیت، Responsive | ⏳ |

---

## 18. قرارداد توسعه (بند ۵۹)

پیش از هر Feature این ۱۰ مورد در `docs/features/<name>.md` مکتوب می‌شود:
نیازمندی کسب‌وکار · User Flow · Permission · رابطه دیتابیس · API Contract · حالت‌های UI · Validation · نیاز Audit · Edge Caseها · سپس کدنویسی.

**سه قانون نقض‌ناپذیر:**
1. هیچ عدد کسب‌وکاری در کد — همه در `settings`.
2. هیچ عملیات حساسی بدون `AuditService::log()`.
3. هیچ دسترسی‌ای فقط با مخفی‌کردن دکمه — همیشه بررسی سمت سرور.
