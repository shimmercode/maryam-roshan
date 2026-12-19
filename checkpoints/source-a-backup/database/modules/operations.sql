-- ---------------------------------------------------------------------------
-- ماژول عملیات زنده (تخته وضعیت زنده / منابع / حضور و غیاب / موتور رزرو)
--
-- این فایل idempotent است: هر بار اجرا شود نتیجه یکسان می‌دهد.
-- اجرای آن به‌صورت خودکار توسط App\Services\OperationsSchemaService::ensure()
-- انجام می‌شود (اولین بازدید از /admin/live یا /staff/work) و نیازی به دسترسی
-- کنسول روی هاست اشتراکی ندارد. اجرای دستی هم بی‌خطر است:
--   mysql -u USER -p DBNAME < database/modules/operations.sql
--
-- توجه: هیچ جدولی از database/schema.sql در اینجا بازتعریف نمی‌شود؛ تنها یک
-- جدول جدید برای تشخیص «تغییر وضعیت» منابع اضافه می‌شود و چند ستون به
-- booking_rules الحاق می‌گردد.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- 1) وضعیت آخرِ هر منبع (صندلی/اتاق/دستگاه)
--
-- تخته زنده در هر poll وضعیت واقعی را از appointments محاسبه می‌کند؛ این جدول
-- فقط «آخرین وضعیت دیده‌شده» را نگه می‌دارد تا گذارِ مشغول → آزاد دقیقاً یک بار
-- تشخیص داده شود و اعلان تکراری ساخته نشود. کلید اصلی روی resource_id تضمین
-- می‌کند که همزمانی چند poll هم رکورد تکراری نسازد.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ops_resource_state (
  resource_id        INT UNSIGNED    NOT NULL,
  state              ENUM('FREE','BUSY','OFFLINE') NOT NULL DEFAULT 'FREE',
  appointment_id     BIGINT UNSIGNED NULL,
  staff_id           INT UNSIGNED    NULL,
  changed_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_freed_at      DATETIME        NULL,
  freed_notified_at  DATETIME        NULL,
  updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (resource_id),
  KEY idx_ors_state (state, changed_at),
  CONSTRAINT fk_ors_resource FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2) ستون‌های موتور رزرو
--
-- booking_rules در schema.sql فقط بخشی از قواعد را دارد. ستون‌های زیر به شکل
-- شرطی (بدون وابستگی به ALTER ... IF NOT EXISTS که فقط در MariaDB هست) اضافه
-- می‌شوند تا روی MySQL و MariaDB یکسان کار کند.
-- ---------------------------------------------------------------------------
SET @sql := (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE booking_rules ADD COLUMN work_start TIME NOT NULL DEFAULT '09:00:00'",
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'work_start');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE booking_rules ADD COLUMN work_end TIME NOT NULL DEFAULT '21:00:00'",
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'work_end');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE booking_rules ADD COLUMN buffer_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'buffer_minutes');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE booking_rules ADD COLUMN max_concurrent_per_staff TINYINT UNSIGNED NOT NULL DEFAULT 1',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'max_concurrent_per_staff');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE booking_rules ADD COLUMN block_double_booking TINYINT(1) NOT NULL DEFAULT 1',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'block_double_booking');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE booking_rules ADD COLUMN auto_assign_specialist TINYINT(1) NOT NULL DEFAULT 0',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'auto_assign_specialist');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE booking_rules ADD COLUMN no_show_penalty_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_rules' AND COLUMN_NAME = 'no_show_penalty_amount');
PREPARE ops_stmt FROM @sql; EXECUTE ops_stmt; DEALLOCATE PREPARE ops_stmt;

-- قاعده پیش‌فرض سراسری (branch_id NULL) اگر وجود ندارد
INSERT INTO booking_rules (branch_id)
SELECT NULL FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM booking_rules br WHERE br.branch_id IS NULL);

-- ---------------------------------------------------------------------------
-- 3) آستانه‌های هشدار تخته زنده (در جدول settings موجود)
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ops_live_poll_seconds', '15', 'INT', 'operations', 'فاصله بروزرسانی تخته زنده (ثانیه)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ops_live_poll_seconds');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ops_overrun_minutes', '10', 'INT', 'operations', 'آستانه هشدار تأخیر پایان کار (دقیقه)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ops_overrun_minutes');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ops_idle_minutes', '20', 'INT', 'operations', 'آستانه هشدار بیکاری پرسنل (دقیقه)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ops_idle_minutes');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ops_waiting_minutes', '15', 'INT', 'operations', 'آستانه هشدار انتظار مشتری (دقیقه)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ops_waiting_minutes');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ops_no_checkin_minutes', '15', 'INT', 'operations', 'آستانه هشدار عدم ثبت ورود پرسنل (دقیقه)', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ops_no_checkin_minutes');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ops_notify_chair_free', '1', 'BOOL', 'operations', 'ارسال اعلان هنگام آزاد شدن صندلی', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ops_notify_chair_free');
