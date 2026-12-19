-- ===================================================================
-- ماژول حسابداری دوطرفه (Double-Entry Accounting)
--
-- چرا این ماژول وجود دارد: تا پیش از این، سامانه «پوشش عملیاتی» داشت —
-- فاکتور، پرداخت، پورسانت، انبار — اما دفتر کل نداشت. یعنی می‌شد پرسید
-- «چقدر فروختیم؟» ولی نمی‌شد پرسید «تراز من درست است؟».
--
-- اصل بنیادی که هیچ‌جا نقض نمی‌شود:
--   مجموع بدهکار هر سند = مجموع بستانکار همان سند
-- این در سطح سرویس با تراکنش پایگاه داده تضمین می‌شود، نه با اعتماد به
-- فراخواننده.
--
-- کدینگ حساب‌ها بر پایه استاندارد حسابداری ایران و متناسب با سالن زیبایی:
--   ۱xxx دارایی‌ها      ۲xxx بدهی‌ها       ۳xxx حقوق صاحبان سرمایه
--   ۴xxx درآمدها        ۵xxx بهای تمام‌شده  ۶xxx هزینه‌های عملیاتی
-- ===================================================================

-- ------------------------------------------------------------------
-- دفتر حساب‌ها (Chart of Accounts) — درختی و چندسطحی
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS acc_accounts (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  code          VARCHAR(20)   NOT NULL,   -- 1101، 4101 …
  name          VARCHAR(160)  NOT NULL,
  parent_id     INT UNSIGNED  NULL,       -- سرفصل والد
  -- نوع حساب ماهیت بدهکار/بستانکار و جایگاه در صورت‌های مالی را تعیین می‌کند
  type          ENUM('ASSET','LIABILITY','EQUITY','REVENUE','COGS','EXPENSE')
                              NOT NULL,
  -- ماهیت طبیعی: دارایی و هزینه بدهکار، بدهی و درآمد بستانکار
  normal_side   ENUM('DEBIT','CREDIT') NOT NULL,
  -- حساب کل سند نمی‌پذیرد؛ فقط حساب معین (is_postable = 1) سند می‌گیرد.
  -- این جلوی خطای رایج «ثبت روی سرفصل» را می‌گیرد.
  is_postable   TINYINT(1)    NOT NULL DEFAULT 1,
  is_system     TINYINT(1)    NOT NULL DEFAULT 0,  -- حساب‌های پایه، حذف‌نشدنی
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  description   VARCHAR(400)  NULL,
  sort_order    SMALLINT      NOT NULL DEFAULT 100,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_acc_code (code),
  KEY idx_acc_parent (parent_id),
  KEY idx_acc_type (type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- دوره‌های مالی — بستن دوره یعنی قفل شدن ثبت در آن بازه
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS acc_periods (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(20)  NOT NULL,      -- 1405-06
  title       VARCHAR(80)  NOT NULL,      -- شهریور ۱۴۰۵
  start_date  DATE         NOT NULL,      -- میلادی ذخیره، جلالی نمایش
  end_date    DATE         NOT NULL,
  -- دوره بسته‌شده سند جدید نمی‌پذیرد. این تنها محافظ در برابر
  -- «اصلاح گذشته پس از ارائه گزارش» است.
  status      ENUM('OPEN','CLOSED','LOCKED') NOT NULL DEFAULT 'OPEN',
  closed_at   DATETIME     NULL,
  closed_by   INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_period_code (code),
  KEY idx_period_range (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- سند حسابداری (سرسند)
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS acc_entries (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_no      VARCHAR(30)   NOT NULL,   -- JE-1405-000123
  entry_date    DATE          NOT NULL,
  period_id     INT UNSIGNED  NULL,
  branch_id     INT UNSIGNED  NULL,
  -- منبع سند: دستی یا خودکار از یک رویداد تجاری
  source        ENUM('MANUAL','INVOICE','PAYMENT','REFUND','COMMISSION',
                     'PURCHASE','INVENTORY','WALLET','PAYROLL','OPENING',
                     'CLOSING','ADJUSTMENT')
                              NOT NULL DEFAULT 'MANUAL',
  source_table  VARCHAR(60)   NULL,       -- invoices | payments | …
  source_id     BIGINT UNSIGNED NULL,
  description   VARCHAR(400)  NOT NULL,
  -- جمع‌ها برای گزارش‌گیری سریع؛ همیشه برابرند (در سرویس تضمین می‌شود)
  total_debit   DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  total_credit  DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  -- سند پیش‌نویس قابل ویرایش است؛ سند ثبت‌شده هرگز.
  -- اصلاح سند ثبت‌شده فقط با سند معکوس انجام می‌شود (reversed_by_id).
  status        ENUM('DRAFT','POSTED','REVERSED') NOT NULL DEFAULT 'POSTED',
  reversed_by_id BIGINT UNSIGNED NULL,    -- سندی که این را خنثی کرده
  reverses_id   BIGINT UNSIGNED NULL,     -- سندی که این، آن را خنثی می‌کند
  created_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_entry_no (entry_no),
  -- یک رویداد تجاری نباید دو بار سند بخورد. این کلید یکتا تنها محافظ
  -- قابل اتکا در برابر ثبت تکراری است (کد ممکن است دوبار فراخوانی شود).
  UNIQUE KEY uq_entry_source (source, source_table, source_id),
  KEY idx_entry_date (entry_date, status),
  KEY idx_entry_period (period_id, status),
  KEY idx_entry_branch (branch_id, entry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- آرتیکل‌های سند (Journal Lines) — قلب دفتر کل
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS acc_entry_lines (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_id    BIGINT UNSIGNED NOT NULL,
  account_id  INT UNSIGNED    NOT NULL,
  -- هر سطر یا بدهکار است یا بستانکار، هرگز هر دو. سرویس این را اعمال می‌کند.
  debit       DECIMAL(16,2)   NOT NULL DEFAULT 0.00,
  credit      DECIMAL(16,2)   NOT NULL DEFAULT 0.00,
  description VARCHAR(300)    NULL,
  -- تفصیل: به چه کسی/چه چیزی مربوط است (شناور حسابداری)
  customer_id INT UNSIGNED    NULL,
  staff_id    INT UNSIGNED    NULL,
  branch_id   INT UNSIGNED    NULL,
  line_no     SMALLINT        NOT NULL DEFAULT 1,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_line_entry (entry_id, line_no),
  KEY idx_line_account (account_id, created_at),
  KEY idx_line_customer (customer_id),
  KEY idx_line_staff (staff_id),
  CONSTRAINT fk_line_entry   FOREIGN KEY (entry_id)   REFERENCES acc_entries (id) ON DELETE CASCADE,
  CONSTRAINT fk_line_account FOREIGN KEY (account_id) REFERENCES acc_accounts (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- نگاشت رویداد تجاری به حساب — «قاعده ثبت»
--
-- چرا جدول و نه کد: کدام حساب برای «درآمد خدمات» استفاده شود، یک تصمیم
-- حسابداری است نه یک ثابت برنامه‌نویسی. حسابدار باید بتواند بدون تغییر
-- کد آن را عوض کند.
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS acc_posting_rules (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_code  VARCHAR(60)  NOT NULL,      -- invoice.revenue، payment.cash …
  title       VARCHAR(160) NOT NULL,
  debit_code  VARCHAR(20)  NULL,          -- کد حساب بدهکار
  credit_code VARCHAR(20)  NULL,          -- کد حساب بستانکار
  description VARCHAR(400) NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rule_event (event_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- دفتر حساب‌های پیش‌فرض — متناسب با سالن زیبایی
-- ===================================================================

INSERT INTO acc_accounts (code, name, parent_id, type, normal_side, is_postable, is_system, sort_order)
SELECT * FROM (
  SELECT '1000' AS code, 'دارایی‌ها' AS name, NULL AS parent_id, 'ASSET' AS type, 'DEBIT' AS normal_side, 0 AS is_postable, 1 AS is_system, 10 AS sort_order UNION ALL
  SELECT '1100', 'دارایی‌های جاری',        NULL, 'ASSET', 'DEBIT', 0, 1, 11 UNION ALL
  SELECT '1101', 'صندوق',                  NULL, 'ASSET', 'DEBIT', 1, 1, 12 UNION ALL
  SELECT '1102', 'بانک',                   NULL, 'ASSET', 'DEBIT', 1, 1, 13 UNION ALL
  SELECT '1103', 'دستگاه کارت‌خوان (POS)', NULL, 'ASSET', 'DEBIT', 1, 1, 14 UNION ALL
  SELECT '1104', 'درگاه پرداخت آنلاین',    NULL, 'ASSET', 'DEBIT', 1, 1, 15 UNION ALL
  SELECT '1110', 'حساب‌های دریافتنی (مشتریان)', NULL, 'ASSET', 'DEBIT', 1, 1, 16 UNION ALL
  SELECT '1120', 'موجودی کالا و مواد مصرفی',    NULL, 'ASSET', 'DEBIT', 1, 1, 17 UNION ALL
  SELECT '1130', 'پیش‌پرداخت به تأمین‌کنندگان', NULL, 'ASSET', 'DEBIT', 1, 1, 18 UNION ALL
  SELECT '1200', 'دارایی‌های ثابت',        NULL, 'ASSET', 'DEBIT', 0, 1, 19 UNION ALL
  SELECT '1201', 'تجهیزات سالن',           NULL, 'ASSET', 'DEBIT', 1, 1, 20 UNION ALL
  SELECT '1202', 'اثاثیه و دکوراسیون',     NULL, 'ASSET', 'DEBIT', 1, 1, 21 UNION ALL
  SELECT '1290', 'استهلاک انباشته',        NULL, 'ASSET', 'CREDIT', 1, 1, 22 UNION ALL

  SELECT '2000', 'بدهی‌ها',                NULL, 'LIABILITY', 'CREDIT', 0, 1, 30 UNION ALL
  SELECT '2101', 'حساب‌های پرداختنی (تأمین‌کنندگان)', NULL, 'LIABILITY', 'CREDIT', 1, 1, 31 UNION ALL
  SELECT '2102', 'سهم پرسنل پرداختنی',     NULL, 'LIABILITY', 'CREDIT', 1, 1, 32 UNION ALL
  SELECT '2103', 'مالیات پرداختنی',        NULL, 'LIABILITY', 'CREDIT', 1, 1, 33 UNION ALL
  SELECT '2104', 'کیف پول مشتریان',        NULL, 'LIABILITY', 'CREDIT', 1, 1, 34 UNION ALL
  SELECT '2105', 'پیش‌دریافت از مشتریان',  NULL, 'LIABILITY', 'CREDIT', 1, 1, 35 UNION ALL
  SELECT '2106', 'بن و اعتبار هدیه',       NULL, 'LIABILITY', 'CREDIT', 1, 1, 36 UNION ALL

  SELECT '3000', 'حقوق صاحبان سرمایه',     NULL, 'EQUITY', 'CREDIT', 0, 1, 40 UNION ALL
  SELECT '3101', 'سرمایه',                 NULL, 'EQUITY', 'CREDIT', 1, 1, 41 UNION ALL
  SELECT '3102', 'برداشت شخصی',            NULL, 'EQUITY', 'DEBIT',  1, 1, 42 UNION ALL
  SELECT '3103', 'سود (زیان) انباشته',     NULL, 'EQUITY', 'CREDIT', 1, 1, 43 UNION ALL

  SELECT '4000', 'درآمدها',                NULL, 'REVENUE', 'CREDIT', 0, 1, 50 UNION ALL
  SELECT '4101', 'درآمد خدمات',            NULL, 'REVENUE', 'CREDIT', 1, 1, 51 UNION ALL
  SELECT '4102', 'درآمد فروش محصول',       NULL, 'REVENUE', 'CREDIT', 1, 1, 52 UNION ALL
  SELECT '4103', 'درآمد اجاره صندلی',      NULL, 'REVENUE', 'CREDIT', 1, 1, 53 UNION ALL
  SELECT '4190', 'تخفیفات اعطایی',         NULL, 'REVENUE', 'DEBIT',  1, 1, 54 UNION ALL
  SELECT '4191', 'برگشت از فروش',          NULL, 'REVENUE', 'DEBIT',  1, 1, 55 UNION ALL

  SELECT '5000', 'بهای تمام‌شده',          NULL, 'COGS', 'DEBIT', 0, 1, 60 UNION ALL
  SELECT '5101', 'بهای مواد مصرفی خدمات',  NULL, 'COGS', 'DEBIT', 1, 1, 61 UNION ALL
  SELECT '5102', 'بهای تمام‌شده محصول فروخته‌شده', NULL, 'COGS', 'DEBIT', 1, 1, 62 UNION ALL
  SELECT '5103', 'سهم مشارکت پرسنل',       NULL, 'COGS', 'DEBIT', 1, 1, 63 UNION ALL

  SELECT '6000', 'هزینه‌های عملیاتی',      NULL, 'EXPENSE', 'DEBIT', 0, 1, 70 UNION ALL
  SELECT '6101', 'اجاره محل',              NULL, 'EXPENSE', 'DEBIT', 1, 1, 71 UNION ALL
  SELECT '6102', 'حقوق و دستمزد',          NULL, 'EXPENSE', 'DEBIT', 1, 1, 72 UNION ALL
  SELECT '6103', 'آب، برق، گاز و تلفن',    NULL, 'EXPENSE', 'DEBIT', 1, 1, 73 UNION ALL
  SELECT '6104', 'تبلیغات و بازاریابی',    NULL, 'EXPENSE', 'DEBIT', 1, 1, 74 UNION ALL
  SELECT '6105', 'ملزومات اداری',          NULL, 'EXPENSE', 'DEBIT', 1, 1, 75 UNION ALL
  SELECT '6106', 'تعمیر و نگهداری',        NULL, 'EXPENSE', 'DEBIT', 1, 1, 76 UNION ALL
  SELECT '6107', 'کارمزد بانکی و درگاه',   NULL, 'EXPENSE', 'DEBIT', 1, 1, 77 UNION ALL
  SELECT '6108', 'هزینه استهلاک',          NULL, 'EXPENSE', 'DEBIT', 1, 1, 78 UNION ALL
  SELECT '6109', 'ضایعات و کسری انبار',    NULL, 'EXPENSE', 'DEBIT', 1, 1, 79 UNION ALL
  SELECT '6190', 'سایر هزینه‌ها',          NULL, 'EXPENSE', 'DEBIT', 1, 1, 80
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM acc_accounts WHERE acc_accounts.code = seed.code);

-- اتصال حساب‌های معین به سرفصل والدشان (پس از درج، بر پایه پیشوند کد)
UPDATE acc_accounts c
  JOIN acc_accounts p ON p.code = CONCAT(LEFT(c.code, 2), '00')
   SET c.parent_id = p.id
 WHERE c.parent_id IS NULL AND CHAR_LENGTH(c.code) = 4 AND c.code <> p.code;

UPDATE acc_accounts c
  JOIN acc_accounts p ON p.code = CONCAT(LEFT(c.code, 1), '000')
   SET c.parent_id = p.id
 WHERE c.parent_id IS NULL AND CHAR_LENGTH(c.code) = 4 AND c.code <> p.code;

-- ===================================================================
-- قواعد ثبت پیش‌فرض
-- ===================================================================

INSERT INTO acc_posting_rules (event_code, title, debit_code, credit_code, description)
SELECT * FROM (
  SELECT 'invoice.service_revenue' AS event_code, 'فروش خدمت' AS title,
         '1110' AS debit_code, '4101' AS credit_code,
         'بدهکار: حساب دریافتنی مشتری — بستانکار: درآمد خدمات' AS description UNION ALL
  SELECT 'invoice.product_revenue', 'فروش محصول', '1110', '4102',
         'بدهکار: حساب دریافتنی — بستانکار: درآمد فروش محصول' UNION ALL
  SELECT 'invoice.discount', 'تخفیف اعطایی', '4190', '1110',
         'تخفیف کاهنده درآمد است، نه هزینه' UNION ALL
  SELECT 'invoice.tax', 'مالیات بر ارزش افزوده', '1110', '2103',
         'مالیات دریافتی از مشتری، بدهی به سازمان امور مالیاتی است' UNION ALL
  SELECT 'payment.cash', 'دریافت نقدی', '1101', '1110',
         'بدهکار: صندوق — بستانکار: حساب دریافتنی' UNION ALL
  SELECT 'payment.card', 'دریافت با کارت‌خوان', '1103', '1110', NULL UNION ALL
  SELECT 'payment.transfer', 'دریافت کارت‌به‌کارت', '1102', '1110', NULL UNION ALL
  SELECT 'payment.online', 'دریافت از درگاه آنلاین', '1104', '1110', NULL UNION ALL
  SELECT 'payment.wallet', 'پرداخت از کیف پول', '2104', '1110',
         'کاهش بدهی سالن به مشتری در ازای تسویه فاکتور' UNION ALL
  SELECT 'wallet.topup', 'شارژ کیف پول', '1101', '2104',
         'پول دریافت شد اما خدمتی ارائه نشده؛ این بدهی است نه درآمد' UNION ALL
  SELECT 'refund.cash', 'استرداد نقدی', '4191', '1101',
         'برگشت از فروش، کاهنده درآمد' UNION ALL
  SELECT 'commission.accrue', 'شناسایی سهم پرسنل', '5103', '2102',
         'بدهکار: بهای سهم مشارکت — بستانکار: بدهی به پرسنل' UNION ALL
  SELECT 'commission.pay', 'پرداخت سهم پرسنل', '2102', '1101',
         'تسویه بدهی به پرسنل از صندوق' UNION ALL
  SELECT 'purchase.receive', 'رسید کالا از تأمین‌کننده', '1120', '2101',
         'بدهکار: موجودی کالا — بستانکار: بدهی به تأمین‌کننده' UNION ALL
  SELECT 'purchase.pay', 'پرداخت به تأمین‌کننده', '2101', '1101', NULL UNION ALL
  SELECT 'inventory.consume', 'مصرف مواد در خدمت', '5101', '1120',
         'خروج مواد از انبار به بهای تمام‌شده خدمت' UNION ALL
  SELECT 'inventory.waste', 'ضایعات انبار', '6109', '1120', NULL UNION ALL
  SELECT 'expense.general', 'هزینه عمومی', '6190', '1101', NULL
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM acc_posting_rules WHERE acc_posting_rules.event_code = seed.event_code);

-- ===================================================================
-- دسترسی‌ها و تنظیمات
-- ===================================================================

-- نقش «حسابدار»: کسی که سند می‌زند ولی به عملیات سالن کاری ندارد.
-- جدا از ADMIN تعریف می‌شود تا بتوان دسترسی مالی را بدون دادن اختیارات
-- مدیریتی واگذار کرد.
INSERT INTO roles (slug, name, description, is_system) VALUES
  ('ACCOUNTANT', 'حسابدار', 'ثبت سند، دفاتر و گزارش‌های مالی', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO permissions (slug, name, module)
SELECT * FROM (
  SELECT 'accounting.view'   AS s, 'مشاهده حسابداری و دفتر کل' AS n, 'accounting' AS m UNION ALL
  SELECT 'accounting.post',        'ثبت سند حسابداری',          'accounting' UNION ALL
  SELECT 'accounting.manage',      'مدیریت دفتر حساب‌ها و قواعد', 'accounting' UNION ALL
  SELECT 'accounting.close',       'بستن و قفل دوره مالی',       'accounting'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug = 'accounting.view');

-- مدیر ارشد همه دسترسی‌های حسابداری را می‌گیرد
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.module = 'accounting'
 WHERE r.slug = 'SUPER_ADMIN'
   AND NOT EXISTS (
     SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- مدیر: همه به‌جز بستن دوره — بستن دوره تصمیم مالک است، نه عملیات روزمره
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug IN ('accounting.view', 'accounting.post', 'accounting.manage')
 WHERE r.slug = 'ADMIN'
   AND NOT EXISTS (
     SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- حسابدار: می‌بیند و سند می‌زند؛ تغییر کدینگ و بستن دوره با او نیست.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug IN ('accounting.view', 'accounting.post')
 WHERE r.slug = 'ACCOUNTANT'
   AND NOT EXISTS (
     SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- حسابدار باید امور مالی و گزارش‌ها را هم ببیند وگرنه نمی‌تواند سند را کنترل کند.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug IN ('finance.view', 'reports.view', 'dashboard.view')
 WHERE r.slug = 'ACCOUNTANT'
   AND NOT EXISTS (
     SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

-- حسابدار شعبه فقط می‌بیند
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM roles r
  JOIN permissions p ON p.slug = 'accounting.view'
 WHERE r.slug = 'BRANCH_MANAGER'
   AND NOT EXISTS (
     SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
   );

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'accounting_enabled', '1', 'BOOL', 'accounting', 'حسابداری دوطرفه فعال باشد', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'accounting_enabled');
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'accounting_auto_post', '1', 'BOOL', 'accounting', 'ثبت خودکار سند از فاکتور، پرداخت، پورسانت و انبار', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'accounting_auto_post');
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'accounting_entry_prefix', 'JE', 'STRING', 'accounting', 'پیشوند شماره سند حسابداری', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'accounting_entry_prefix');
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'accounting_fiscal_start_month', '1', 'INT', 'accounting', 'ماه شروع سال مالی (۱ = فروردین)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'accounting_fiscal_start_month');
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'accounting_lock_closed_periods', '1', 'BOOL', 'accounting', 'جلوگیری از ثبت سند در دوره بسته‌شده', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'accounting_lock_closed_periods');
