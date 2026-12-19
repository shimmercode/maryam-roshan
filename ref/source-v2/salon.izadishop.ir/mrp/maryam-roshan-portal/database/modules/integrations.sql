-- ---------------------------------------------------------------------------
-- ماژول یکپارچه‌سازی‌ها (Integrations) — API، تلفن ابری، وب‌هوک
--
-- چرا این ماژول لازم است: سند الزامات از «تلفن ابری»، «رونویسی تماس»،
-- «تحلیل تماس» و اتصال به سرویس‌های بیرونی حرف می‌زند، اما ارائه‌دهنده،
-- کلید و آدرس هیچ‌کدام مشخص نیست. راهکار درست، حدس زدن ارائه‌دهنده نیست —
-- ساختن جایگاهی است که مدیر بتواند هر وقت سرویس را گرفت، همان‌جا تنظیمش کند.
--
-- سه جدول:
--   integrations           هر سرویس بیرونی: وضعیت، ارائه‌دهنده، تنظیمات غیرمحرمانه
--   integration_webhooks   نشانی‌های ورودی/خروجی با راز امضا
--   call_logs              دفتر تماس‌های تلفن ابری + رونویسی و تحلیل
--
-- امنیت (بند ۶ سند): هیچ کلید API در این جدول‌ها ذخیره نمی‌شود. ستون
-- secret_env فقط «نامِ متغیر محیطی» را نگه می‌دارد؛ خود مقدار در .env است و
-- تنها Backend آن را می‌خواند. رابط کاربری وضعیت کلید را نشان می‌دهد
-- (تنظیم‌شده / تنظیم‌نشده)، نه خود کلید را.
--
-- idempotent: اجرای مکرر بی‌خطر است.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS integrations (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  code          VARCHAR(60)   NOT NULL,   -- telephony | sms | ai | payment | calendar | storage | webhook
  category      ENUM('TELEPHONY','SMS','AI','PAYMENT','MESSAGING','CALENDAR','STORAGE','ANALYTICS','OTHER')
                              NOT NULL DEFAULT 'OTHER',
  title         VARCHAR(160)  NOT NULL,
  description   VARCHAR(600)  NULL,
  provider      VARCHAR(80)   NULL,       -- نام ارائه‌دهنده انتخاب‌شده توسط مدیر
  base_url      VARCHAR(255)  NULL,
  -- نام متغیر محیطی حاوی کلید — نه خود کلید (بند ۶ الزامات امنیتی)
  secret_env    VARCHAR(80)   NULL,
  -- تنظیمات غیرمحرمانه: شماره خط، شناسه حساب، زبان رونویسی و … (JSON)
  config_json   LONGTEXT      NULL,
  status        ENUM('NOT_CONFIGURED','CONFIGURED','ACTIVE','ERROR','DISABLED')
                              NOT NULL DEFAULT 'NOT_CONFIGURED',
  is_enabled    TINYINT(1)    NOT NULL DEFAULT 0,
  last_check_at DATETIME      NULL,
  last_error    VARCHAR(600)  NULL,
  sort_order    SMALLINT      NOT NULL DEFAULT 100,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_integration_code (code),
  KEY idx_int_category (category, is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- وب‌هوک‌ها: هم ورودی (سرویس به ما خبر می‌دهد) و هم خروجی (ما خبر می‌دهیم)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS integration_webhooks (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  integration_id INT UNSIGNED  NULL,
  direction      ENUM('INBOUND','OUTBOUND') NOT NULL DEFAULT 'INBOUND',
  event          VARCHAR(80)   NOT NULL,   -- call.ended | call.transcribed | booking.created | ...
  url            VARCHAR(255)  NULL,       -- برای OUTBOUND
  token          VARCHAR(80)   NULL,       -- برای INBOUND: بخشی از مسیر، تصادفی
  secret_env     VARCHAR(80)   NULL,       -- نام متغیر محیطی راز امضا
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  last_called_at DATETIME      NULL,
  call_count     INT UNSIGNED  NOT NULL DEFAULT 0,
  fail_count     INT UNSIGNED  NOT NULL DEFAULT 0,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_iw_event (event, is_active),
  KEY idx_iw_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- دفتر تماس‌های تلفن ابری
--
-- ساختار عمداً مستقل از ارائه‌دهنده است: provider_call_id هر رشته‌ای می‌تواند
-- باشد، و transcript/analysis وقتی پر می‌شوند که سرویس رونویسی متصل شده
-- باشد. تا آن روز، جدول خالی می‌ماند و صفحه «هنوز متصل نشده» نشان می‌دهد —
-- نه داده ساختگی.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS call_logs (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider         VARCHAR(60)     NULL,
  provider_call_id VARCHAR(120)    NULL,
  direction        ENUM('INBOUND','OUTBOUND','INTERNAL') NOT NULL DEFAULT 'INBOUND',
  from_number      VARCHAR(30)     NULL,
  to_number        VARCHAR(30)     NULL,
  customer_id      INT UNSIGNED    NULL,
  staff_id         INT UNSIGNED    NULL,
  branch_id        INT UNSIGNED    NULL,
  started_at       DATETIME        NULL,
  answered_at      DATETIME        NULL,
  ended_at         DATETIME        NULL,
  duration_seconds INT UNSIGNED    NOT NULL DEFAULT 0,
  status           ENUM('RINGING','ANSWERED','MISSED','BUSY','FAILED','VOICEMAIL')
                                   NOT NULL DEFAULT 'RINGING',
  recording_url    VARCHAR(500)    NULL,
  -- رونویسی و تحلیل: هر دو اختیاری و هر دو محصول لایه AI
  transcript       LONGTEXT        NULL,
  transcript_lang  VARCHAR(10)     NULL,
  intent           VARCHAR(60)     NULL,   -- booking | price | complaint | followup | other
  sentiment        VARCHAR(20)     NULL,   -- POSITIVE | NEUTRAL | NEGATIVE
  summary          VARCHAR(1000)   NULL,
  analysis_json    LONGTEXT        NULL,
  converted_to_booking TINYINT(1)  NOT NULL DEFAULT 0,
  appointment_id   INT UNSIGNED    NULL,
  notes            VARCHAR(1000)   NULL,
  created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_provider_call (provider, provider_call_id),
  KEY idx_cl_customer (customer_id, started_at),
  KEY idx_cl_staff (staff_id, started_at),
  KEY idx_cl_status (status, started_at),
  KEY idx_cl_intent (intent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- سرویس‌های پیش‌فرض — «جای خالی» که مدیر بعداً پر می‌کند
-- ---------------------------------------------------------------------------
INSERT INTO integrations (code, category, title, description, secret_env, status, sort_order)
SELECT * FROM (
  SELECT 'telephony' AS c, 'TELEPHONY' AS ct, 'تلفن ابری' AS t,
         'اتصال خطوط تلفن سالن برای ثبت خودکار تماس‌ها، شناسایی تماس‌گیرنده و ضبط مکالمه. پس از اتصال، هر تماس به پرونده مشتری می‌چسبد.' AS d,
         'TELEPHONY_API_KEY' AS e, 'NOT_CONFIGURED' AS s, 10 AS o UNION ALL
  SELECT 'call_transcription', 'AI', 'رونویسی و تحلیل تماس',
         'تبدیل مکالمه ضبط‌شده به متن و استخراج قصد تماس‌گیرنده، لحن و خلاصه. به لایه هوش مصنوعی متصل است و هزینه هر تماس در همان‌جا ثبت می‌شود.',
         'TRANSCRIBE_API_KEY', 'NOT_CONFIGURED', 20 UNION ALL
  SELECT 'ai_provider', 'AI', 'ارائه‌دهنده هوش مصنوعی',
         'هر سرویس سازگار با OpenAI. کلید در فایل .env نگهداری می‌شود و هرگز به مرورگر ارسال نمی‌شود.',
         'AI_API_KEY', 'NOT_CONFIGURED', 30 UNION ALL
  SELECT 'sms', 'SMS', 'سرویس پیامک',
         'ارسال یادآوری نوبت، کد ورود و پیام‌های باشگاه مشتریان.',
         'SMS_API_KEY', 'NOT_CONFIGURED', 40 UNION ALL
  SELECT 'payment_gateway', 'PAYMENT', 'درگاه پرداخت آنلاین',
         'پرداخت بیعانه نوبت اینترنتی و تسویه فاکتور.',
         'PAYMENT_API_KEY', 'NOT_CONFIGURED', 50 UNION ALL
  SELECT 'whatsapp', 'MESSAGING', 'واتساپ / پیام‌رسان',
         'ارسال پیام و یادآوری از طریق پیام‌رسان به‌جای پیامک.',
         'WHATSAPP_API_KEY', 'NOT_CONFIGURED', 60 UNION ALL
  SELECT 'instagram', 'MESSAGING', 'دایرکت اینستاگرام',
         'دریافت درخواست نوبت از دایرکت و ثبت آن به‌عنوان سرنخ رزرو.',
         'INSTAGRAM_API_KEY', 'NOT_CONFIGURED', 70 UNION ALL
  SELECT 'storage', 'STORAGE', 'فضای ابری پشتیبان',
         'نگهداری نسخه پشتیبان پایگاه داده و فایل‌ها خارج از سرور اصلی.',
         'STORAGE_API_KEY', 'NOT_CONFIGURED', 80
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM integrations WHERE code = 'telephony');

-- ---------------------------------------------------------------------------
-- Permissionها
-- ---------------------------------------------------------------------------
INSERT INTO permissions (slug, name, module)
SELECT * FROM (
  SELECT 'integrations.view'   AS s, 'مشاهده یکپارچه‌سازی‌ها' AS n, 'integrations' AS m UNION ALL
  SELECT 'integrations.manage',      'تنظیم یکپارچه‌سازی‌ها',      'integrations' UNION ALL
  SELECT 'calls.view',               'مشاهده تماس‌ها',             'integrations' UNION ALL
  SELECT 'calls.manage',             'مدیریت و تحلیل تماس‌ها',     'integrations'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug = 'integrations.view');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug IN ('SUPER_ADMIN', 'ADMIN') AND p.module = 'integrations';

-- پذیرش تماس‌ها را می‌بیند (برای شناسایی تماس‌گیرنده) اما تنظیمات را نه.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug = 'RECEPTION' AND p.slug IN ('calls.view');

-- ---------------------------------------------------------------------------
-- تنظیمات ماژول
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'telephony_enabled', '0', 'BOOL', 'integrations', 'فعال بودن تلفن ابری', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'telephony_enabled');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'telephony_auto_match_customer', '1', 'BOOL', 'integrations', 'تطبیق خودکار شماره تماس با پرونده مشتری', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'telephony_auto_match_customer');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'telephony_record_calls', '0', 'BOOL', 'integrations', 'ضبط مکالمات (نیازمند اطلاع‌رسانی قانونی به تماس‌گیرنده)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'telephony_record_calls');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'telephony_transcribe', '0', 'BOOL', 'integrations', 'رونویسی خودکار تماس‌های ضبط‌شده', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'telephony_transcribe');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'telephony_retention_days', '365', 'INT', 'integrations', 'مدت نگهداری فایل و متن تماس (روز)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'telephony_retention_days');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'api_rate_limit_per_minute', '120', 'INT', 'integrations', 'سقف درخواست API در دقیقه', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'api_rate_limit_per_minute');
