-- ---------------------------------------------------------------------------
-- ماژول Enterprise (موتور گردش کار و تأییدیه‌ها)
--
-- این فایل idempotent است: هر بار اجرا شود نتیجه یکسان می‌دهد.
-- اجرای آن به‌صورت خودکار توسط App\Services\EnterpriseSchemaService::ensure()
-- انجام می‌شود (اولین بازدید از /admin/workflow) و نیازی به دسترسی کنسول روی
-- هاست اشتراکی ندارد. اجرای دستی هم بی‌خطر است:
--   mysql -u USER -p DBNAME < database/modules/enterprise.sql
--
-- توجه: هیچ جدولی از database/schema.sql در اینجا بازتعریف یا تغییر داده
-- نمی‌شود؛ تنها سه جدول تازه برای درخواست‌ها، زنجیرهٔ تأیید و تاریخچه اضافه
-- می‌گردد. کلیدهای خارجی فقط میان جدول‌های همین ماژول تعریف شده‌اند تا
-- نصب روی پایگاه‌داده‌ای که کاربر یا شعبه‌اش حذف نرم شده باشد نشکند.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- 1) درخواست‌ها
--
-- هر ردیف یک درخواست واقعی سالن است: تخفیف بیش از سقف مجاز، بازپرداخت وجه،
-- تغییر قیمت خدمت، مرخصی پرسنل یا درخواست خرید. payload یک JSON کوچک است که
-- فیلدهای اختصاصی هر نوع را نگه می‌دارد (شمارهٔ فاکتور، تاریخ مرخصی، ...) تا
-- برای هر نوع جدید ستون تازه‌ای به جدول اضافه نشود.
-- current_step شمارهٔ گام فعالِ زنجیره است و همیشه با wf_request_steps هم‌خوان
-- نگه داشته می‌شود.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wf_requests (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_number  VARCHAR(25)     NOT NULL,
  type            ENUM('DISCOUNT','REFUND','PRICE_CHANGE','LEAVE','PURCHASE') NOT NULL,
  title           VARCHAR(160)    NOT NULL,
  description     VARCHAR(1000)   NULL,
  requester_id    INT UNSIGNED    NULL,
  branch_id       INT UNSIGNED    NULL,
  payload         TEXT            NULL,
  amount          DECIMAL(14,2)   NULL,
  status          ENUM('DRAFT','PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  current_step    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  reference_type  VARCHAR(40)     NULL,
  reference_id    BIGINT UNSIGNED NULL,
  submitted_at    DATETIME        NULL,
  closed_at       DATETIME        NULL,
  created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wfr_number (request_number),
  KEY idx_wfr_status (status, created_at),
  KEY idx_wfr_type (type, status),
  KEY idx_wfr_requester (requester_id),
  KEY idx_wfr_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2) زنجیرهٔ تأیید (مرتب)
--
-- هر درخواست یک یا چند گام دارد. step_order ترتیب را تعیین می‌کند و
-- role_slug می‌گوید چه نقشی مجاز به تصمیم‌گیری در آن گام است؛ approver_id پس
-- از تصمیم با کاربر واقعی پر می‌شود. کلید یکتای (request_id, step_order)
-- تضمین می‌کند دو گام هم‌شماره ساخته نشود.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wf_request_steps (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id  BIGINT UNSIGNED NOT NULL,
  step_order  TINYINT UNSIGNED NOT NULL,
  role_slug   VARCHAR(50)     NOT NULL,
  title       VARCHAR(120)    NULL,
  approver_id INT UNSIGNED    NULL,
  decision    ENUM('PENDING','APPROVED','REJECTED','SKIPPED') NOT NULL DEFAULT 'PENDING',
  comment     VARCHAR(500)    NULL,
  decided_at  DATETIME        NULL,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wfs_step (request_id, step_order),
  KEY idx_wfs_decision (decision, role_slug),
  CONSTRAINT fk_wfs_request FOREIGN KEY (request_id) REFERENCES wf_requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3) تاریخچهٔ کامل
--
-- هر رویدادِ درخواست (ثبت، ارسال، تأیید، رد، لغو، یادداشت) یک ردیف است؛
-- صفحهٔ جزئیات همین ردیف‌ها را به‌ترتیب نشان می‌دهد و هیچ رویدادی بازنویسی
-- نمی‌شود.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wf_request_history (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id  BIGINT UNSIGNED NOT NULL,
  step_id     BIGINT UNSIGNED NULL,
  user_id     INT UNSIGNED    NULL,
  action      VARCHAR(40)     NOT NULL,
  from_status VARCHAR(20)     NULL,
  to_status   VARCHAR(20)     NULL,
  comment     VARCHAR(500)    NULL,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_wfh_request (request_id, id),
  KEY idx_wfh_action (action, created_at),
  CONSTRAINT fk_wfh_request FOREIGN KEY (request_id) REFERENCES wf_requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
