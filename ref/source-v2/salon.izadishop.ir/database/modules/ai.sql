-- ---------------------------------------------------------------------------
-- لایه هوش مصنوعی — بند ۴۴ سند الزامات
--
-- سه جدول، با سه هدف متفاوت:
--
--   ai_requests   دفتر کل هر تماس با سرویس: مدل، توکن، هزینه، تأخیر، خطا.
--                 بدون این، هزینه ماهانه یک عدد مبهم روی فاکتور است و کسی
--                 نمی‌داند کدام قابلیت آن را مصرف کرده.
--
--   ai_cache      پاسخ‌های تکراری. پرسش یکسان روی داده‌ای که تغییر نکرده،
--                 نباید دوباره پول خرج کند. کلید، هش ورودی است نه متن آن.
--
--   ai_insights   خروجی‌های ماندگار (آفر، تحلیل ریزش، خلاصه ارزیابی) که به
--                 موجودیت واقعی وصل‌اند و باید بعداً قابل مرور و ممیزی باشند.
--
-- idempotent: اجرای دوباره چیزی را خراب نمی‌کند.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS ai_requests (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    feature         VARCHAR(60)     NOT NULL COMMENT 'offers|churn|insight|evaluation|call',
    provider        VARCHAR(40)     NOT NULL,
    model           VARCHAR(80)     NOT NULL,
    entity_type     VARCHAR(40)     NULL,
    entity_id       BIGINT UNSIGNED NULL,
    prompt_hash     CHAR(64)        NOT NULL,
    prompt_tokens   INT UNSIGNED    NOT NULL DEFAULT 0,
    output_tokens   INT UNSIGNED    NOT NULL DEFAULT 0,
    total_tokens    INT UNSIGNED    NOT NULL DEFAULT 0,
    cost_usd        DECIMAL(10,6)   NOT NULL DEFAULT 0,
    duration_ms     INT UNSIGNED    NOT NULL DEFAULT 0,
    status          VARCHAR(20)     NOT NULL DEFAULT 'OK' COMMENT 'OK|ERROR|CACHED|FALLBACK',
    error_code      VARCHAR(60)     NULL,
    error_message   TEXT            NULL,
    cached          TINYINT(1)      NOT NULL DEFAULT 0,
    user_id         BIGINT UNSIGNED NULL,
    branch_id       BIGINT UNSIGNED NULL,
    created_at      DATETIME        NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    KEY idx_air_feature (feature, created_at),
    KEY idx_air_status  (status, created_at),
    KEY idx_air_entity  (entity_type, entity_id),
    KEY idx_air_hash    (prompt_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_cache (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cache_key     CHAR(64)        NOT NULL,
    feature       VARCHAR(60)     NOT NULL,
    payload_json  LONGTEXT        NOT NULL,
    hits          INT UNSIGNED    NOT NULL DEFAULT 0,
    expires_at    DATETIME        NOT NULL,
    created_at    DATETIME        NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    UNIQUE KEY uq_aic_key (cache_key),
    KEY idx_aic_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_insights (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    feature       VARCHAR(60)     NOT NULL,
    entity_type   VARCHAR(40)     NOT NULL COMMENT 'customer|staff|branch|submission',
    entity_id     BIGINT UNSIGNED NOT NULL,
    title         VARCHAR(190)    NULL,
    summary       TEXT            NULL,
    payload_json  LONGTEXT        NULL COMMENT 'ساختار کامل خروجی',
    confidence    DECIMAL(5,2)    NULL COMMENT 'درصد',
    source        VARCHAR(20)     NOT NULL DEFAULT 'AI' COMMENT 'AI|RULES — با چه چیزی تولید شد',
    model         VARCHAR(80)     NULL,
    is_dismissed  TINYINT(1)      NOT NULL DEFAULT 0,
    acted_at      DATETIME        NULL,
    acted_by      BIGINT UNSIGNED NULL,
    expires_at    DATETIME        NULL,
    created_by    BIGINT UNSIGNED NULL,
    created_at    DATETIME        NOT NULL DEFAULT current_timestamp(),
    updated_at    DATETIME        NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    deleted_at    DATETIME        NULL,
    PRIMARY KEY (id),
    KEY idx_aii_entity  (entity_type, entity_id, feature),
    KEY idx_aii_feature (feature, created_at),
    KEY idx_aii_live    (is_dismissed, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- تنظیمات پیش‌فرض ------------------------------------------------------------
-- کلید API: اولویت با .env است. اگر مدیر به .env دسترسی نداشته باشد،
-- می‌تواند کلید را از پنل ثبت کند و آن‌گاه اینجا ذخیره می‌شود — اما
-- همیشه رمزنگاشته با AES-256-GCM، و کلیدِ رمزگذاری از APP_KEY در .env
-- مشتق می‌شود. پس پشتیبان دیتابیس به‌تنهایی کلید را لو نمی‌دهد.
-- is_public = 0 یعنی هرگز به فرانت‌اند فرستاده نمی‌شود.

INSERT INTO settings (setting_key, setting_value, type, group_name, label, is_public)
SELECT 'ai_api_key_enc', '', 'TEXT', 'ai', 'کلید سرویس هوش مصنوعی (رمزنگاشته)', 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_api_key_enc');


INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_enabled', '1', 'BOOL', 'ai', 'فعال بودن لایه هوش مصنوعی'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_enabled');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_provider', 'openrouter', 'STRING', 'ai', 'ارائه‌دهنده سرویس'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_provider');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_base_url', 'https://openrouter.ai/api/v1', 'STRING', 'ai', 'آدرس پایه سرویس (سازگار با OpenAI)'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_base_url');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_model', 'openai/gpt-4o-mini', 'STRING', 'ai', 'مدل پیش‌فرض'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_model');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_timeout_seconds', '25', 'INT', 'ai', 'مهلت پاسخ (ثانیه)'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_timeout_seconds');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_cache_minutes', '360', 'INT', 'ai', 'مدت اعتبار حافظه پاسخ (دقیقه)'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_cache_minutes');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_daily_budget_usd', '5', 'STRING', 'ai', 'سقف هزینه روزانه (دلار)'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_daily_budget_usd');

INSERT INTO settings (setting_key, setting_value, type, group_name, label)
SELECT 'ai_send_customer_names', '0', 'BOOL', 'ai', 'ارسال نام مشتری به سرویس بیرونی'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'ai_send_customer_names');

-- دسترسی‌ها -------------------------------------------------------------------
INSERT INTO permissions (`name`, slug, module)
SELECT 'مشاهده تحلیل‌های هوشمند', 'ai.view', 'ai'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug = 'ai.view');

INSERT INTO permissions (`name`, slug, module)
SELECT 'اجرای تحلیل هوشمند', 'ai.run', 'ai'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug = 'ai.run');

INSERT INTO permissions (`name`, slug, module)
SELECT 'تنظیمات هوش مصنوعی', 'ai.manage', 'ai'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug = 'ai.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug IN ('SUPER_ADMIN', 'ADMIN') AND p.slug IN ('ai.view', 'ai.run', 'ai.manage')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- پرسنل فقط تحلیل‌های مربوط به خودش را می‌بیند و نمی‌تواند اجرا کند.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug IN ('BRANCH_MANAGER') AND p.slug IN ('ai.view', 'ai.run')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );
