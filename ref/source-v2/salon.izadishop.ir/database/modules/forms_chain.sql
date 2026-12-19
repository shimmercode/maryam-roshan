-- ---------------------------------------------------------------------------
-- زنجیره فرم‌ها و بسته‌های قراردادی (Form Chain & Package Engine)
--
-- چرا این ماژول جدا از forms.sql است: موتور فرم «یک فرم» را می‌سازد، اما
-- الزام کارفرما این است که فرم‌ها به هم پیوسته باشند:
--
--   جدول مدیریت مشتریان ─► فرم ارزیابی عملکرد ─► جدول امتیازبندی و رتبه‌بندی
--                                   └────────────► صورتجلسه ارزیابی پرسنل
--
--   قرارداد مشارکت در منافع صندلی + الحاقیات + آیین‌نامه = یک «بسته قرارداد»
--
-- این پیوستگی داده است، نه کد: هر پیوند یک ردیف در form_chain_links با نگاشت
-- فیلدها (field_map) است. افزودن یک مرحله تازه = یک INSERT، نه تغییر کد.
--
-- idempotent: اجرای مکرر بی‌خطر است.
-- نصب خودکار: App\Services\Platform\ModuleSchema::ensure('forms')
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- 1) تعریف زنجیره‌ها
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_chains (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  code         VARCHAR(60)   NOT NULL,
  title        VARCHAR(160)  NOT NULL,
  description  VARCHAR(600)  NULL,
  -- CHAIN: مراحل پشت‌سرهم · PACKAGE: اجزای یک سند مرکب (قرارداد + الحاقیه + آیین‌نامه)
  kind         ENUM('CHAIN','PACKAGE') NOT NULL DEFAULT 'CHAIN',
  subject_type ENUM('STAFF','CUSTOMER','BRANCH','NONE') NOT NULL DEFAULT 'STAFF',
  is_active    TINYINT(1)    NOT NULL DEFAULT 1,
  sort_order   SMALLINT      NOT NULL DEFAULT 100,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chain_code (code),
  KEY idx_chain_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2) مراحل زنجیره
--
-- step_no ترتیب را می‌دهد. is_required یعنی بسته/زنجیره تا تکمیل این مرحله
-- «کامل» شمرده نمی‌شود — همان چیزی که در نوار پیشرفت به کاربر نشان داده می‌شود.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_chain_steps (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  chain_id    INT UNSIGNED  NOT NULL,
  step_no     SMALLINT      NOT NULL,
  form_code   VARCHAR(60)   NOT NULL,   -- به forms.code وصل است، نه id (seed پایدار)
  title       VARCHAR(160)  NULL,       -- برچسب مرحله؛ NULL = عنوان خود فرم
  is_required TINYINT(1)    NOT NULL DEFAULT 1,
  allow_many  TINYINT(1)    NOT NULL DEFAULT 0,  -- الحاقیه: چند نمونه در یک بسته
  hint        VARCHAR(400)  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chain_step (chain_id, step_no),
  KEY idx_chain_step_form (form_code),
  CONSTRAINT fk_fcs_chain FOREIGN KEY (chain_id) REFERENCES form_chains (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3) پیوند داده‌ای بین دو فرم — «خروجی این، ورودی آن»
--
-- field_map: {"source_key":"target_key", ...}
-- source: DATA (پاسخ‌ها) یا COMPUTED (خروجی محاسبه‌شده مثل امتیاز وزنی)
-- trigger_status: در چه وضعیتی از فرم مبدأ، انتقال مجاز است.
--
-- چرا کپی می‌کنیم و ارجاع نمی‌دهیم: فرم‌ها اسناد امضاشده‌اند. اگر صورتجلسه
-- به ارزیابی «ارجاع» بدهد و ارزیابی بعداً نسخه تازه بگیرد، متن صورتجلسه
-- امضاشده عوض می‌شود. پس مقدار در لحظه انتقال کپی و قفل می‌شود، و منشأ آن
-- در form_submissions.linked_id قابل ردیابی می‌ماند.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_chain_links (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  chain_id       INT UNSIGNED  NULL,       -- NULL = پیوند مستقل از زنجیره
  source_form    VARCHAR(60)   NOT NULL,
  target_form    VARCHAR(60)   NOT NULL,
  label          VARCHAR(160)  NOT NULL,   -- متن دکمه «مرحله بعد»
  field_map      LONGTEXT      NULL,       -- JSON
  source         ENUM('DATA','COMPUTED','BOTH') NOT NULL DEFAULT 'BOTH',
  trigger_status VARCHAR(20)   NOT NULL DEFAULT 'APPROVED',
  auto_create    TINYINT(1)    NOT NULL DEFAULT 0,  -- ۱ = خودکار پس از تأیید
  permission     VARCHAR(60)   NULL,
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  sort_order     SMALLINT      NOT NULL DEFAULT 100,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chain_link (source_form, target_form),
  KEY idx_fcl_source (source_form, is_active),
  KEY idx_fcl_chain (chain_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4) نمونه یک زنجیره/بسته برای یک پرسنل
--
-- مثال: «بسته قرارداد خانم الف، آذر ۱۴۰۴» یا «دوره ارزیابی پاییز ۱۴۰۴».
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_chain_instances (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  chain_id     INT UNSIGNED    NOT NULL,
  title        VARCHAR(200)    NULL,
  staff_id     INT UNSIGNED    NULL,
  customer_id  INT UNSIGNED    NULL,
  branch_id    INT UNSIGNED    NULL,
  period_start DATE            NULL,
  period_end   DATE            NULL,
  status       ENUM('OPEN','IN_PROGRESS','COMPLETE','CANCELLED') NOT NULL DEFAULT 'OPEN',
  created_by   INT UNSIGNED    NULL,
  created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at   DATETIME        NULL,
  PRIMARY KEY (id),
  KEY idx_fci_chain (chain_id, status),
  KEY idx_fci_staff (staff_id, status),
  CONSTRAINT fk_fci_chain FOREIGN KEY (chain_id) REFERENCES form_chains (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5) عضویت یک submission در یک نمونه زنجیره
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_chain_items (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  instance_id   BIGINT UNSIGNED NOT NULL,
  step_id       INT UNSIGNED    NULL,
  submission_id BIGINT UNSIGNED NOT NULL,
  source_id     BIGINT UNSIGNED NULL,   -- از کدام submission پیش‌خوان شد
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fcit (instance_id, submission_id),
  KEY idx_fcit_sub (submission_id),
  CONSTRAINT fk_fcit_inst FOREIGN KEY (instance_id) REFERENCES form_chain_instances (id) ON DELETE CASCADE,
  CONSTRAINT fk_fcit_sub  FOREIGN KEY (submission_id) REFERENCES form_submissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6) زنجیره ارزیابی پرسنل (الزام صریح کارفرما)
-- ---------------------------------------------------------------------------
INSERT INTO form_chains (code, title, description, kind, subject_type, sort_order)
SELECT 'staff_evaluation_cycle',
       'چرخه ارزیابی عملکرد پرسنل',
       'جدول مدیریت مشتریان ← فرم ارزیابی عملکرد ← جدول امتیازبندی و رتبه‌بندی ← صورتجلسه ارزیابی. خروجی هر مرحله ورودی مرحله بعد است.',
       'CHAIN', 'STAFF', 10
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM form_chains WHERE code = 'staff_evaluation_cycle');

INSERT INTO form_chain_steps (chain_id, step_no, form_code, title, is_required, allow_many, hint)
SELECT c.id, s.n, s.f, s.t, s.r, s.m, s.h
FROM form_chains c
JOIN (
  SELECT 1 AS n, 'customer_management_table' AS f, 'جدول مدیریت مشتریان' AS t, 1 AS r, 0 AS m,
         'گزارش دوره‌ای مشتریان؛ ورودی نخست زنجیره.' AS h UNION ALL
  SELECT 2, 'customer_journey_report', 'گزارش سفر مشتریان (مکمل)', 0, 1,
         'اختیاری؛ برای مستندسازی سفر تک‌تک مشتریان همان دوره.' UNION ALL
  SELECT 3, 'staff_performance_evaluation', 'فرم ارزیابی عملکرد پرسنل', 1, 0,
         'شاخص‌های عملکردی از جدول مدیریت مشتریان پیش‌خوان می‌شوند.' UNION ALL
  SELECT 4, 'evaluation_meeting_minutes', 'صورتجلسه ارزیابی عملکرد', 1, 0,
         'امتیاز، رتبه و اقدام مدیریتی از ارزیابی تأییدشده منتقل می‌شود.'
) AS s
WHERE c.code = 'staff_evaluation_cycle'
  AND NOT EXISTS (SELECT 1 FROM form_chain_steps x WHERE x.chain_id = c.id);

-- 6.1) پیوند: جدول مدیریت مشتریان ← فرم ارزیابی عملکرد
INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'customer_management_table', 'staff_performance_evaluation',
       'ایجاد فرم ارزیابی عملکرد از این گزارش',
       '{"period_from":"period_from","period_to":"period_to","line":"line"}',
       'DATA', 'APPROVED', 0, 'forms.create', 10
FROM form_chains c
WHERE c.code = 'staff_evaluation_cycle'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'customer_management_table'
       AND l.target_form = 'staff_performance_evaluation');

-- 6.2) پیوند: فرم ارزیابی عملکرد ← صورتجلسه ارزیابی
--      امتیاز و رتبه از computed_json می‌آیند (بند «جدول امتیازبندی و رتبه‌بندی»).
INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'staff_performance_evaluation', 'evaluation_meeting_minutes',
       'تشکیل صورتجلسه ارزیابی از این فرم',
       '{"period_from":"eval_period_from","period_to":"eval_period_to","evaluator_internal":"internal_manager_note","evaluator_salon":"manager_note","__submission_no":"linked_evaluation","__percent":"eval_score","__rank":"staff_rank","__outcome":"eval_outcome","__action":"actions_detail"}',
       'BOTH', 'APPROVED', 0, 'forms.approve', 20
FROM form_chains c
WHERE c.code = 'staff_evaluation_cycle'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'staff_performance_evaluation'
       AND l.target_form = 'evaluation_meeting_minutes');

-- 6.3) پیوند مکمل: سفر مشتری ← جدول مدیریت مشتریان (همان دوره و لاین)
INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'customer_journey_report', 'customer_management_table',
       'انتقال به جدول مدیریت مشتریان',
       '{"line":"line"}',
       'DATA', 'SUBMITTED', 0, 'forms.create', 5
FROM form_chains c
WHERE c.code = 'staff_evaluation_cycle'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'customer_journey_report'
       AND l.target_form = 'customer_management_table');

-- ---------------------------------------------------------------------------
-- 7) بسته قرارداد مشارکت (قرارداد + الحاقیات + آیین‌نامه)
-- ---------------------------------------------------------------------------
INSERT INTO form_chains (code, title, description, kind, subject_type, sort_order)
SELECT 'partnership_contract_package',
       'بسته قرارداد مشارکت در منافع صندلی',
       'قرارداد مشارکت + الحاقیات + آیین‌نامه داخلی؛ طبق ماده ۱ قرارداد، آیین‌نامه جزء لاینفک است و بسته بدون آن کامل نیست.',
       'PACKAGE', 'STAFF', 20
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM form_chains WHERE code = 'partnership_contract_package');

INSERT INTO form_chain_steps (chain_id, step_no, form_code, title, is_required, allow_many, hint)
SELECT c.id, s.n, s.f, s.t, s.r, s.m, s.h
FROM form_chains c
JOIN (
  SELECT 1 AS n, 'chair_partnership_contract' AS f, 'قرارداد مشارکت در منافع صندلی' AS t, 1 AS r, 0 AS m,
         'سند اصلی بسته.' AS h UNION ALL
  SELECT 2, 'salon_regulations', 'آیین‌نامه داخلی سالن', 1, 0,
         'جزء لاینفک قرارداد (ماده ۱ و ماده ۲۴ آیین‌نامه).' UNION ALL
  SELECT 3, 'contract_addendum', 'الحاقیه‌ها', 0, 1,
         'هر تغییر بعدی در مفاد قرارداد، یک الحاقیه در همین بسته است.'
) AS s
WHERE c.code = 'partnership_contract_package'
  AND NOT EXISTS (SELECT 1 FROM form_chain_steps x WHERE x.chain_id = c.id);

INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'chair_partnership_contract', 'salon_regulations',
       'ابلاغ آیین‌نامه به همین پرسنل',
       '{"contract_date":"ack_date"}',
       'DATA', 'SUBMITTED', 0, 'forms.create', 10
FROM form_chains c
WHERE c.code = 'partnership_contract_package'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'chair_partnership_contract'
       AND l.target_form = 'salon_regulations');

INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'chair_partnership_contract', 'contract_addendum',
       'افزودن الحاقیه به این قرارداد',
       '{"__submission_no":"parent_contract","beauty_line":"subject","share_second":"new_share_second"}',
       'DATA', 'APPROVED', 0, 'forms.create', 20
FROM form_chains c
WHERE c.code = 'partnership_contract_package'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'chair_partnership_contract'
       AND l.target_form = 'contract_addendum');

-- تسویه حساب پس از قرارداد — همان درصد سهم، بدون تایپ دوباره.
INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT NULL, 'chair_partnership_contract', 'settlement_form',
       'ایجاد فرم تسویه حساب برای این قرارداد',
       '{"share_second":"share_percent","tax_share_of_income":"__none"}',
       'DATA', 'APPROVED', 0, 'forms.create', 30
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM form_chain_links l
   WHERE l.source_form = 'chair_partnership_contract'
     AND l.target_form = 'settlement_form');

-- ---------------------------------------------------------------------------
-- 8) بسته قرارداد اجاره (اجاره + آیین‌نامه)
-- ---------------------------------------------------------------------------
INSERT INTO form_chains (code, title, description, kind, subject_type, sort_order)
SELECT 'rental_contract_package',
       'بسته قرارداد اجاره',
       'قرارداد اجاره صندلی/اتاق کار + آیین‌نامه داخلی (ماده ۲۵ آیین‌نامه).',
       'PACKAGE', 'STAFF', 30
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM form_chains WHERE code = 'rental_contract_package');

INSERT INTO form_chain_steps (chain_id, step_no, form_code, title, is_required, allow_many, hint)
SELECT c.id, s.n, s.f, s.t, s.r, s.m, s.h
FROM form_chains c
JOIN (
  SELECT 1 AS n, 'rental_contract' AS f, 'قرارداد اجاره' AS t, 1 AS r, 0 AS m, 'سند اصلی بسته.' AS h UNION ALL
  SELECT 2, 'salon_regulations', 'آیین‌نامه داخلی سالن', 1, 0, 'جزء لاینفک قرارداد اجاره.' UNION ALL
  SELECT 3, 'contract_addendum', 'الحاقیه‌ها', 0, 1, 'تغییرات بعدی مفاد اجاره.'
) AS s
WHERE c.code = 'rental_contract_package'
  AND NOT EXISTS (SELECT 1 FROM form_chain_steps x WHERE x.chain_id = c.id);

INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'rental_contract', 'salon_regulations',
       'ابلاغ آیین‌نامه به همین پرسنل',
       '{"contract_date":"ack_date"}',
       'DATA', 'SUBMITTED', 0, 'forms.create', 10
FROM form_chains c
WHERE c.code = 'rental_contract_package'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'rental_contract' AND l.target_form = 'salon_regulations');

-- ---------------------------------------------------------------------------
-- 9) مسیر استخدام: درخواست همکاری ← قرارداد
-- ---------------------------------------------------------------------------
INSERT INTO form_chains (code, title, description, kind, subject_type, sort_order)
SELECT 'hiring_pipeline',
       'مسیر جذب و استخدام',
       'فرم درخواست همکاری ← قرارداد مشارکت یا اجاره ← آیین‌نامه.',
       'CHAIN', 'NONE', 40
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM form_chains WHERE code = 'hiring_pipeline');

INSERT INTO form_chain_steps (chain_id, step_no, form_code, title, is_required, allow_many, hint)
SELECT c.id, s.n, s.f, s.t, s.r, s.m, s.h
FROM form_chains c
JOIN (
  SELECT 1 AS n, 'job_application' AS f, 'فرم درخواست همکاری' AS t, 1 AS r, 0 AS m,
         'نقطه ورود؛ هنوز به پرسنل وصل نیست.' AS h UNION ALL
  SELECT 2, 'chair_partnership_contract', 'قرارداد مشارکت در منافع', 0, 0,
         'در صورت تأیید درخواست و انتخاب نوع همکاری مشارکتی.' UNION ALL
  SELECT 3, 'rental_contract', 'قرارداد اجاره', 0, 0,
         'در صورت انتخاب نوع همکاری اجاره‌ای.'
) AS s
WHERE c.code = 'hiring_pipeline'
  AND NOT EXISTS (SELECT 1 FROM form_chain_steps x WHERE x.chain_id = c.id);

INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'job_application', 'chair_partnership_contract',
       'تبدیل به قرارداد مشارکت',
       '{"first_name":"first_name","last_name":"last_name","father_name":"father_name","national_id":"national_id","birth_date":"birth_date","mobile":"phone","address":"address","beauty_line":"beauty_line","expected_share":"share_second"}',
       'DATA', 'APPROVED', 0, 'forms.approve', 10
FROM form_chains c
WHERE c.code = 'hiring_pipeline'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'job_application' AND l.target_form = 'chair_partnership_contract');

INSERT INTO form_chain_links
  (chain_id, source_form, target_form, label, field_map, source, trigger_status, auto_create, permission, sort_order)
SELECT c.id, 'job_application', 'rental_contract',
       'تبدیل به قرارداد اجاره',
       '{"national_id":"national_id","beauty_line":"beauty_line"}',
       'DATA', 'APPROVED', 0, 'forms.approve', 20
FROM form_chains c
WHERE c.code = 'hiring_pipeline'
  AND NOT EXISTS (
    SELECT 1 FROM form_chain_links l
     WHERE l.source_form = 'job_application' AND l.target_form = 'rental_contract');

-- ---------------------------------------------------------------------------
-- 10) تنظیمات زنجیره — هیچ رفتاری Hard-Code نیست
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_chain_enabled', '1', 'BOOL', 'forms', 'فعال بودن زنجیره فرم‌ها', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_chain_enabled');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_chain_autocreate', '0', 'BOOL', 'forms', 'ایجاد خودکار مرحله بعد پس از تأیید', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_chain_autocreate');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_panel_mode', 'PANEL', 'STRING', 'forms', 'حالت تکمیل فرم (PANEL کشویی یا PAGE صفحه کامل)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_panel_mode');
