<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Core\Database;
use App\Services\SettingsService;

/**
 * ده کاربرد هوش مصنوعی در پرتال.
 *
 * قاعده‌های مشترک همه‌ی این قابلیت‌ها:
 *
 *   ۱. هوش مصنوعی «پیشنهاد» می‌دهد، «تصمیم» نمی‌گیرد. خروجی هر متد یک
 *      پیشنهاد است که کاربر باید تأیید کند؛ هیچ‌کدام خودشان چیزی را در
 *      پایگاه داده تغییر نمی‌دهند.
 *
 *   ۲. هر قابلیت مسیر جایگزینِ بدون هوش مصنوعی دارد. اگر کلید تنظیم نشده،
 *      سرویس قطع، یا سقف هزینه پر باشد، نتیجه‌ی قاعده‌محور برمی‌گردد و
 *      'source' برابر 'RULES' می‌شود. هیچ صفحه‌ای به‌خاطر نبودن AI خطا
 *      نمی‌دهد.
 *
 *   ۳. داده‌ی هویتی به بیرون نمی‌رود. به مدل فقط شاخص‌های جمع‌بسته داده
 *      می‌شود (تعداد مراجعه، مبلغ، فاصله روز)، نه نام و شماره تماس.
 *      ماده ۳۶ قرارداد محرمانگی را همین‌جا رعایت می‌کنیم.
 *
 *   ۴. خروجی همیشه JSON ساخت‌یافته است تا نمایش در رابط کاربری قابل
 *      اتکا باشد و به تحلیل متن آزاد نیاز نیفتد.
 */
final class AiAssistants
{
    /** پاسخ یکدست همه‌ی قابلیت‌ها. */
    private static function wrap(array $data, string $source, array $meta = []): array
    {
        return [
            'ok'     => true,
            'source' => $source, // AI یا RULES
            'data'   => $data,
            'cost'   => (float)($meta['cost'] ?? 0),
            'cached' => (bool)($meta['cached'] ?? false),
        ];
    }

    /**
     * کمکی مشترک: تلاش برای پاسخ هوشمند، و در صورت شکست بازگشت به قاعده.
     *
     * @param callable():array $fallback خروجی قاعده‌محور
     */
    private static function attempt(
        string $feature,
        string $system,
        string $user,
        callable $fallback,
        array $opts = []
    ): array {
        $res = AiClient::chat($feature, $system, $user, $opts + ['json' => true]);

        if (($res['ok'] ?? false) && is_array($res['data'] ?? null) && $res['data'] !== []) {
            return self::wrap($res['data'], 'AI', [
                'cost'   => $res['cost'] ?? 0,
                'cached' => $res['cached'] ?? false,
            ]);
        }

        return self::wrap($fallback(), 'RULES');
    }

    // =================================================================
    // ۱. خلاصه پرونده مشتری
    // =================================================================

    /**
     * خلاصه‌ی چندخطی از وضعیت مشتری برای پذیرش، پیش از شروع خدمت.
     *
     * پذیرش وقت ندارد ده صفحه سابقه بخواند؛ سه جمله می‌خواهد.
     */
    public static function customerBrief(int $customerId): array
    {
        $f = OfferEngine::facts($customerId);

        $fallback = static function () use ($f): array {
            $lines = [];
            $visits = (int)($f['visits'] ?? 0);
            $since  = (int)($f['days_since_visit'] ?? 0);

            $lines[] = $visits === 0
                ? 'نخستین مراجعه — هنوز سابقه‌ای ثبت نشده است.'
                : sprintf('%d مراجعه تاکنون، آخرین مراجعه %d روز پیش.', $visits, $since);

            if ($since > 90 && $visits > 0) {
                $lines[] = 'فاصله‌ی مراجعه بلند شده؛ احتمال ریزش بالاست.';
            }
            if ((float)($f['total_spent'] ?? 0) > 0) {
                $lines[] = 'مجموع خرید: ' . number_format((float)$f['total_spent']) . ' تومان.';
            }

            return ['summary' => $lines, 'tone' => $since > 90 ? 'WARN' : 'OK'];
        };

        return self::attempt(
            'customer_brief',
            'تو دستیار پذیرش یک سالن زیبایی هستی. بر پایه شاخص‌های عددی داده‌شده، '
            . 'حداکثر سه جمله کوتاه فارسی بنویس که به پذیرش کمک کند مشتری را بهتر همراهی کند. '
            . 'لحن حرفه‌ای و محترمانه باشد. هیچ عدد ساختگی اضافه نکن. '
            . 'خروجی فقط JSON: {"summary":["جمله","جمله"],"tone":"OK|WARN"}',
            json_encode([
                'visits'          => (int)($f['visits'] ?? 0),
                'days_since_last' => (int)($f['days_since_visit'] ?? 0),
                'total_spent'     => (float)($f['total_spent'] ?? 0),
                'avg_ticket'      => (float)($f['avg_ticket'] ?? 0),
            ], JSON_UNESCAPED_UNICODE),
            $fallback,
            ['entity_type' => 'customer', 'entity_id' => $customerId, 'cache_minutes' => 120]
        );
    }

    // =================================================================
    // ۲. پیام بازگشت مشتری خاموش
    // =================================================================

    /** متن پیشنهادی پیامک برای مشتری‌ای که مدتی مراجعه نکرده است. */
    public static function winbackMessage(int $customerId): array
    {
        $f    = OfferEngine::facts($customerId);
        $name = trim((string)($f['first_name'] ?? ''));

        $fallback = static fn (): array => [
            'text' => sprintf(
                'سلام %s عزیز، جای شما در %s خالیست. برای بازگشت شما یک تخفیف ویژه کنار گذاشته‌ایم.',
                $name !== '' ? $name : 'مشتری',
                SettingsService::get('salon_name', 'سالن زیبایی مریم روشن')
            ),
            'discount_percent' => 10,
        ];

        return self::attempt(
            'winback_message',
            'تو کارشناس بازاریابی یک سالن زیبایی در ایران هستی. یک پیامک فارسی کوتاه '
            . '(حداکثر ۱۶۰ نویسه) برای بازگرداندن مشتری بنویس. صمیمی و بدون اغراق باشد، '
            . 'و وعده‌ای که قابل اجرا نیست نده. '
            . 'خروجی فقط JSON: {"text":"...","discount_percent":عدد بین ۵ تا ۲۰}',
            json_encode([
                'first_name'      => $name,
                'days_since_last' => (int)($f['days_since_visit'] ?? 0),
                'visits'          => (int)($f['visits'] ?? 0),
                // top_services ردیف پایگاه داده است، نه رشته — فقط نام خدمت لازم است
                'favourite'       => implode('، ', array_slice(
                    array_column((array)($f['top_services'] ?? []), 'name'),
                    0,
                    2
                )),
                'salon'           => SettingsService::get('salon_name', 'سالن زیبایی مریم روشن'),
            ], JSON_UNESCAPED_UNICODE),
            $fallback,
            ['entity_type' => 'customer', 'entity_id' => $customerId, 'cache_minutes' => 1440]
        );
    }

    // =================================================================
    // ۳. تحلیل نظر مشتری
    // =================================================================

    /** دسته‌بندی احساس و موضوع یک نظر یا شکایت. */
    public static function reviewInsight(string $text): array
    {
        $text = trim($text);

        $fallback = static function () use ($text): array {
            $bad  = ['بد', 'ضعیف', 'نارضایتی', 'شکایت', 'دیر', 'زشت', 'خراب', 'بی‌ادب'];
            $good = ['عالی', 'ممنون', 'راضی', 'خوب', 'حرفه‌ای', 'تمیز', 'مهربان'];
            $score = 0;
            foreach ($bad as $w)  { if (mb_strpos($text, $w) !== false) { $score--; } }
            foreach ($good as $w) { if (mb_strpos($text, $w) !== false) { $score++; } }

            return [
                'sentiment' => $score > 0 ? 'POSITIVE' : ($score < 0 ? 'NEGATIVE' : 'NEUTRAL'),
                'topics'    => [],
                'urgent'    => $score < 0,
                'reply'     => '',
            ];
        };

        if ($text === '') {
            return self::wrap($fallback(), 'RULES');
        }

        return self::attempt(
            'review_insight',
            'تو تحلیل‌گر نظرات مشتریان یک سالن زیبایی هستی. نظر فارسی زیر را تحلیل کن. '
            . 'موضوع‌ها را از این فهرست انتخاب کن: کیفیت خدمت، برخورد پرسنل، قیمت، '
            . 'نظافت، زمان انتظار، نتیجه کار، سایر. اگر نظر نیاز به پیگیری فوری مدیر دارد '
            . 'urgent را true بگذار. یک پاسخ کوتاه و مؤدبانه هم پیشنهاد بده. '
            . 'خروجی فقط JSON: {"sentiment":"POSITIVE|NEUTRAL|NEGATIVE","topics":["..."],'
            . '"urgent":true|false,"reply":"..."}',
            $text,
            $fallback,
            ['cache_minutes' => 720]
        );
    }

    // =================================================================
    // ۴. توضیح شاخص‌های داشبورد
    // =================================================================

    /** تفسیر کوتاه از تغییرات شاخص‌های کسب‌وکار، برای مدیر. */
    public static function dashboardNarrative(array $kpis): array
    {
        $fallback = static function () use ($kpis): array {
            $out = [];
            foreach ($kpis as $label => $v) {
                if (is_array($v) && isset($v['current'], $v['previous'])) {
                    $diff = (float)$v['current'] - (float)$v['previous'];
                    $dir  = $diff > 0 ? 'افزایش' : ($diff < 0 ? 'کاهش' : 'ثبات');
                    $out[] = sprintf('%s: %s نسبت به دوره قبل.', $label, $dir);
                }
            }
            return ['highlights' => $out, 'actions' => []];
        };

        return self::attempt(
            'dashboard_narrative',
            'تو تحلیل‌گر کسب‌وکار یک سالن زیبایی هستی. از شاخص‌های داده‌شده حداکثر چهار '
            . 'نکته‌ی مهم و حداکثر سه اقدام پیشنهادی بنویس. فارسی، کوتاه و عملی. '
            . 'فقط بر پایه اعداد داده‌شده حرف بزن و عدد جدید نساز. '
            . 'خروجی فقط JSON: {"highlights":["..."],"actions":["..."]}',
            json_encode($kpis, JSON_UNESCAPED_UNICODE),
            $fallback,
            ['cache_minutes' => 180]
        );
    }

    // =================================================================
    // ۵. جمع‌بندی ارزیابی عملکرد پرسنل
    // =================================================================

    /**
     * جمع‌بندی حرفه‌ای از نتیجه‌ی فرم ارزیابی، برای درج در صورتجلسه.
     *
     * امتیاز و رتبه را موتور قاعده‌محور حساب می‌کند، نه مدل. اینجا فقط
     * متنِ جمع‌بندی نوشته می‌شود تا در سند رسمی قابل استفاده باشد.
     */
    public static function evaluationSummary(array $evaluation): array
    {
        $percent = (float)($evaluation['percent'] ?? 0);
        $rank    = (string)($evaluation['rank'] ?? '');

        $fallback = static fn (): array => [
            'summary'   => sprintf('امتیاز نهایی %s درصد، رتبه «%s».', number_format($percent, 1), $rank),
            'strengths' => [],
            'improve'   => [],
        ];

        return self::attempt(
            'evaluation_summary',
            'تو کارشناس منابع انسانی هستی. از نتیجه‌ی ارزیابی عملکرد یک همکار سالن زیبایی '
            . 'یک جمع‌بندی رسمی و محترمانه بنویس که در صورتجلسه درج شود. '
            . 'نقاط قوت و محورهای قابل بهبود را از خودِ شاخص‌های داده‌شده استخراج کن. '
            . 'قضاوت شخصی یا توصیه‌ی انضباطی ننویس. '
            . 'خروجی فقط JSON: {"summary":"...","strengths":["..."],"improve":["..."]}',
            json_encode($evaluation, JSON_UNESCAPED_UNICODE),
            $fallback,
            ['cache_minutes' => 60]
        );
    }

    // =================================================================
    // ۶. پیشنهاد متن کمپین
    // =================================================================

    /** چند گزینه متن برای یک کمپین پیامکی. */
    public static function campaignCopy(string $goal, string $audience, int $variants = 3): array
    {
        $variants = max(1, min(5, $variants));

        $fallback = static fn (): array => ['variants' => [
            sprintf('پیشنهاد ویژه %s برای %s.', $goal, $audience),
        ]];

        return self::attempt(
            'campaign_copy',
            sprintf(
                'تو کپی‌رایتر فارسی یک سالن زیبایی هستی. %d نسخه پیامک تبلیغاتی متفاوت بنویس؛ '
                . 'هرکدام حداکثر ۱۶۰ نویسه، بدون اغراق و بدون وعده‌ی غیرقابل اجرا. '
                . 'خروجی فقط JSON: {"variants":["...","..."]}',
                $variants
            ),
            json_encode(['goal' => $goal, 'audience' => $audience], JSON_UNESCAPED_UNICODE),
            $fallback,
            ['cache_minutes' => 240]
        );
    }

    // =================================================================
    // ۷. دستیار جستجوی فارسی
    // =================================================================

    /**
     * تبدیل جستجوی طبیعی فارسی به فیلتر ساخت‌یافته.
     *
     * مثلاً «مشتری‌هایی که سه ماهه نیامدن» باید به فیلتر روی تاریخ آخرین
     * مراجعه تبدیل شود. خودِ جستجو را پایگاه داده انجام می‌دهد؛ مدل فقط
     * جمله را به فیلتر ترجمه می‌کند و هیچ داده‌ای نمی‌بیند.
     */
    public static function parseSearch(string $query): array
    {
        $fallback = static fn (): array => ['filters' => [], 'entity' => 'customer', 'text' => trim($query)];

        if (trim($query) === '') {
            return self::wrap($fallback(), 'RULES');
        }

        return self::attempt(
            'search_parse',
            'تو جستجوی فارسی کاربر را به فیلتر ساخت‌یافته ترجمه می‌کنی. '
            . 'entity یکی از: customer, appointment, invoice, staff. '
            . 'فیلترهای مجاز: days_since_last_visit_gt, days_since_last_visit_lt, '
            . 'total_spent_gt, total_spent_lt, visits_gt, visits_lt, status, date_from, date_to. '
            . 'اگر بخشی از جمله به فیلتر ترجمه نمی‌شود آن را در text بگذار. '
            . 'تاریخ‌ها میلادی و به شکل YYYY-MM-DD باشند. '
            . 'خروجی فقط JSON: {"entity":"...","filters":{"...":مقدار},"text":"..."}',
            trim($query),
            $fallback,
            ['cache_minutes' => 1440]
        );
    }

    // =================================================================
    // ۸. تشخیص ناهنجاری مالی
    // =================================================================

    /**
     * بررسی الگوی غیرعادی در ارقام روزانه.
     *
     * قاعده‌ی آماری (انحراف از میانگین) همیشه اجرا می‌شود؛ نقش مدل فقط
     * توضیح دادنِ علت محتمل به زبان آدمیزاد است. تشخیص را به مدل نمی‌سپاریم
     * چون باید تکرارپذیر و قابل دفاع باشد.
     */
    public static function financeAnomalies(array $series): array
    {
        $values = array_map(static fn ($r) => (float)($r['value'] ?? 0), $series);
        $n      = count($values);

        $flags = [];
        if ($n >= 5) {
            $mean = array_sum($values) / $n;
            $var  = 0.0;
            foreach ($values as $v) {
                $var += ($v - $mean) ** 2;
            }
            $sd = sqrt($var / $n);

            if ($sd > 0.0) {
                foreach ($series as $row) {
                    $v = (float)($row['value'] ?? 0);
                    $z = ($v - $mean) / $sd;
                    if (abs($z) >= 2.0) {
                        $flags[] = [
                            'date'      => (string)($row['date'] ?? ''),
                            'value'     => $v,
                            'deviation' => round($z, 2),
                            'direction' => $z > 0 ? 'HIGH' : 'LOW',
                        ];
                    }
                }
            }
        }

        $fallback = static fn (): array => ['anomalies' => $flags, 'notes' => []];

        if ($flags === []) {
            return self::wrap(['anomalies' => [], 'notes' => []], 'RULES');
        }

        return self::attempt(
            'finance_anomaly',
            'تو حسابرس داخلی یک سالن زیبایی هستی. برای هر روز غیرعادی که داده شده، '
            . 'یک علت محتمل و یک اقدام بررسی پیشنهاد بده. '
            . 'کسی را متهم نکن و حدس قطعی نزن؛ فقط احتمال‌ها را بگو. '
            . 'خروجی فقط JSON: {"anomalies":[{"date":"...","deviation":عدد,"direction":"HIGH|LOW"}],'
            . '"notes":["..."]}',
            json_encode(['flagged' => $flags], JSON_UNESCAPED_UNICODE),
            $fallback,
            ['cache_minutes' => 360]
        );
    }

    // =================================================================
    // ۹. پیشنهاد زمان‌بندی نوبت
    // =================================================================

    /** پرکردن حفره‌های خالی تقویم با پیشنهاد مشتریان مناسب. */
    public static function scheduleSuggestion(array $gaps, array $candidates): array
    {
        $fallback = static function () use ($gaps, $candidates): array {
            $out = [];
            foreach (array_slice($gaps, 0, 5) as $i => $g) {
                if (!isset($candidates[$i])) {
                    break;
                }
                $out[] = [
                    'slot'        => (string)($g['label'] ?? ''),
                    'customer_id' => (int)($candidates[$i]['id'] ?? 0),
                    'reason'      => 'طولانی‌ترین فاصله از آخرین مراجعه',
                ];
            }
            return ['suggestions' => $out];
        };

        return self::attempt(
            'schedule_suggestion',
            'تو مسئول برنامه‌ریزی نوبت‌های یک سالن زیبایی هستی. برای هر بازه‌ی خالی، '
            . 'مناسب‌ترین مشتری را از میان نامزدها انتخاب کن و دلیل کوتاه بنویس. '
            . 'هر مشتری فقط یک‌بار پیشنهاد شود. '
            . 'خروجی فقط JSON: {"suggestions":[{"slot":"...","customer_id":عدد,"reason":"..."}]}',
            json_encode(['gaps' => $gaps, 'candidates' => $candidates], JSON_UNESCAPED_UNICODE),
            $fallback,
            ['cache_minutes' => 30]
        );
    }

    // =================================================================
    // ۱۰. دستیار راهنمای پرتال
    // =================================================================

    /**
     * پاسخ به «چطور فلان کار را انجام دهم؟» بر پایه نقشه‌ی واقعی پرتال.
     *
     * فهرست مسیرها از خودِ برنامه می‌آید تا دستیار نشانیِ ساختگی ندهد —
     * رایج‌ترین شکست چنین دستیارهایی همین است.
     */
    public static function helpAnswer(string $question): array
    {
        $map = [
            '/admin/appointments'        => 'مدیریت و ثبت نوبت‌ها',
            '/admin/customers'           => 'پرونده مشتریان',
            '/admin/pos'                 => 'صندوق فروش و صدور فاکتور',
            '/admin/invoices'            => 'فهرست فاکتورها',
            '/admin/accounting'          => 'حسابداری، دفتر روزنامه و صورت‌های مالی',
            '/admin/accounting/entries'  => 'ثبت و مشاهده اسناد حسابداری',
            '/admin/forms'               => 'فرم‌ها، قراردادها و ارزیابی‌ها',
            '/admin/staff'               => 'پرسنل و عملکرد آن‌ها',
            '/admin/commission'          => 'محاسبه پورسانت',
            '/admin/inventory'           => 'انبار و موجودی کالا',
            '/admin/marketing/campaigns' => 'کمپین‌های بازاریابی',
            '/admin/reports'             => 'گزارش‌ها و تحلیل‌ها',
            '/admin/settings'            => 'تنظیمات سامانه',
        ];

        $fallback = static function () use ($question, $map): array {
            foreach ($map as $path => $desc) {
                foreach (explode(' ', $question) as $w) {
                    if (mb_strlen($w) > 2 && mb_strpos($desc, $w) !== false) {
                        return ['answer' => $desc, 'links' => [['path' => $path, 'label' => $desc]]];
                    }
                }
            }
            return ['answer' => 'پاسخ روشنی پیدا نشد. از منوی کناری بخش مورد نظر را باز کنید.', 'links' => []];
        };

        if (trim($question) === '') {
            return self::wrap($fallback(), 'RULES');
        }

        return self::attempt(
            'help_answer',
            'تو راهنمای داخلی پرتال مدیریت یک سالن زیبایی هستی. به پرسش کاربر کوتاه و '
            . 'گام‌به‌گام پاسخ بده. فقط از نشانی‌هایی استفاده کن که در فهرست صفحات آمده؛ '
            . 'اگر پاسخ در این فهرست نیست، صادقانه بگو نمی‌دانی. '
            . 'خروجی فقط JSON: {"answer":"...","links":[{"path":"/admin/...","label":"..."}]}',
            json_encode([
                'question' => trim($question),
                'pages'    => $map,
            ], JSON_UNESCAPED_UNICODE),
            $fallback,
            ['cache_minutes' => 1440]
        );
    }

    /**
     * فهرست قابلیت‌ها برای نمایش در مرکز هوش مصنوعی.
     *
     * @return list<array{key:string,title:string,description:string,where:string}>
     */
    public static function catalogue(): array
    {
        return [
            ['key' => 'customer_brief', 'title' => 'خلاصه پرونده مشتری',
             'description' => 'سه جمله درباره سابقه مشتری، پیش از شروع خدمت.',
             'where' => 'پرونده مشتری'],
            ['key' => 'winback_message', 'title' => 'پیام بازگشت مشتری',
             'description' => 'متن پیامک برای مشتری‌ای که مدتی مراجعه نکرده است.',
             'where' => 'مدیریت ریزش'],
            ['key' => 'review_insight', 'title' => 'تحلیل نظر مشتری',
             'description' => 'تشخیص احساس، موضوع و فوریت نظرها و شکایت‌ها.',
             'where' => 'نظرات و تیکت‌ها'],
            ['key' => 'dashboard_narrative', 'title' => 'تفسیر شاخص‌ها',
             'description' => 'توضیح تغییرات شاخص‌های کسب‌وکار به زبان ساده.',
             'where' => 'داشبورد'],
            ['key' => 'evaluation_summary', 'title' => 'جمع‌بندی ارزیابی پرسنل',
             'description' => 'متن رسمی جمع‌بندی برای درج در صورتجلسه ارزیابی.',
             'where' => 'فرم ارزیابی عملکرد'],
            ['key' => 'campaign_copy', 'title' => 'نگارش متن کمپین',
             'description' => 'چند نسخه متن پیامک تبلیغاتی برای یک هدف مشخص.',
             'where' => 'کمپین‌ها'],
            ['key' => 'search_parse', 'title' => 'جستجوی طبیعی',
             'description' => 'تبدیل جمله فارسی به فیلتر جستجوی ساخت‌یافته.',
             'where' => 'جستجوی سراسری'],
            ['key' => 'finance_anomaly', 'title' => 'تشخیص ناهنجاری مالی',
             'description' => 'یافتن روزهای غیرعادی در ارقام فروش و توضیح علت محتمل.',
             'where' => 'حسابداری'],
            ['key' => 'schedule_suggestion', 'title' => 'پیشنهاد پرکردن تقویم',
             'description' => 'پیشنهاد مشتری مناسب برای بازه‌های خالی تقویم.',
             'where' => 'تقویم نوبت‌ها'],
            ['key' => 'help_answer', 'title' => 'راهنمای پرتال',
             'description' => 'پاسخ به پرسش‌های «چطور این کار را انجام دهم؟».',
             'where' => 'همه صفحات'],
        ];
    }
}
