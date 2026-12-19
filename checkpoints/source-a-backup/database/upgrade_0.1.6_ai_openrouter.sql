-- ===================================================================
-- ارتقا ۰٫۱٫۶ — اصلاح تنظیمات هوش مصنوعی و افزودن سطوح دسترسی
--
-- چرا این فایل لازم است:
--
-- فایل‌های ماژول از الگوی «INSERT ... WHERE NOT EXISTS» استفاده می‌کنند
-- که عمداً مقدار موجود را دست نمی‌زند (تا تنظیمات کاربر پاک نشود). اما
-- همین باعث شد نصب‌های قبلی با ai_base_url روی OpenAI باقی بمانند و
-- کلید OpenRouter به نشانی اشتباه فرستاده شود — که خطای «کلید نامعتبر»
-- می‌داد، در حالی که کلید درست بود.
--
-- این فایل فقط مقادیرِ «پیش‌فرضِ دست‌نخورده» را اصلاح می‌کند و به مقداری
-- که کاربر خودش تغییر داده کاری ندارد.
-- ===================================================================

-- ------------------------------------------------------------------
-- ۱. نشانی سرویس: فقط اگر هنوز روی پیش‌فرض قدیمی OpenAI است
-- ------------------------------------------------------------------
UPDATE settings
   SET setting_value = 'https://openrouter.ai/api/v1'
 WHERE setting_key = 'ai_base_url'
   AND setting_value IN ('https://api.openai.com/v1', 'https://api.openai.com/v1/', '');

-- ------------------------------------------------------------------
-- ۲. نام مدل: در OpenRouter باید پیشوند سازنده داشته باشد
-- ------------------------------------------------------------------
UPDATE settings
   SET setting_value = 'openai/gpt-4o-mini'
 WHERE setting_key = 'ai_model'
   AND setting_value IN ('gpt-4o-mini', '')
   AND EXISTS (
       SELECT 1 FROM (SELECT setting_value AS v FROM settings WHERE setting_key = 'ai_base_url') AS b
        WHERE b.v LIKE '%openrouter%'
   );

UPDATE settings
   SET setting_value = 'openrouter'
 WHERE setting_key = 'ai_provider'
   AND setting_value IN ('openai', '')
   AND EXISTS (
       SELECT 1 FROM (SELECT setting_value AS v FROM settings WHERE setting_key = 'ai_base_url') AS b
        WHERE b.v LIKE '%openrouter%'
   );

-- ------------------------------------------------------------------
-- ۳. ردیف کلید رمزنگاشته — اگر نصب قدیمی آن را ندارد
-- ------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ai_api_key_enc', '', 'TEXT', 'ai', 'کلید سرویس هوش مصنوعی (رمزنگاشته)', 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_api_key_enc');

-- ===================================================================
-- ۴. سه سطح دسترسی درخواستی
-- ===================================================================

-- مدیر داخلی / سوپروایزر: عملیات روزمره + دیدن حسابداری، بدون تنظیمات حساس
INSERT INTO roles (slug, name, description, is_system) VALUES
  ('SUPERVISOR', 'مدیر داخلی', 'نظارت بر عملیات روزانه و مشاهده گزارش‌های مالی', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- مدیر داخلی: مشاهده گسترده + ویرایش عملیاتی، اما نه تنظیمات و نه ثبت سند
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug IN (
       'dashboard.view',
       'customers.view', 'customers.create', 'customers.edit',
       'appointments.view', 'appointments.create', 'appointments.edit',
       'services.view', 'staff.view',
       'finance.view', 'finance.create',
       'inventory.view', 'reports.view', 'commissions.view',
       'marketing.view', 'forms.view', 'forms.create',
       'accounting.view'
  )
 WHERE r.slug = 'SUPERVISOR'
   AND NOT EXISTS (
       SELECT 1 FROM role_permissions rp
        WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- مدیر (ADMIN) باید همه‌چیزِ سطوح پایین‌تر را ببیند
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug LIKE '%.view'
 WHERE r.slug = 'ADMIN'
   AND NOT EXISTS (
       SELECT 1 FROM role_permissions rp
        WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- مشتری: فقط داده خودش. دسترسی‌های پرتال مشتری در کد با ownership
-- بررسی می‌شوند، نه با مجوز سراسری — این ردیف فقط ورود را ممکن می‌کند.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug = 'dashboard.view'
 WHERE r.slug = 'CUSTOMER'
   AND NOT EXISTS (
       SELECT 1 FROM role_permissions rp
        WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- ------------------------------------------------------------------
-- ۵. اجازه ثبت‌نام مشتری — قابل خاموش کردن از تنظیمات
-- ------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'customer_registration_enabled', '1', 'BOOL', 'general',
       'ثبت‌نام مشتری از وب‌سایت فعال باشد', 1
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM settings WHERE setting_key = 'customer_registration_enabled'
);
