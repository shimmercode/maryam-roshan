-- ---------------------------------------------------------------------------
-- ماژول Platform — تنظیمات شخصی کاربر (Theme و ترجیحات رابط کاربری)
--
-- idempotent: اجرای مکرر بی‌خطر است.
-- نصب خودکار: App\Services\Platform\ModuleSchema::ensure('platform')
-- اجرای دستی:  mysql -u USER -p DBNAME < database/modules/platform.sql
--
-- چرا جدول جدا و نه ستون روی users؟ چون ترجیحات رابط کاربری با سرعت زیادی
-- رشد می‌کنند (theme، چگالی جدول، ستون‌های پین‌شده، صفحه شروع) و نباید هر بار
-- جدول حساس users را تغییر دهیم. ساختار key/value است تا افزودن ترجیح تازه
-- هیچ migration نخواهد.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS user_preferences (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED    NOT NULL,
  pref_key    VARCHAR(60)     NOT NULL,
  pref_value  VARCHAR(500)    NULL,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_userpref (user_id, pref_key),
  KEY idx_userpref_user (user_id),
  CONSTRAINT fk_userpref_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- تنظیمات ظاهری سطح سامانه (پیش‌فرض برای کاربری که هنوز انتخابی نکرده است)
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ui_default_theme', 'system', 'STRING', 'appearance', 'حالت نمایش پیش‌فرض (light/dark/system)', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ui_default_theme');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ui_allow_theme_switch', '1', 'BOOL', 'appearance', 'اجازه تغییر حالت نمایش به کاربران', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ui_allow_theme_switch');

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ui_table_density', 'comfortable', 'STRING', 'appearance', 'چگالی پیش‌فرض جدول‌ها (compact/comfortable)', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = 'ui_table_density');
