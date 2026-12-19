<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Services\Platform\IntegrationService;
use App\Services\Platform\TelephonyService;

/**
 * نقطه ورود وب‌هوک سرویس‌های بیرونی — /webhooks/{code}/{token}
 *
 * چرا توکن در مسیر است و نه در هدر: بسیاری از ارائه‌دهنده‌های تلفن ابری
 * ایرانی اجازه تنظیم هدر سفارشی نمی‌دهند و فقط یک URL می‌گیرند. توکن
 * ۳۲ حرفی تصادفی است و در صورت لو رفتن، با یک کلیک باطل می‌شود.
 *
 * این مسیر عمداً بیرون از Auth و Csrf است — تماس از سرور ارائه‌دهنده می‌آید،
 * نه از مرورگر کاربر. به جایش سه محافظ دارد: توکن معتبر، سرویس فعال، و
 * RateLimit.
 *
 * نگاشت payload: هر ارائه‌دهنده ساختار خودش را دارد. بخش normalise* زیر تنها
 * جایی است که باید هنگام عوض شدن ارائه‌دهنده تغییر کند — بقیه سامانه با
 * ساختار یکدست داخلی کار می‌کند.
 */
final class WebhookController extends BaseController
{
    public function handle(Request $request, string $code, string $token): Response
    {
        $hook = IntegrationService::verifyWebhook($code, $token);
        if ($hook === null) {
            // پیام مبهم عمدی: به فرستنده ناشناس نمی‌گوییم کدام بخش اشتباه بود.
            return Response::error('WEBHOOK_INVALID', 'نشانی نامعتبر است.', 404);
        }

        $payload = $request->json() ?: $request->all();
        $ok = false;

        try {
            $ok = match ($code) {
                'telephony'          => $this->telephony($payload),
                'call_transcription' => $this->transcription($payload),
                default              => $this->generic($code, $payload),
            };
        } catch (\Throwable $e) {
            Logger::error('Webhook processing failed', [
                'integration' => $code,
                'message'     => $e->getMessage(),
            ]);
        }

        IntegrationService::touchWebhook((int)$hook['id'], $ok);

        // ۲۰۰ حتی در شکست پردازش: اغلب ارائه‌دهنده‌ها در پاسخ غیر ۲xx
        // بی‌وقفه تلاش مجدد می‌کنند و صف خودمان را می‌بندند. خطا در لاگ است.
        return Response::success(['received' => true, 'processed' => $ok]);
    }

    /**
     * رویداد تماس.
     *
     * نگاشت با چند نام رایج انجام می‌شود تا با اغلب ارائه‌دهنده‌ها بدون تغییر
     * کد کار کند؛ هر کدام که موجود بود برداشته می‌شود.
     *
     * @param array<string,mixed> $p
     */
    private function telephony(array $p): bool
    {
        if (!TelephonyService::enabled()) {
            return false;
        }

        $id = TelephonyService::record([
            'provider'         => (string)($p['provider'] ?? 'telephony'),
            'provider_call_id' => (string)($p['call_id'] ?? $p['uuid'] ?? $p['id'] ?? ''),
            'direction'        => strtoupper((string)($p['direction'] ?? 'INBOUND')),
            'from_number'      => (string)($p['from'] ?? $p['caller'] ?? $p['from_number'] ?? ''),
            'to_number'        => (string)($p['to'] ?? $p['callee'] ?? $p['to_number'] ?? ''),
            'status'           => strtoupper((string)($p['status'] ?? $p['state'] ?? 'RINGING')),
            'started_at'       => $p['started_at'] ?? $p['start_time'] ?? null,
            'answered_at'      => $p['answered_at'] ?? null,
            'ended_at'         => $p['ended_at'] ?? $p['end_time'] ?? null,
            'duration_seconds' => (int)($p['duration'] ?? $p['duration_seconds'] ?? 0),
            'recording_url'    => (string)($p['recording_url'] ?? $p['record_url'] ?? ''),
        ]);

        return $id > 0;
    }

    /**
     * نتیجه رونویسی یک تماس.
     *
     * @param array<string,mixed> $p
     */
    private function transcription(array $p): bool
    {
        if (!TelephonyService::transcriptionAllowed()) {
            return false;
        }

        $callId = (string)($p['call_id'] ?? $p['uuid'] ?? '');
        $text   = trim((string)($p['transcript'] ?? $p['text'] ?? ''));
        if ($callId === '' || $text === '') {
            return false;
        }

        $db  = \App\Core\Database::instance();
        $row = $db->selectOne(
            'SELECT id FROM call_logs WHERE provider_call_id = :c ORDER BY id DESC LIMIT 1',
            ['c' => $callId]
        );
        if ($row === null) {
            return false;
        }

        $db->update('call_logs', [
            'transcript'      => $text,
            'transcript_lang' => (string)($p['language'] ?? 'fa'),
        ], 'id = :i', ['i' => (int)$row['id']]);

        // تحلیل بلافاصله پس از رسیدن متن: تا مدیر صفحه را باز می‌کند، آماده است.
        TelephonyService::analyse((int)$row['id']);
        return true;
    }

    /**
     * سرویس‌های دیگر: فعلاً فقط ثبت می‌شود.
     *
     * صادقانه‌تر از تظاهر به پردازش: وقتی ارائه‌دهنده مشخص شد، یک متد مثل
     * دو مورد بالا اضافه می‌شود.
     *
     * @param array<string,mixed> $p
     */
    private function generic(string $code, array $p): bool
    {
        Logger::info('Webhook received (no handler yet)', [
            'integration' => $code,
            'keys'        => array_slice(array_keys($p), 0, 20),
        ]);
        return true;
    }
}
