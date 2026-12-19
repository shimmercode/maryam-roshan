<?php
declare(strict_types=1);

namespace App\Core;

/**
 * رمزنگاری متقارن برای مقادیر حساسی که ناگزیر در پایگاه داده می‌نشینند.
 *
 * چرا وجود دارد: قاعده اولیه این بود که کلید سرویس فقط در .env بماند. اما
 * مدیر سالن به فایل .env روی هاست دسترسی راحت ندارد و خواست کلید را از خود
 * پورتال عوض کند. راه میانه این است: کلید در پایگاه داده ذخیره می‌شود، اما
 * رمزنگاشته — و کلیدِ رمزگذاری در .env می‌ماند.
 *
 * نتیجه عملی: اگر کسی فقط نسخه پشتیبان پایگاه داده را بدزدد، به کلیدها
 * نمی‌رسد؛ چون APP_KEY در پشتیبان نیست. برای دسترسی باید هم دیتابیس و هم
 * فایل .env را داشته باشد.
 *
 * AES-256-GCM انتخاب شده چون علاوه بر محرمانگی، اصالت را هم تضمین می‌کند:
 * اگر کسی مقدار رمزشده را در دیتابیس دستکاری کند، رمزگشایی شکست می‌خورد و
 * بی‌سروصدا به داده بی‌معنی تبدیل نمی‌شود.
 */
final class Crypto
{
    private const CIPHER  = 'aes-256-gcm';
    private const PREFIX  = 'enc:v1:';
    private const TAG_LEN = 16;

    /** آیا امکان رمزنگاری فراهم است؟ */
    public static function available(): bool
    {
        return function_exists('openssl_encrypt')
            && in_array(self::CIPHER, openssl_get_cipher_methods(), true)
            && self::keyMaterial() !== '';
    }

    /**
     * رمزنگاری یک رشته.
     *
     * خروجی همیشه با «enc:v1:» شروع می‌شود تا در آینده بتوان الگوریتم را
     * عوض کرد بدون اینکه داده قدیمی ناخوانا شود.
     */
    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $key = self::keyMaterial();
        if ($key === '') {
            throw new \RuntimeException('APP_KEY تنظیم نشده است؛ رمزنگاری ممکن نیست.');
        }

        $iv  = random_bytes(12); // اندازه توصیه‌شده برای GCM
        $tag = '';
        $ct  = openssl_encrypt($plain, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LEN);

        if ($ct === false) {
            throw new \RuntimeException('رمزنگاری ناموفق بود.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $ct);
    }

    /**
     * رمزگشایی. در صورت شکست null برمی‌گرداند، نه استثنا — چون فراخوان
     * معمولاً باید به حالت «کلید نداریم» برگردد، نه صفحه را بشکند.
     */
    public static function decrypt(string $payload): ?string
    {
        if ($payload === '') {
            return null;
        }

        // مقدار رمزنشده (مثلاً داده‌ای که پیش از فعال شدن رمزنگاری ذخیره
        // شده) همان‌طور که هست برگردانده می‌شود تا ارتقا بی‌دردسر باشد.
        if (!str_starts_with($payload, self::PREFIX)) {
            return $payload;
        }

        $key = self::keyMaterial();
        if ($key === '') {
            return null;
        }

        $raw = base64_decode(substr($payload, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 12 + self::TAG_LEN + 1) {
            return null;
        }

        $iv  = substr($raw, 0, 12);
        $tag = substr($raw, 12, self::TAG_LEN);
        $ct  = substr($raw, 12 + self::TAG_LEN);

        $plain = openssl_decrypt($ct, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    /** آیا این مقدار رمزنگاشته است؟ */
    public static function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::PREFIX);
    }

    /**
     * نمایش امن یک راز: فقط چند نویسه اول و آخر.
     *
     * برای رابط کاربری لازم است — مدیر باید بفهمد «کلیدی هست و کدام است»
     * بدون اینکه کل کلید روی صفحه بیاید یا در تاریخچه مرورگر بنشیند.
     */
    public static function mask(string $secret): string
    {
        $len = strlen($secret);
        if ($len === 0) {
            return '';
        }
        if ($len <= 12) {
            return str_repeat('•', max(4, $len));
        }
        return substr($secret, 0, 6) . str_repeat('•', 8) . substr($secret, -4);
    }

    /**
     * کلید رمزگذاری از APP_KEY مشتق می‌شود.
     *
     * از hash خام استفاده می‌شود نه خود APP_KEY، چون APP_KEY ممکن است کوتاه
     * یا با طول نامناسب باشد؛ sha256 همیشه ۳۲ بایت می‌دهد که AES-256 می‌خواهد.
     */
    private static function keyMaterial(): string
    {
        $appKey = trim((string)Env::get('APP_KEY', ''));
        if ($appKey === '') {
            return '';
        }
        return hash('sha256', 'mr-secret-v1:' . $appKey, true);
    }
}
