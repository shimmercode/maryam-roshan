<?php
declare(strict_types=1);

namespace App\Services\Platform;

use App\Core\Database;
use App\Core\Logger;
use App\Helpers\Format;
use App\Services\Ai\AiClient;
use App\Services\AuditService;
use App\Services\SettingsService;

/**
 * تلفن ابری — دفتر تماس، تطبیق مشتری، رونویسی و تحلیل.
 *
 * وضعیت امروز: هیچ ارائه‌دهنده‌ای انتخاب نشده است. این کلاس عمداً به هیچ
 * ارائه‌دهنده‌ای گره نخورده — ورودی‌اش یک آرایه «رویداد تماس» است و هر
 * ارائه‌دهنده‌ای با یک نگاشت کوچک در WebhookController به آن می‌رسد.
 *
 * چرا این‌طور: عوض کردن ارائه‌دهنده تلفن در ایران اتفاق رایجی است. اگر
 * ستون‌های جدول و منطق تطبیق به شکل payload یک شرکت خاص گره می‌خورد،
 * مهاجرت بعدی یعنی بازنویسی. اینجا فقط یک نگاشت عوض می‌شود.
 *
 * حریم خصوصی: ضبط مکالمه و رونویسی هر دو به‌صورت پیش‌فرض خاموش‌اند و هرکدام
 * تنظیم جداگانه دارند. مدت نگهداری هم تنظیم‌پذیر است، چون نگه داشتن نامحدود
 * صدای مشتری یک بدهی حقوقی است، نه یک قابلیت.
 */
final class TelephonyService
{
    public const INTENTS = [
        'booking'   => 'درخواست نوبت',
        'price'     => 'استعلام قیمت',
        'reschedule' => 'تغییر یا لغو نوبت',
        'complaint' => 'شکایت یا نارضایتی',
        'followup'  => 'پیگیری خدمت انجام‌شده',
        'info'      => 'سؤال عمومی',
        'other'     => 'سایر',
    ];

    public const STATUSES = [
        'RINGING'   => 'در حال زنگ',
        'ANSWERED'  => 'پاسخ داده‌شده',
        'MISSED'    => 'بی‌پاسخ',
        'BUSY'      => 'مشغول',
        'FAILED'    => 'ناموفق',
        'VOICEMAIL' => 'پیام صوتی',
    ];

    public static function enabled(): bool
    {
        return (bool)SettingsService::get('telephony_enabled', false)
            && IntegrationService::ready('telephony');
    }

    /**
     * ثبت یا به‌روزرسانی یک تماس.
     *
     * upsert بر اساس (provider, provider_call_id) چون ارائه‌دهنده‌ها معمولاً
     * چند رویداد برای یک تماس می‌فرستند: زنگ خورد، پاسخ داده شد، قطع شد.
     * سه ردیف جدا برای یک تماس، گزارش را بی‌معنی می‌کند.
     *
     * @param array<string,mixed> $event
     */
    public static function record(array $event): int
    {
        ModuleSchema::ensure('integrations');
        $db = Database::instance();

        $provider = trim((string)($event['provider'] ?? 'unknown'));
        $callId   = trim((string)($event['provider_call_id'] ?? ''));
        $from     = self::normaliseNumber((string)($event['from_number'] ?? ''));
        $to       = self::normaliseNumber((string)($event['to_number'] ?? ''));

        $row = [
            'provider'         => $provider,
            'provider_call_id' => $callId !== '' ? $callId : null,
            'direction'        => in_array($event['direction'] ?? '', ['INBOUND', 'OUTBOUND', 'INTERNAL'], true)
                ? (string)$event['direction'] : 'INBOUND',
            'from_number'      => $from ?: null,
            'to_number'        => $to ?: null,
            'started_at'       => self::dt($event['started_at'] ?? null),
            'answered_at'      => self::dt($event['answered_at'] ?? null),
            'ended_at'         => self::dt($event['ended_at'] ?? null),
            'duration_seconds' => max(0, (int)($event['duration_seconds'] ?? 0)),
            'status'           => array_key_exists((string)($event['status'] ?? ''), self::STATUSES)
                ? (string)$event['status'] : 'RINGING',
            'recording_url'    => self::recordingAllowed() ? (trim((string)($event['recording_url'] ?? '')) ?: null) : null,
        ];

        // تطبیق مشتری: شماره تماس‌گیرنده در ورودی، شماره مقصد در خروجی.
        if ((bool)SettingsService::get('telephony_auto_match_customer', true)) {
            $lookup = $row['direction'] === 'OUTBOUND' ? $to : $from;
            $row['customer_id'] = self::matchCustomer($lookup);
        }
        if (!empty($event['staff_id'])) {
            $row['staff_id'] = (int)$event['staff_id'];
        }
        if (!empty($event['branch_id'])) {
            $row['branch_id'] = (int)$event['branch_id'];
        }

        $existing = $callId === '' ? null : $db->selectOne(
            'SELECT id FROM call_logs WHERE provider = :p AND provider_call_id = :c',
            ['p' => $provider, 'c' => $callId]
        );

        if ($existing !== null) {
            // مقادیر تهی رویداد جدید نباید داده قبلی را پاک کنند.
            $row = array_filter($row, static fn ($v) => $v !== null);
            $db->update('call_logs', $row, 'id = :id', ['id' => (int)$existing['id']]);
            return (int)$existing['id'];
        }

        $id = $db->insert('call_logs', $row);
        AuditService::log('CALL_LOGGED', 'call_logs', $id, null, [
            'provider' => $provider, 'direction' => $row['direction'], 'status' => $row['status'],
        ]);
        return $id;
    }

    /**
     * تبدیل زمان ارائه‌دهنده به شکل ذخیره‌سازی میلادی.
     *
     * ارائه‌دهنده‌ها گاهی ISO می‌فرستند، گاهی timestamp یونیکس. هر دو پذیرفته
     * می‌شود و ورودی نامفهوم به null تبدیل می‌شود، نه به «حالا» — زمان جعلی
     * بدتر از زمان خالی است.
     */
    private static function dt(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === 0) {
            return null;
        }
        if (is_numeric($value)) {
            return date('Y-m-d H:i:s', (int)$value);
        }
        $ts = strtotime((string)$value);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }

    /** شماره را به شکل یکدست ۱۱رقمی ایرانی در می‌آورد تا تطبیق کار کند. */
    public static function normaliseNumber(string $number): string
    {
        $n = preg_replace('/\D+/', '', Format::toEnglishDigits($number)) ?? '';
        if (str_starts_with($n, '0098')) {
            $n = '0' . substr($n, 4);
        } elseif (str_starts_with($n, '98') && strlen($n) === 12) {
            $n = '0' . substr($n, 2);
        } elseif (strlen($n) === 10 && str_starts_with($n, '9')) {
            $n = '0' . $n;
        }
        return $n;
    }

    /** پرونده مشتری متناظر با یک شماره، اگر پیدا شود. */
    public static function matchCustomer(string $number): ?int
    {
        $n = self::normaliseNumber($number);
        if (strlen($n) < 7) {
            return null;
        }
        try {
            // تطبیق روی هفت رقم آخر: مشتری‌ها شماره را با فرمت‌های مختلف ثبت می‌کنند.
            $tail = substr($n, -7);
            $id = Database::instance()->scalar(
                "SELECT id FROM customers
                  WHERE deleted_at IS NULL AND RIGHT(REPLACE(mobile, ' ', ''), 7) = :t
                  ORDER BY id LIMIT 1",
                ['t' => $tail]
            );
            return $id !== null ? (int)$id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function recordingAllowed(): bool
    {
        return (bool)SettingsService::get('telephony_record_calls', false);
    }

    public static function transcriptionAllowed(): bool
    {
        return (bool)SettingsService::get('telephony_transcribe', false)
            && IntegrationService::ready('call_transcription');
    }

    /**
     * تحلیل متن یک تماس با لایه هوش مصنوعی.
     *
     * رونویسی خودِ صوت کار سرویس بیرونی است؛ این متد از «متن» شروع می‌کند.
     * اگر AI در دسترس نباشد، به یک تشخیص قاعده‌محور کلیدواژه‌ای برمی‌گردد —
     * چون یک قصد تقریبی از هیچ بهتر است و صفحه نباید خالی بماند.
     *
     * @return array{ok:bool, intent:string, sentiment:string, summary:string, source:string}
     */
    public static function analyse(int $callId): array
    {
        ModuleSchema::ensure('integrations');
        $db   = Database::instance();
        $call = $db->selectOne('SELECT * FROM call_logs WHERE id = :i', ['i' => $callId]);

        if ($call === null || trim((string)$call['transcript']) === '') {
            return [
                'ok' => false, 'intent' => 'other', 'sentiment' => 'NEUTRAL',
                'summary' => 'متن مکالمه‌ای برای تحلیل وجود ندارد.', 'source' => 'NONE',
            ];
        }

        $text = mb_substr((string)$call['transcript'], 0, 6000);
        $result = null;

        try {
            $ai = AiClient::chat(
                'call_analysis',
                'شما دستیار تحلیل تماس یک سالن زیبایی هستید. خروجی را فقط به صورت JSON با کلیدهای '
                . 'intent (یکی از: booking, price, reschedule, complaint, followup, info, other)، '
                . 'sentiment (POSITIVE, NEUTRAL, NEGATIVE) و summary (حداکثر دو جمله فارسی) بدهید.',
                $text,
                ['json' => true, 'entity_type' => 'call', 'entity_id' => $callId, 'cache_minutes' => 0]
            );
            if (!empty($ai['ok']) && is_array($ai['data'] ?? null)) {
                $result = $ai['data'];
                $result['source'] = 'AI';
            }
        } catch (\Throwable $e) {
            Logger::error('Call analysis failed', ['call' => $callId, 'message' => $e->getMessage()]);
        }

        if ($result === null) {
            $result = self::ruleBasedAnalysis($text);
            $result['source'] = 'RULES';
        }

        $intent = array_key_exists((string)($result['intent'] ?? ''), self::INTENTS)
            ? (string)$result['intent'] : 'other';
        $sentiment = in_array($result['sentiment'] ?? '', ['POSITIVE', 'NEUTRAL', 'NEGATIVE'], true)
            ? (string)$result['sentiment'] : 'NEUTRAL';
        $summary = mb_substr(trim((string)($result['summary'] ?? '')), 0, 1000);

        $db->update('call_logs', [
            'intent'        => $intent,
            'sentiment'     => $sentiment,
            'summary'       => $summary ?: null,
            'analysis_json' => json_encode($result, JSON_UNESCAPED_UNICODE),
        ], 'id = :i', ['i' => $callId]);

        AuditService::log('CALL_ANALYSED', 'call_logs', $callId, null,
            ['intent' => $intent, 'sentiment' => $sentiment, 'source' => $result['source']]);

        return [
            'ok' => true, 'intent' => $intent, 'sentiment' => $sentiment,
            'summary' => $summary, 'source' => (string)$result['source'],
        ];
    }

    /**
     * تشخیص قاعده‌محور — پشتیبان وقتی AI در دسترس نیست.
     *
     * @return array<string,mixed>
     */
    private static function ruleBasedAnalysis(string $text): array
    {
        $map = [
            'booking'    => ['نوبت', 'وقت', 'رزرو', 'قرار'],
            'price'      => ['قیمت', 'هزینه', 'چقدر', 'تعرفه'],
            'reschedule' => ['کنسل', 'لغو', 'جابه‌جا', 'تغییر وقت', 'عقب'],
            'complaint'  => ['شکایت', 'ناراضی', 'بد شد', 'اعتراض', 'خراب'],
            'followup'   => ['پیگیری', 'بعد از', 'نتیجه', 'مراقبت'],
        ];
        foreach ($map as $intent => $words) {
            foreach ($words as $w) {
                if (mb_strpos($text, $w) !== false) {
                    return [
                        'intent'    => $intent,
                        'sentiment' => $intent === 'complaint' ? 'NEGATIVE' : 'NEUTRAL',
                        'summary'   => 'تشخیص قاعده‌محور بر پایه کلیدواژه — برای خلاصه دقیق، سرویس هوش مصنوعی را متصل کنید.',
                    ];
                }
            }
        }
        return [
            'intent'    => 'other',
            'sentiment' => 'NEUTRAL',
            'summary'   => 'موضوع تماس با قواعد ساده تشخیص داده نشد.',
        ];
    }

    /**
     * آمار تماس‌ها برای داشبورد.
     *
     * @return array<string,mixed>
     */
    public static function stats(int $days = 30): array
    {
        ModuleSchema::ensure('integrations');
        try {
            $row = Database::instance()->selectOne(
                "SELECT COUNT(*) AS total,
                        SUM(status = 'ANSWERED') AS answered,
                        SUM(status = 'MISSED')   AS missed,
                        SUM(converted_to_booking = 1) AS converted,
                        COALESCE(AVG(NULLIF(duration_seconds, 0)), 0) AS avg_seconds
                   FROM call_logs
                  WHERE started_at >= DATE_SUB(NOW(), INTERVAL :d DAY)",
                ['d' => $days]
            ) ?: [];
        } catch (\Throwable) {
            $row = [];
        }

        $total = (int)($row['total'] ?? 0);
        return [
            'total'       => $total,
            'answered'    => (int)($row['answered'] ?? 0),
            'missed'      => (int)($row['missed'] ?? 0),
            'converted'   => (int)($row['converted'] ?? 0),
            'avg_seconds' => (int)($row['avg_seconds'] ?? 0),
            // نرخ تبدیل تماس به نوبت — همان «Reservation Conversion Analysis» سند.
            'conversion'  => $total > 0 ? round((int)($row['converted'] ?? 0) / $total * 100, 1) : 0.0,
        ];
    }

    /** پاک‌سازی تماس‌های قدیمی طبق مدت نگهداری تنظیم‌شده. */
    public static function purgeExpired(): int
    {
        $days = max(0, (int)SettingsService::get('telephony_retention_days', 365));
        if ($days === 0) {
            return 0;
        }
        try {
            // خود ردیف تماس (برای آمار) می‌ماند؛ محتوای حساس پاک می‌شود.
            return Database::instance()->execute(
                'UPDATE call_logs
                    SET transcript = NULL, recording_url = NULL, analysis_json = NULL
                  WHERE started_at < DATE_SUB(NOW(), INTERVAL :d DAY)
                    AND (transcript IS NOT NULL OR recording_url IS NOT NULL)',
                ['d' => $days]
            );
        } catch (\Throwable) {
            return 0;
        }
    }
}
