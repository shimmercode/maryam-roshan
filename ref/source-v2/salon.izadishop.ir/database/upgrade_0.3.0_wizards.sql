-- =============================================================================
-- ارتقا به نسخه ۰.۳.۰ — جادوگر ارتقای وب + جادوگر ورود اطلاعات اکسل
-- idempotent: اجرای چندباره بدون خطا (هر بخش IF NOT EXISTS).
-- =============================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- ۱) دفتر مهاجرت‌های هسته — جادوگر ارتقا برای «اجرای دوباره نشدن» مهاجرت‌های
--    موفق از این جدول می‌خواند؛ نشانگرهای فایلی قدیمی یک‌بار به آن منتقل می‌شوند.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS schema_migrations (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(191) NOT NULL,
  checksum     CHAR(64)     NOT NULL DEFAULT '',
  status       ENUM('APPLIED','FAILED') NOT NULL DEFAULT 'APPLIED',
  applied_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  duration_ms  INT UNSIGNED NOT NULL DEFAULT 0,
  error        VARCHAR(500) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY um_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- ۲) دسته‌های ورود اطلاعات قدیمی (اکسل/CSV) — جادوگر ورود اطلاعات
--    سطح اول جلوگیری از تکرار: hash فایل (file_sha256)
--    سطح دوم: کلید منطقی رکورد داخل mapping/checkpoint (بر پایه ساختار واقعی)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS legacy_import_batches (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_key         CHAR(36)        NOT NULL,
  input_type        ENUM('TRANSACTIONS','CUSTOMER_BEHAVIOR','TRANSACTION_DETAILS') NOT NULL,
  original_filename VARCHAR(255)    NOT NULL,
  stored_path       VARCHAR(500)    NOT NULL,
  file_ext          VARCHAR(10)     NOT NULL,
  file_sha256       CHAR(64)        NOT NULL,
  file_size         BIGINT UNSIGNED NOT NULL DEFAULT 0,
  mapping           JSON            NULL,
  rows_read         INT UNSIGNED    NOT NULL DEFAULT 0,
  rows_imported     INT UNSIGNED    NOT NULL DEFAULT 0,
  rows_duplicate    INT UNSIGNED    NOT NULL DEFAULT 0,
  rows_invalid      INT UNSIGNED    NOT NULL DEFAULT 0,
  rows_quarantined  INT UNSIGNED    NOT NULL DEFAULT 0,
  rows_error        INT UNSIGNED    NOT NULL DEFAULT 0,
  status            ENUM('UPLOADED','AWAITING_CONFIRMATION','RUNNING','PAUSED','COMPLETED','FAILED','CANCELLED') NOT NULL DEFAULT 'UPLOADED',
  checkpoint        JSON            NULL,
  quarantine_path   VARCHAR(500)    NULL,
  error_summary     VARCHAR(1000)   NULL,
  confirmed_by      INT UNSIGNED    NULL,
  confirmed_at      DATETIME        NULL,
  started_at        DATETIME        NULL,
  finished_at       DATETIME        NULL,
  created_by        INT UNSIGNED    NULL,
  created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ub_batch_key (batch_key),
  KEY ub_file_sha (file_sha256),
  KEY ub_status (status),
  KEY ub_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
