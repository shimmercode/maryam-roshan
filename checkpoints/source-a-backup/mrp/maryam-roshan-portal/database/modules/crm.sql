-- ---------------------------------------------------------------------------
-- ماژول CRM (مدیریت ریزش / نظرسنجی / نظرات / تیکت / ارتباطات / صف انتظار)
--
-- این فایل idempotent است: هر بار اجرا شود نتیجه یکسان می‌دهد و توسط
-- App\Services\CrmSchemaService::ensure() در اولین بازدید از یکی از صفحات این
-- ماژول اجرا می‌شود (هاست اشتراکی، بدون دسترسی کنسول). اجرای دستی هم بی‌خطر است:
--   mysql -u USER -p DBNAME < database/modules/crm.sql
--
-- توجه: هیچ جدولی از database/schema.sql بازتعریف یا حذف نمی‌شود؛ فقط چند ستون
-- به جدول waitlist الحاق می‌گردد و چند ایندکس کمکی ساخته می‌شود.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- 1) ستون‌های صف انتظار
--
-- جدول waitlist در schema.sql اولویت، زمان اطلاع‌رسانی و نوبتِ ساخته‌شده را
-- نگه نمی‌دارد؛ صفحه «صف انتظار» به هر سه نیاز دارد. الحاق شرطی انجام می‌شود
-- (ALTER ... IF NOT EXISTS فقط در MariaDB هست) تا روی MySQL و MariaDB یکسان
-- کار کند.
-- ---------------------------------------------------------------------------
SET @sql := (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE waitlist ADD COLUMN priority ENUM('LOW','NORMAL','HIGH','URGENT') NOT NULL DEFAULT 'NORMAL' AFTER status",
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'waitlist' AND COLUMN_NAME = 'priority');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE waitlist ADD COLUMN notified_at DATETIME NULL DEFAULT NULL',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'waitlist' AND COLUMN_NAME = 'notified_at');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE waitlist ADD COLUMN appointment_id BIGINT UNSIGNED NULL DEFAULT NULL',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'waitlist' AND COLUMN_NAME = 'appointment_id');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE waitlist ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
  'DO 0') FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'waitlist' AND COLUMN_NAME = 'updated_at');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;

-- ---------------------------------------------------------------------------
-- 2) ایندکس‌های کمکی
--
-- صفحه مدیریت ریزش همیشه «آخرین محاسبه هر مشتری» را می‌خواند؛ بدون ایندکس
-- ترکیبی روی (customer_id, computed_at) این کوئری روی چند هزار مشتری کند
-- می‌شود. ساخت شرطی است چون CREATE INDEX IF NOT EXISTS در MySQL وجود ندارد.
-- ---------------------------------------------------------------------------
SET @sql := (SELECT IF(COUNT(*) = 0,
  'CREATE INDEX idx_crm_chp_customer_time ON churn_predictions (customer_id, computed_at)',
  'DO 0') FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'churn_predictions' AND INDEX_NAME = 'idx_crm_chp_customer_time');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'CREATE INDEX idx_crm_chs_customer_time ON customer_health_scores (customer_id, computed_at)',
  'DO 0') FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_health_scores' AND INDEX_NAME = 'idx_crm_chs_customer_time');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;

SET @sql := (SELECT IF(COUNT(*) = 0,
  'CREATE INDEX idx_crm_wl_status_created ON waitlist (status, created_at)',
  'DO 0') FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'waitlist' AND INDEX_NAME = 'idx_crm_wl_status_created');
PREPARE crm_stmt FROM @sql; EXECUTE crm_stmt; DEALLOCATE PREPARE crm_stmt;
