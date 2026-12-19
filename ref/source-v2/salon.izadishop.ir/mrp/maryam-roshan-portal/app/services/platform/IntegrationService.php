<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Database;
use App\Core\Env;
use App\Core\Exceptions\BusinessException;
use App\Services\AuditService;

/**
 * رجیستری سرویس‌های بیرونی — «جای خالی» قابل تنظیم از داخل پورتال.
 *
 * چرا این کلاس وجود دارد: سند الزامات از تلفن ابری، رونویسی تماس، درگاه
 * پرداخت و … حرف می‌زند، اما ارائه‌دهنده و کلید هیچ‌کدام مشخص نیست. دو راه
 * بد وجود داشت: (الف) حدس زدن یک ارائه‌دهنده و سیم‌کشی کد به آن، (ب) نادیده
 * گرفتن کل موضوع. هر دو بعداً به بازنویسی ختم می‌شوند.
 *
 * راه سوم که اینجا پیاده شده: هر سرویس یک رکورد با وضعیت مشخص دارد و مدیر
 * هر وقت سرویس را تهیه کرد، ارائه‌دهنده و آدرس را در پورتال وارد می‌کند و
 * کلید را در .env می‌گذارد. کد هرگز به یک ارائه‌دهنده خاص گره نمی‌خورد.
 *
 * قاعده امنیتی که هرگز نقض نمی‌شود (بند ۶):
 *   کلید API نه در پایگاه داده ذخیره می‌شود، نه در لاگ می‌آید، نه به مرورگر
 *   می‌رود. جدول فقط «نام متغیر محیطی» را نگه می‌دارد. مقدارش را تنها
 *   Backend و تنها از Env می‌خواند.
 */
final class IntegrationService
{
    public const CATEGORIES = [
        'TELEPHONY' => 'تلفن ابری',
        'SMS'       => 'پیامک',
        'AI'        => 'هوش مصنوعی',
        'PAYMENT'   => 'پرداخت',
        'MESSAGING' => 'پیام‌رسان‌ها',
        'CALENDAR'  => 'تقویم',
        'STORAGE'   => 'فضای ذخیره‌سازی',
        'ANALYTICS' => 'تحلیل و آمار',
        'OTHER'     => 'سایر',
    ];

    public const STATUSES = [
        'NOT_CONFIGURED' => 'تنظیم‌نشده',
        'CONFIGURED'     => 'تنظیم‌شده (غیرفعال)',
        'ACTIVE'         => 'فعال',
        'ERROR'          => 'خطا در اتصال',
        'DISABLED'       => 'غیرفعال‌شده',
    ];

    public const STATUS_TONES = [
        'NOT_CONFIGURED' => 'muted',
        'CONFIGURED'     => 'info',
        'ACTIVE'         => 'success',
        'ERROR'          => 'danger',
        'DISABLED'       => 'muted',
    ];

    /** @return array<int,array<string,mixed>> */
    public static function all(?string $category = null): array
    {
        ModuleSchema::ensure('integrations');
        $sql = 'SELECT * FROM integrations';
        $params = [];
        if ($category !== null && $category !== '') {
            $sql .= ' WHERE category = :c';
            $params['c'] = $category;
        }
        $rows = Database::instance()->select($sql . ' ORDER BY sort_order, id', $params);

        foreach ($rows as &$row) {
            $row['config']     = json_decode((string)($row['config_json'] ?? ''), true) ?: [];
            $row['has_secret'] = self::secretPresent((string)($row['secret_env'] ?? ''));
        }
        return $rows;
    }

    /** @return array<string,mixed>|null */
    public static function find(string $code): ?array
    {
        ModuleSchema::ensure('integrations');
        $row = Database::instance()->selectOne(
            'SELECT * FROM integrations WHERE code = :c',
            ['c' => $code]
        );
        if ($row === null) {
            return null;
        }
        $row['config']     = json_decode((string)($row['config_json'] ?? ''), true) ?: [];
        $row['has_secret'] = self::secretPresent((string)($row['secret_env'] ?? ''));
        return $row;
    }

    /**
     * آیا کلید این سرویس در محیط تنظیم شده است؟
     *
     * فقط «بله/خیر» — خود مقدار هرگز از این کلاس بیرون نمی‌رود مگر از راه
     * secret() که تنها لایه سرویس آن را صدا می‌زند.
     */
    public static function secretPresent(string $envKey): bool
    {
        if ($envKey === '') {
            return false;
        }
        $v = Env::get($envKey, '');
        return is_string($v) && trim($v) !== '';
    }

    /**
     * مقدار کلید — فقط برای مصرف داخلی Backend.
     *
     * عمداً هیچ‌جا لاگ نمی‌شود و هیچ‌وقت در پاسخ HTTP قرار نمی‌گیرد.
     */
    public static function secret(string $code): string
    {
        $row = self::find($code);
        if ($row === null || empty($row['secret_env'])) {
            return '';
        }
        $v = Env::get((string)$row['secret_env'], '');
        return is_string($v) ? trim($v) : '';
    }

    /** آیا سرویس آماده استفاده است؟ (فعال + کلید موجود) */
    public static function ready(string $code): bool
    {
        $row = self::find($code);
        if ($row === null || (int)$row['is_enabled'] !== 1) {
            return false;
        }
        // سرویسی که اصلاً کلید نمی‌خواهد (مثلاً وب‌هوک ورودی) با secret_env خالی
        // تعریف می‌شود و فعال بودنش کافی است.
        return empty($row['secret_env']) || (bool)$row['has_secret'];
    }

    /**
     * ذخیره تنظیمات یک سرویس.
     *
     * کلید API عمداً در ورودی پذیرفته نمی‌شود — اگر روزی کسی فیلدی به فرم
     * اضافه کند، اینجا هم باید تغییر کند و آن تغییر در بازبینی کد دیده
     * می‌شود. سکوت خطرناک‌تر از خطاست.
     *
     * @param array<string,mixed> $input
     */
    public static function save(string $code, array $input, ?int $actorId): array
    {
        ModuleSchema::ensure('integrations');
        $current = self::find($code);
        if ($current === null) {
            throw new BusinessException('این سرویس تعریف نشده است.', 'INTEGRATION_NOT_FOUND', 404);
        }

        $config = is_array($input['config'] ?? null) ? $input['config'] : ($current['config'] ?? []);
        // هر چیزی که بوی کلید بدهد از config پاک می‌شود: config در پایگاه داده
        // می‌نشیند و پایگاه داده جای راز نیست.
        foreach (array_keys($config) as $k) {
            if (preg_match('/(secret|token|key|password|api_key)/i', (string)$k)) {
                unset($config[$k]);
            }
        }

        $enabled = !empty($input['is_enabled']);
        $row = [
            'provider'    => trim((string)($input['provider'] ?? $current['provider'] ?? '')) ?: null,
            'base_url'    => trim((string)($input['base_url'] ?? $current['base_url'] ?? '')) ?: null,
            'config_json' => json_encode($config, JSON_UNESCAPED_UNICODE),
            'is_enabled'  => $enabled ? 1 : 0,
            'updated_by'  => $actorId,
        ];

        // وضعیت از واقعیت محاسبه می‌شود، نه از انتخاب کاربر: مدیر نمی‌تواند
        // سرویسی را «فعال» اعلام کند در حالی که کلیدش وجود ندارد.
        $hasSecret = self::secretPresent((string)$current['secret_env']);
        $configured = ($row['provider'] !== null) && ($hasSecret || empty($current['secret_env']));

        $row['status'] = match (true) {
            !$configured => 'NOT_CONFIGURED',
            $enabled     => 'ACTIVE',
            default      => 'CONFIGURED',
        };

        Database::instance()->update('integrations', $row, 'code = :c', ['c' => $code]);

        AuditService::log('INTEGRATION_UPDATED', 'integrations', (int)$current['id'],
            ['provider' => $current['provider'], 'enabled' => (int)$current['is_enabled']],
            ['provider' => $row['provider'], 'enabled' => $row['is_enabled'], 'status' => $row['status']]);

        return (array)self::find($code);
    }

    /** ثبت نتیجه یک آزمون اتصال. */
    public static function recordCheck(string $code, bool $ok, ?string $error = null): void
    {
        ModuleSchema::ensure('integrations');
        try {
            Database::instance()->update('integrations', [
                'last_check_at' => date('Y-m-d H:i:s'),
                'last_error'    => $ok ? null : mb_substr((string)$error, 0, 600),
                'status'        => $ok ? 'ACTIVE' : 'ERROR',
            ], 'code = :c', ['c' => $code]);
        } catch (\Throwable) {
            // ثبت نتیجه آزمون هرگز نباید خود آزمون را بشکند.
        }
    }

    /**
     * آزمون اتصال، مستقل از ارائه‌دهنده.
     *
     * تا وقتی سرویس واقعی متصل نشده، این متد صادقانه می‌گوید «تنظیم نشده» —
     * موفقیت جعلی بدترین چیزی است که یک صفحه تنظیمات می‌تواند نشان دهد.
     *
     * @return array{ok:bool, message:string, ms:int}
     */
    public static function ping(string $code): array
    {
        $row = self::find($code);
        if ($row === null) {
            return ['ok' => false, 'message' => 'سرویس یافت نشد.', 'ms' => 0];
        }
        if (empty($row['provider'])) {
            return ['ok' => false, 'message' => 'ارائه‌دهنده انتخاب نشده است.', 'ms' => 0];
        }
        if (!empty($row['secret_env']) && !$row['has_secret']) {
            return [
                'ok' => false,
                'ms' => 0,
                'message' => 'کلید سرویس در فایل .env تنظیم نشده است (متغیر ' . $row['secret_env'] . ').',
            ];
        }
        if (empty($row['base_url'])) {
            return ['ok' => false, 'message' => 'نشانی سرویس (Base URL) وارد نشده است.', 'ms' => 0];
        }

        $start = microtime(true);
        $ch = curl_init((string)$row['base_url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY         => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        curl_exec($ch);
        $errno = curl_errno($ch);
        $http  = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err   = curl_error($ch);
        curl_close($ch);

        $ms = (int)round((microtime(true) - $start) * 1000);

        if ($errno !== 0) {
            self::recordCheck($code, false, $err);
            return ['ok' => false, 'message' => 'اتصال برقرار نشد: ' . $err, 'ms' => $ms];
        }

        // ۴۰۱/۴۰۳ یعنی سرویس هست و جواب می‌دهد؛ فقط این مسیر احراز هویت
        // می‌خواهد. این «در دسترس بودن» است، نه شکست.
        $ok = $http > 0 && $http < 500;
        self::recordCheck($code, $ok, $ok ? null : 'HTTP ' . $http);

        return [
            'ok'      => $ok,
            'ms'      => $ms,
            'message' => $ok
                ? 'سرویس در دسترس است (کد ' . $http . ' در ' . $ms . ' میلی‌ثانیه).'
                : 'سرویس پاسخ خطا داد (کد ' . $http . ').',
        ];
    }

    /**
     * تولید یک توکن وب‌هوک ورودی.
     *
     * توکن بخشی از مسیر است، نه هدر: بسیاری از ارائه‌دهنده‌های تلفن ابری
     * اجازه تنظیم هدر سفارشی نمی‌دهند.
     */
    public static function issueWebhook(string $code, string $event, string $direction = 'INBOUND'): array
    {
        ModuleSchema::ensure('integrations');
        $integration = self::find($code);
        $token = bin2hex(random_bytes(16));

        $id = Database::instance()->insert('integration_webhooks', [
            'integration_id' => $integration ? (int)$integration['id'] : null,
            'direction'      => $direction === 'OUTBOUND' ? 'OUTBOUND' : 'INBOUND',
            'event'          => $event,
            'token'          => $token,
            'is_active'      => 1,
        ]);

        AuditService::log('WEBHOOK_ISSUED', 'integration_webhooks', $id, null,
            ['integration' => $code, 'event' => $event]);

        return ['id' => $id, 'token' => $token, 'url' => url('/webhooks/' . $code . '/' . $token)];
    }

    /** @return array<int,array<string,mixed>> */
    public static function webhooks(?string $code = null): array
    {
        ModuleSchema::ensure('integrations');
        if ($code === null) {
            return Database::instance()->select(
                'SELECT w.*, i.code AS integration_code, i.title AS integration_title
                   FROM integration_webhooks w
                   LEFT JOIN integrations i ON i.id = w.integration_id
                  ORDER BY w.id DESC'
            );
        }
        return Database::instance()->select(
            'SELECT w.*, i.code AS integration_code FROM integration_webhooks w
               JOIN integrations i ON i.id = w.integration_id
              WHERE i.code = :c ORDER BY w.id DESC',
            ['c' => $code]
        );
    }

    /** اعتبارسنجی یک توکن وب‌هوک ورودی. */
    public static function verifyWebhook(string $code, string $token): ?array
    {
        ModuleSchema::ensure('integrations');
        if ($token === '' || !preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        return Database::instance()->selectOne(
            'SELECT w.* FROM integration_webhooks w
               JOIN integrations i ON i.id = w.integration_id
              WHERE i.code = :c AND w.token = :t AND w.is_active = 1',
            ['c' => $code, 't' => $token]
        );
    }

    public static function touchWebhook(int $id, bool $ok): void
    {
        try {
            Database::instance()->execute(
                'UPDATE integration_webhooks
                    SET last_called_at = NOW(),
                        call_count = call_count + 1,
                        fail_count = fail_count + :f
                  WHERE id = :i',
                ['f' => $ok ? 0 : 1, 'i' => $id]
            );
        } catch (\Throwable) {
            // شمارنده آماری است؛ شکستش نباید پردازش وب‌هوک را متوقف کند.
        }
    }
}
