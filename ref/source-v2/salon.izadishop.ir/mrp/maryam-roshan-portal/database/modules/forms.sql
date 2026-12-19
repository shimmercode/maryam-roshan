-- ---------------------------------------------------------------------------
-- ماژول فرم‌ها (Forms Engine) — بندهای ۳۳ تا ۴۰ سند الزامات
--
-- idempotent: اجرای مکرر بی‌خطر است.
-- نصب خودکار: App\Services\Platform\ModuleSchema::ensure('forms')
-- اجرای دستی:  mysql -u USER -p DBNAME < database/modules/forms.sql
--
-- مدل داده در یک نگاه:
--   forms                    تعریف فرم (عنوان، دسته، مالکیت، قواعد)
--   form_versions            هر نسخه یک schema JSON تغییرناپذیر دارد
--   form_submissions         یک نمونهٔ پرشده از یک نسخه، متصل به پرسنل/مشتری
--   form_submission_history  رد ممیزی تغییر وضعیت و داده (append-only)
--   form_workflow_transitions انتقال‌های مجاز — داده‌محور، نه if/else در کد
--
-- چرا schema به‌صورت JSON؟ چون فرم‌های اداری سالن (قرارداد، ارزیابی، تسویه)
-- مرتب فیلد کم و زیاد می‌کنند. اگر هر فرم یک جدول بود، هر تغییر یک migration
-- می‌خواست — که روی هاست اشتراکی بدون کنسول عملاً ناممکن است. در عوض داده در
-- form_submissions.data ذخیره و با schema همان نسخه اعتبارسنجی می‌شود، پس
-- فرم‌های قدیمی هرگز با تغییر تعریف جدید خراب نمی‌شوند.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- 1) تعریف فرم
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forms (
  id               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  code             VARCHAR(60)     NOT NULL,           -- شناسه ماشینی پایدار
  title            VARCHAR(160)    NOT NULL,
  description      VARCHAR(600)    NULL,
  category         ENUM('EVALUATION','CONTRACT','HR','FINANCE','OPERATIONS','OTHER')
                                   NOT NULL DEFAULT 'OTHER',
  -- فرم به چه چیزی وصل می‌شود؛ STAFF یعنی انتخاب پرسنل پیش از تکمیل اجباری است (بند ۳۵)
  subject_type     ENUM('STAFF','CUSTOMER','BRANCH','NONE') NOT NULL DEFAULT 'STAFF',
  is_active        TINYINT(1)      NOT NULL DEFAULT 1,
  -- آیا چند نمونه از این فرم برای یک پرسنل مجاز است؟ (قرارداد: خیر، ارزیابی ماهانه: بله)
  allow_multiple   TINYINT(1)      NOT NULL DEFAULT 1,
  requires_approval TINYINT(1)     NOT NULL DEFAULT 1,
  -- permission لازم برای تکمیل؛ NULL یعنی قاعدهٔ پیش‌فرض ماژول
  fill_permission  VARCHAR(60)     NULL,
  icon             VARCHAR(40)     NULL,
  sort_order       SMALLINT        NOT NULL DEFAULT 100,
  current_version  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_by       INT UNSIGNED    NULL,
  updated_by       INT UNSIGNED    NULL,
  created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at       DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_forms_code (code),
  KEY idx_forms_category (category, is_active),
  KEY idx_forms_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2) نسخه‌های فرم — schema تغییرناپذیر
--
-- پس از آنکه نسخه‌ای حتی یک submission داشته باشد، ویرایش نمی‌شود؛ نسخهٔ تازه
-- ساخته می‌شود. این تنها راه حفظ اعتبار قانونی فرم‌های امضاشده است.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_versions (
  id           BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  form_id      INT UNSIGNED      NOT NULL,
  version      SMALLINT UNSIGNED NOT NULL,
  -- schema: [{key,label,type,required,options[],min,max,help,section,width,formula}]
  schema_json  LONGTEXT          NOT NULL,
  change_note  VARCHAR(400)      NULL,
  is_locked    TINYINT(1)        NOT NULL DEFAULT 0,  -- ۱ به‌محض اولین submission
  created_by   INT UNSIGNED      NULL,
  created_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_form_version (form_id, version),
  KEY idx_fv_form (form_id),
  CONSTRAINT fk_fv_form FOREIGN KEY (form_id) REFERENCES forms (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3) نمونه‌های پرشده
--
-- staff_id: بند ۳۵ — «این فرم مربوط به کدام پرسنل است؟» پیش از تکمیل پرسیده
-- می‌شود و بخشی از رکورد است، نه یک فیلد داخل JSON، چون روی آن JOIN و
-- Permission Scope اعمال می‌کنیم.
--
-- ستون‌های linked_*: بند ۳۹ — فرم‌ها جزیره‌ای نیستند. زنجیرهٔ ارزیابی با همین
-- ستون‌ها به هم وصل می‌شود، بدون Copy/Paste دستی.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_submissions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  submission_no   VARCHAR(30)     NOT NULL,            -- FRM-1405-000123
  form_id         INT UNSIGNED    NOT NULL,
  version_id      BIGINT UNSIGNED NOT NULL,
  staff_id        INT UNSIGNED    NULL,
  customer_id     INT UNSIGNED    NULL,
  branch_id       INT UNSIGNED    NULL,
  -- دورهٔ مرجع (ارزیابی ماهانه، تسویهٔ فصلی)؛ میلادی ذخیره، شمسی نمایش
  period_start    DATE            NULL,
  period_end      DATE            NULL,
  title           VARCHAR(200)    NULL,                -- عنوان خوانا برای فهرست
  data_json       LONGTEXT        NULL,                -- پاسخ‌ها
  computed_json   LONGTEXT        NULL,                -- خروجی محاسبه‌شده (امتیاز وزنی و ...)
  status          ENUM('DRAFT','IN_PROGRESS','SUBMITTED','UNDER_REVIEW',
                       'APPROVED','REJECTED','NEEDS_REVISION','ARCHIVED')
                                  NOT NULL DEFAULT 'DRAFT',
  -- اتصال به سایر رکوردها (بند ۳۹)
  linked_type     VARCHAR(40)     NULL,                -- 'form_submission' | 'contract' | ...
  linked_id       BIGINT UNSIGNED NULL,
  submitted_at    DATETIME        NULL,
  submitted_by    INT UNSIGNED    NULL,
  reviewed_at     DATETIME        NULL,
  reviewed_by     INT UNSIGNED    NULL,
  approved_at     DATETIME        NULL,
  approved_by     INT UNSIGNED    NULL,
  review_comment  VARCHAR(1000)   NULL,
  locked          TINYINT(1)      NOT NULL DEFAULT 0,  -- پس از تأیید، داده قفل است
  created_by      INT UNSIGNED    NULL,
  updated_by      INT UNSIGNED    NULL,
  created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at      DATETIME        NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_submission_no (submission_no),
  KEY idx_fs_form (form_id, status),
  KEY idx_fs_staff (staff_id, status),
  KEY idx_fs_customer (customer_id),
  KEY idx_fs_status (status, created_at),
  KEY idx_fs_period (period_start, period_end),
  KEY idx_fs_linked (linked_type, linked_id),
  CONSTRAINT fk_fs_form    FOREIGN KEY (form_id)    REFERENCES forms (id),
  CONSTRAINT fk_fs_version FOREIGN KEY (version_id) REFERENCES form_versions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4) تاریخچه — append-only، هرگز UPDATE/DELETE نمی‌شود
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_submission_history (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  submission_id BIGINT UNSIGNED NOT NULL,
  action        VARCHAR(40)     NOT NULL,   -- CREATED/SAVED/SUBMITTED/APPROVED/...
  from_status   VARCHAR(20)     NULL,
  to_status     VARCHAR(20)     NULL,
  comment       VARCHAR(1000)   NULL,
  snapshot_json LONGTEXT        NULL,       -- داده در لحظهٔ تغییر (برای بازگردانی نسخه)
  actor_id      INT UNSIGNED    NULL,
  actor_name    VARCHAR(160)    NULL,       -- نگهداری نام حتی اگر کاربر بعداً حذف شود
  ip            VARCHAR(45)     NULL,
  user_agent    VARCHAR(255)    NULL,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_fsh_submission (submission_id, created_at),
  CONSTRAINT fk_fsh_submission FOREIGN KEY (submission_id)
    REFERENCES form_submissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5) موتور گردش کار — انتقال‌های مجاز به‌صورت داده (بند ۴۰)
--
-- افزودن یک وضعیت یا مسیر تازه = یک INSERT، نه تغییر کد.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS form_workflow_transitions (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  form_id         INT UNSIGNED  NULL,       -- NULL = قاعدهٔ سراسری پیش‌فرض
  from_status     VARCHAR(20)   NOT NULL,
  to_status       VARCHAR(20)   NOT NULL,
  action_label    VARCHAR(60)   NOT NULL,   -- متن دکمه
  permission      VARCHAR(60)   NULL,       -- NULL = هرکس که به فرم دسترسی دارد
  requires_comment TINYINT(1)   NOT NULL DEFAULT 0,
  -- آیا صاحب فرم (همان پرسنل) می‌تواند این انتقال را انجام دهد؟
  owner_allowed   TINYINT(1)    NOT NULL DEFAULT 0,
  sort_order      SMALLINT      NOT NULL DEFAULT 100,
  is_active       TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_transition (form_id, from_status, to_status),
  KEY idx_fwt_from (from_status, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6) انتقال‌های پیش‌فرض سراسری (form_id = NULL)
--    مسیر: DRAFT → IN_PROGRESS → SUBMITTED → UNDER_REVIEW → APPROVED → ARCHIVED
--    و در صورت ایراد: UNDER_REVIEW → NEEDS_REVISION → DRAFT
-- ---------------------------------------------------------------------------
INSERT INTO form_workflow_transitions
  (form_id, from_status, to_status, action_label, permission, requires_comment, owner_allowed, sort_order)
SELECT * FROM (
  SELECT NULL AS f, 'DRAFT'          AS a, 'IN_PROGRESS'    AS b, 'شروع تکمیل'      AS c, NULL AS d, 0 AS e, 1 AS g, 10 AS h UNION ALL
  SELECT NULL, 'DRAFT',          'SUBMITTED',      'ارسال برای بررسی', NULL,             0, 1, 20 UNION ALL
  SELECT NULL, 'IN_PROGRESS',    'SUBMITTED',      'ارسال برای بررسی', NULL,             0, 1, 20 UNION ALL
  SELECT NULL, 'SUBMITTED',      'UNDER_REVIEW',   'شروع بررسی',       'forms.approve',  0, 0, 30 UNION ALL
  SELECT NULL, 'SUBMITTED',      'NEEDS_REVISION', 'نیازمند اصلاح',    'forms.approve',  1, 0, 40 UNION ALL
  SELECT NULL, 'UNDER_REVIEW',   'APPROVED',       'تأیید نهایی',      'forms.approve',  0, 0, 50 UNION ALL
  SELECT NULL, 'UNDER_REVIEW',   'REJECTED',       'رد فرم',           'forms.approve',  1, 0, 60 UNION ALL
  SELECT NULL, 'UNDER_REVIEW',   'NEEDS_REVISION', 'نیازمند اصلاح',    'forms.approve',  1, 0, 70 UNION ALL
  SELECT NULL, 'NEEDS_REVISION', 'DRAFT',          'بازگشت به پیش‌نویس', NULL,           0, 1, 80 UNION ALL
  SELECT NULL, 'REJECTED',       'DRAFT',          'بازگشایی',         'forms.approve',  1, 0, 85 UNION ALL
  SELECT NULL, 'APPROVED',       'ARCHIVED',       'بایگانی',          'forms.approve',  0, 0, 90
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM form_workflow_transitions WHERE form_id IS NULL);

-- ---------------------------------------------------------------------------
-- 7) Permissionهای ماژول فرم‌ها (بند ۴۲)
-- ---------------------------------------------------------------------------
INSERT INTO permissions (slug, name, module)
SELECT * FROM (
  SELECT 'forms.view'    AS s, 'مشاهده فرم‌ها'          AS n, 'forms' AS m UNION ALL
  SELECT 'forms.create',      'ایجاد فرم و نمونه جدید',      'forms' UNION ALL
  SELECT 'forms.edit',        'ویرایش فرم و نمونه',          'forms' UNION ALL
  SELECT 'forms.approve',     'بررسی و تأیید فرم',           'forms' UNION ALL
  SELECT 'forms.delete',      'حذف و بایگانی فرم',           'forms' UNION ALL
  SELECT 'forms.design',      'طراحی و نسخه‌گذاری فرم',      'forms'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug = 'forms.view');

-- SUPER_ADMIN و ADMIN همهٔ permissionهای فرم را می‌گیرند.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug IN ('SUPER_ADMIN', 'ADMIN') AND p.module = 'forms';

-- پرسنل فقط می‌بیند و پیش‌نویس خودش را می‌سازد/ویرایش می‌کند؛ تأیید هرگز.
-- (محدود کردن به «فقط فرم‌های خودش» در لایهٔ Scope کوئری انجام می‌شود، نه اینجا.)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug = 'SPECIALIST' AND p.slug IN ('forms.view', 'forms.create', 'forms.edit');

-- ---------------------------------------------------------------------------
-- 8) تنظیمات ماژول — هیچ عددی در کد Hard-Code نیست (بند ۵۰)
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_number_prefix', 'FRM', 'STRING', 'forms', 'پیشوند شماره فرم', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_number_prefix');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_autosave_seconds', '45', 'INT', 'forms', 'فاصله ذخیره خودکار پیش‌نویس (ثانیه)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_autosave_seconds');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_staff_edit_after_submit', '0', 'BOOL', 'forms', 'اجازه ویرایش پرسنل پس از ارسال', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_staff_edit_after_submit');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'forms_history_retention_days', '3650', 'INT', 'forms', 'مدت نگهداری تاریخچه فرم (روز)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'forms_history_retention_days');
