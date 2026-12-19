# پورتال هوشمند مریم روشن — V2 Implementation Plan

## نتیجه Audit فعلی
- ساختار پروژه ماژولار و دارای RBAC، Audit، Accounting، AI، Forms و Realtime است.
- تب مستقل حسابداری از قبل در Topbar و Sidebar وجود دارد و با `accounting.view` محافظت می‌شود؛ این بخش حفظ و سخت‌گیرانه‌تر می‌شود.
- خطای اصلی Checkout در قرارداد داده بود: UI مقدار `id` می‌فرستاد، در حالی که `InvoiceService` به `service_id/product_id` نیاز دارد؛ همچنین `branch_id` از UI ارسال نمی‌شد. این نسخه هر دو را در UI و Backend نرمال می‌کند.
- تست اتصال AI به جای `/models` تنها به عنوان معیار کافی تکیه نمی‌کند و یک probe احرازهویت‌شده هم دارد؛ خطاهای 401/402/429/5xx باید تفکیک شوند.
- برای 500های ناشی از route/controller، یک audit استاتیک route→controller انجام شد و مورد missing-method/class پیدا نشد؛ با این حال runtime DB/schema/template باید روی محیط واقعی smoke-test شود.

## سه سطح دسترسی رسمی
1. **ADMIN**: دسترسی مدیریتی کامل به داده‌های سطوح پایین‌تر + تنظیمات حساس.
2. **SUPERVISOR / مدیر داخلی**: عملیات روزانه، CRM، فروش، گزارش‌ها و مشاهده حسابداری؛ بدون تنظیمات حساس و مدیریت کامل کاربران.
3. **CUSTOMER**: ثبت‌نام/ورود، پروفایل، نوبت‌ها، فاکتورها و داده‌های متعلق به خودش؛ بدون دسترسی به داده دیگران.

نقش‌های legacy مانند ACCOUNTANT/RECEPTION/SPECIALIST/BRANCH_MANAGER برای backward compatibility حذف نمی‌شوند، اما مدل محصولی اصلی سه‌سطحی است.

## حسابداری استاندارد ایران
Accounting workspace باید شامل: کدینگ حساب‌ها، سند دوطرفه، دفتر روزنامه، دفتر کل/معین، تراز آزمایشی، صورت سود و زیان، صورت وضعیت مالی، بستن دوره، اصلاح با سند معکوس، تسویه، مغایرت بانکی، مرکز هزینه و ردیابی Audit باشد. این طراحی با الگوی double-entry و چرخه روزنامه→دفترکل→تراز→صورت‌های مالی هم‌راستا است. منابع عمومی بررسی‌شده همچنین بر اهمیت به‌روزرسانی استانداردهای ایران و استاندارد 43 برای درآمد تأکید دارند.

## 10 قابلیت AI
1. Customer 360 Brief
2. Next Best Action
3. Churn/Risk Signal
4. Smart Offer Engine
5. Staff Performance Copilot
6. Call Transcription + Intent
7. Call Quality & Reservation Conversion Analysis
8. Finance Anomaly Detection
9. Executive Daily Brief
10. AI Form/Report Copilot

AI همیشه پیشنهاددهنده است؛ mutation مالی/مشتری بدون تأیید انسان انجام نمی‌شود و تمام خروجی‌ها traceable هستند.

## 30 ماژول اختصاصی پیشنهادی
1. Customer 360
2. Smart Booking
3. Live Board
4. Smart Offer
5. Loyalty
6. Churn Radar
7. Consultation Workspace
8. First Consultant Lock
9. Staff KPI
10. Staff Ranking
11. Leave & Attendance
12. Commission Engine
13. POS/Checkout
14. Invoice Center
15. Iranian Accounting Workspace
16. Bank Reconciliation
17. Profitability by Service
18. Recipe/Material Costing
19. Inventory Intelligence
20. Supplier Hub
21. Procurement
22. Dynamic Forms
23. Form Versioning
24. Contract Pack
25. Settlement Center
26. Communication Hub
27. Cloud Telephony
28. AI Copilot Center
29. BI/Executive Cockpit
30. Security/Audit Center

## قواعد اتصال داده
UI → Controller → Domain Service → Transaction → Repository/DB → Audit → Event/Notification.
هیچ business rule مهمی در JS hard-code نشود. هر mutation مالی داخل transaction باشد؛ هر posting حسابداری balanced باشد؛ هر endpoint permission و validation داشته باشد.

## Definition of Done برای رفع 500
- همه routes به controller/method موجود متصل باشند.
- schema upgrade خودکار و idempotent باشد.
- template errors و missing partials در smoke test پوشش داده شوند.
- API پاسخ ساختاریافته با request/correlation id بدهد.
- production debug خاموش، اما خطا با trace داخلی ثبت شود.
- 404/403/419/422/429/500 از هم تفکیک شوند.
- Checkout با service/product، branch، payment و accounting posting انتهابه‌انتها تست شود.
