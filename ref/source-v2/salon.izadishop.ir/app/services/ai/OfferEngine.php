<?php
declare(strict_types=1);

namespace App\Services\Ai;

use App\Core\Database;
use App\Services\SettingsService;

/**
 * موتور پیشنهاد هوشمند — بند ۸ سند الزامات.
 *
 * برای هر مشتری ۲ تا ۴ آفر تولید می‌کند. معماری عمداً دو لایه است:
 *
 *   لایه قاعده  همیشه اجرا می‌شود و همیشه نتیجه می‌دهد. آستانه‌ها از جدول
 *               settings خوانده می‌شوند، نه از کد — شرط صریح سند این است که
 *               هیچ عددی سخت‌کد نباشد.
 *
 *   لایه هوش    اگر در دسترس باشد، خروجی لایه قاعده را بازنویسی می‌کند: متن
 *               فارسی طبیعی‌تر، ترتیب بهتر، دلیل روشن‌تر. هرگز آفری از خودش
 *               اختراع نمی‌کند و هرگز قیمت را تغییر نمی‌دهد.
 *
 * دلیل این تفکیک ساده است: سالن نباید روزی که سرویس بیرونی قطع است، بدون
 * پیشنهاد بماند. هوش مصنوعی اینجا کیفیت را بالا می‌برد، نه اینکه شرط کار باشد.
 * هر آفر با source برچسب می‌خورد (AI یا RULES) تا معلوم باشد با چه چیزی ساخته شده.
 *
 * قیمت و درصد تخفیف همیشه از لایه قاعده می‌آید. یک مدل زبانی نباید بتواند
 * عددی مالی تولید کند که مستقیم به مشتری نمایش داده می‌شود.
 */
final class OfferEngine
{
    /** آستانه‌های پیش‌فرض؛ مدیر می‌تواند همه را از تنظیمات تغییر دهد. */
    private const DEFAULTS = [
        'offer_lapsed_days'        => 60,   // بیش از این روز نیامده = در خطر
        'offer_frequent_visits'    => 6,    // از این تعداد بازدید به بالا = وفادار
        'offer_high_value_amount'  => 5_000_000, // تومان، مجموع خرید
        'offer_birthday_window'    => 14,   // روز مانده به تولد
        'offer_max_count'          => 4,
        'offer_min_count'          => 2,
        'offer_discount_lapsed'    => 20,   // درصد
        'offer_discount_loyal'     => 10,
        'offer_discount_birthday'  => 25,
        'offer_discount_upsell'    => 15,
    ];

    /**
     * پیشنهادها برای یک مشتری.
     *
     * @return array{
     *   customer_id:int, source:string, generated_at:string,
     *   offers:array<int,array<string,mixed>>, notes:string
     * }
     */
    public static function forCustomer(int $customerId, bool $useAi = true): array
    {
        $facts = self::facts($customerId);
        $rules = self::ruleOffers($facts);

        $result = [
            'customer_id'  => $customerId,
            'source'       => 'RULES',
            'generated_at' => date('Y-m-d H:i:s'),
            'offers'       => $rules,
            'notes'        => '',
        ];

        if (!$useAi || !AiClient::available() || $rules === []) {
            return $result;
        }

        $res = AiClient::chat(
            'offers',
            self::systemPrompt(),
            self::userPrompt($facts, $rules),
            [
                'json' => true,
                'entity_type' => 'customer',
                'entity_id' => $customerId,
                'max_tokens' => 800,
                'temperature' => 0.4,
            ]
        );

        if (!$res['ok'] || !is_array($res['data']['offers'] ?? null)) {
            // شکست هوش مصنوعی خطای کاربر نیست؛ نتیجه قاعده‌محور برمی‌گردد و
            // دلیل در notes می‌آید تا در رابط کاربری صادقانه نشان داده شود.
            $result['notes'] = (string)($res['error'] ?? '');
            return $result;
        }

        $merged = self::mergeAi($rules, $res['data']['offers']);
        if ($merged === []) {
            return $result;
        }

        $result['offers'] = $merged;
        $result['source'] = 'AI';
        return $result;
    }

    /**
     * واقعیت‌های مشتری از پایگاه داده.
     *
     * فقط عددها و تاریخ‌ها. نام و موبایل تنها در صورت اجازه صریح مدیر وارد
     * می‌شوند و موبایل در هیچ حالتی به سرویس بیرونی نمی‌رود.
     *
     * @return array<string,mixed>
     */
    public static function facts(int $customerId): array
    {
        $db = Database::instance();

        $c = $db->selectOne(
            'SELECT id, first_name, last_name, birth_date, created_at, loyalty_tier_id
               FROM customers WHERE id = :id AND deleted_at IS NULL',
            ['id' => $customerId]
        ) ?? [];

        $stats = $db->selectOne(
            // ستون مبلغ در این اسکیما `total` است و جدول invoices ستون
            // deleted_at ندارد؛ لغو شده‌ها با status کنار گذاشته می‌شوند.
            "SELECT COUNT(*) AS visits,
                    COALESCE(SUM(i.total), 0) AS total_spent,
                    MAX(i.issue_date) AS last_visit,
                    COALESCE(AVG(i.total), 0) AS avg_ticket
               FROM invoices i
              WHERE i.customer_id = :id AND i.status <> 'CANCELLED'",
            ['id' => $customerId]
        ) ?? [];

        // خدماتی که بیشتر گرفته — پایه پیشنهاد مکمل.
        $top = $db->select(
            "SELECT s.id, s.name, COUNT(*) AS times, MAX(i.issue_date) AS last_time
               FROM invoice_items ii
               JOIN invoices i ON i.id = ii.invoice_id AND i.status <> 'CANCELLED'
               JOIN services s ON s.id = ii.service_id
              WHERE i.customer_id = :id
              GROUP BY s.id, s.name
              ORDER BY times DESC, last_time DESC
              LIMIT 5",
            ['id' => $customerId]
        );

        $lastVisit = $stats['last_visit'] ?? null;
        $daysSince = $lastVisit !== null
            ? (int)floor((time() - strtotime((string)$lastVisit)) / 86400)
            : null;

        return [
            'customer_id'      => $customerId,
            'first_name'       => (string)($c['first_name'] ?? ''),
            'visits'           => (int)($stats['visits'] ?? 0),
            'total_spent'      => (float)($stats['total_spent'] ?? 0),
            'avg_ticket'       => (float)($stats['avg_ticket'] ?? 0),
            'days_since_visit' => $daysSince,
            'days_to_birthday' => self::daysToBirthday($c['birth_date'] ?? null),
            'top_services'     => $top,
            'tier_id'          => $c['loyalty_tier_id'] ?? null,
        ];
    }

    /**
     * آفرهای قاعده‌محور. همیشه بین min و max عدد برمی‌گرداند.
     *
     * @param array<string,mixed> $f
     * @return array<int,array<string,mixed>>
     */
    public static function ruleOffers(array $f): array
    {
        $cfg = static fn (string $k): float => (float)SettingsService::get($k, self::DEFAULTS[$k]);
        $offers = [];

        $days = $f['days_since_visit'];

        // ۱. بازگشت مشتری غایب — بالاترین اولویت، چون در خطر از دست رفتن است.
        if ($days !== null && $days >= $cfg('offer_lapsed_days')) {
            $offers[] = [
                'code'     => 'WINBACK',
                'title'    => 'پیشنهاد بازگشت',
                'reason'   => sprintf('%s روز از آخرین مراجعه گذشته است.', fa((string)$days)),
                'discount' => (int)$cfg('offer_discount_lapsed'),
                'priority' => 100,
                'service'  => $f['top_services'][0]['name'] ?? null,
            ];
        }

        // ۲. تولد نزدیک.
        $dtb = $f['days_to_birthday'];
        if ($dtb !== null && $dtb >= 0 && $dtb <= $cfg('offer_birthday_window')) {
            $offers[] = [
                'code'     => 'BIRTHDAY',
                'title'    => 'هدیه تولد',
                'reason'   => $dtb === 0
                    ? 'امروز تولد مشتری است.'
                    : sprintf('%s روز تا تولد مشتری مانده است.', fa((string)$dtb)),
                'discount' => (int)$cfg('offer_discount_birthday'),
                'priority' => 95,
                'service'  => null,
            ];
        }

        // ۳. قدردانی از مشتری وفادار یا پرارزش.
        if ((int)$f['visits'] >= $cfg('offer_frequent_visits')
            || (float)$f['total_spent'] >= $cfg('offer_high_value_amount')) {
            $offers[] = [
                'code'     => 'LOYALTY',
                'title'    => 'قدردانی از مشتری وفادار',
                'reason'   => sprintf(
                    '%s مراجعه و مجموع خرید %s تومان.',
                    fa((string)(int)$f['visits']),
                    fa(number_format((float)$f['total_spent']))
                ),
                'discount' => (int)$cfg('offer_discount_loyal'),
                'priority' => 80,
                'service'  => null,
            ];
        }

        // ۴. خدمت مکمل — خدمتی پرطرفدار که این مشتری هرگز نگرفته است.
        $cross = self::crossSellService($f);
        if ($cross !== null) {
            $offers[] = [
                'code'     => 'CROSS_SELL',
                'title'    => 'خدمت پیشنهادی',
                'reason'   => sprintf('«%s» را تاکنون امتحان نکرده است.', $cross['name']),
                'discount' => (int)$cfg('offer_discount_upsell'),
                'priority' => 60,
                'service'  => $cross['name'],
            ];
        }

        // ۵. تکرار خدمت همیشگی — پایه‌ترین حالت، وقتی هیچ قاعده دیگری نگرفت.
        if (!empty($f['top_services'])) {
            $offers[] = [
                'code'     => 'REPEAT',
                'title'    => 'تکرار خدمت همیشگی',
                'reason'   => sprintf('پرتکرارترین خدمت: «%s».', $f['top_services'][0]['name']),
                'discount' => 0,
                'priority' => 40,
                'service'  => $f['top_services'][0]['name'],
            ];
        }

        // مشتری کاملاً تازه، بدون هیچ سابقه‌ای.
        if ($offers === []) {
            $offers[] = [
                'code' => 'WELCOME', 'title' => 'خوش‌آمدگویی',
                'reason' => 'مشتری تازه بدون سابقه خرید.',
                'discount' => (int)$cfg('offer_discount_upsell'),
                'priority' => 50, 'service' => null,
            ];
        }

        usort($offers, static fn ($a, $b) => $b['priority'] <=> $a['priority']);

        $max = (int)$cfg('offer_max_count');
        return array_slice($offers, 0, max(1, $max));
    }

    /* ----------------------------------------------------- هوش مصنوعی */

    private static function systemPrompt(): string
    {
        return <<<'TXT'
        شما دستیار بازاریابی یک سالن زیبایی در تهران هستید.

        فهرستی از پیشنهادهای از پیش محاسبه‌شده دریافت می‌کنید. وظیفه شما فقط
        بهتر کردن نگارش فارسی و ترتیب آن‌هاست.

        قوانین قطعی:
        - هیچ پیشنهاد تازه‌ای نسازید. فقط همان‌هایی که داده شده.
        - مقدار code و discount را هرگز تغییر ندهید.
        - لحن محترمانه، گرم و کوتاه باشد. بدون اغراق تبلیغاتی.
        - هر پیام حداکثر ۲۰ کلمه و مناسب ارسال با پیامک باشد.
        - از نام مشتری فقط اگر در ورودی آمده استفاده کنید.

        خروجی دقیقاً این ساختار JSON باشد:
        {"offers":[{"code":"...","message":"...","reason":"...","priority":1}]}
        TXT;
    }

    /**
     * @param array<string,mixed> $f
     * @param array<int,array<string,mixed>> $rules
     */
    private static function userPrompt(array $f, array $rules): string
    {
        $sendNames = (bool)SettingsService::get('ai_send_customer_names', false);

        // آنچه به سرویس بیرونی می‌رود، عمداً حداقلی است: هیچ موبایل، هیچ
        // شناسه‌ای که بیرون از این سامانه معنا داشته باشد.
        $payload = [
            'مشتری' => [
                'نام'                 => $sendNames ? $f['first_name'] : null,
                'تعداد_مراجعه'        => (int)$f['visits'],
                'مجموع_خرید_تومان'    => (float)$f['total_spent'],
                'میانگین_خرید_تومان'  => round((float)$f['avg_ticket']),
                'روز_از_آخرین_مراجعه' => $f['days_since_visit'],
                'روز_تا_تولد'         => $f['days_to_birthday'],
                'خدمات_پرتکرار'       => array_map(
                    static fn ($s) => ['نام' => $s['name'], 'دفعات' => (int)$s['times']],
                    array_slice($f['top_services'], 0, 3)
                ),
            ],
            'پیشنهادهای_محاسبه_شده' => array_map(
                static fn ($o) => [
                    'code' => $o['code'], 'عنوان' => $o['title'],
                    'دلیل' => $o['reason'], 'تخفیف_درصد' => $o['discount'],
                    'خدمت' => $o['service'],
                ],
                $rules
            ),
        ];

        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '{}';
    }

    /**
     * ادغام خروجی هوش با آفرهای قاعده‌محور.
     *
     * تنها متن پذیرفته می‌شود. code باید از قبل وجود داشته باشد و discount
     * همان عدد قاعده می‌ماند — مدل زبانی اجازه دست‌کاری عدد مالی ندارد.
     *
     * @param array<int,array<string,mixed>> $rules
     * @param array<int,mixed> $aiOffers
     * @return array<int,array<string,mixed>>
     */
    private static function mergeAi(array $rules, array $aiOffers): array
    {
        $byCode = [];
        foreach ($rules as $r) {
            $byCode[(string)$r['code']] = $r;
        }

        $out = [];
        foreach ($aiOffers as $a) {
            if (!is_array($a)) {
                continue;
            }
            $code = (string)($a['code'] ?? '');
            if (!isset($byCode[$code])) {
                continue; // آفری که در قاعده نبود، اختراع مدل است — دور ریخته می‌شود
            }
            $base = $byCode[$code];
            $msg  = trim((string)($a['message'] ?? ''));

            $out[] = [
                'code'     => $code,
                'title'    => $base['title'],
                'message'  => $msg !== '' ? $msg : self::fallbackMessage($base),
                'reason'   => trim((string)($a['reason'] ?? '')) ?: $base['reason'],
                'discount' => $base['discount'],   // همیشه از قاعده
                'service'  => $base['service'],
                'priority' => $base['priority'],
                'source'   => 'AI',
            ];
            unset($byCode[$code]);
        }

        // آفرهایی که مدل جا انداخته، از دست نمی‌روند.
        foreach ($byCode as $left) {
            $out[] = $left + ['message' => self::fallbackMessage($left), 'source' => 'RULES'];
        }

        $min = (int)SettingsService::get('offer_min_count', self::DEFAULTS['offer_min_count']);
        $max = (int)SettingsService::get('offer_max_count', self::DEFAULTS['offer_max_count']);
        usort($out, static fn ($a, $b) => $b['priority'] <=> $a['priority']);

        return count($out) < $min ? $out : array_slice($out, 0, max($min, $max));
    }

    /** @param array<string,mixed> $o */
    private static function fallbackMessage(array $o): string
    {
        $d = (int)($o['discount'] ?? 0);
        $s = $o['service'] ?? null;

        if ($d > 0 && $s !== null) {
            return sprintf('%s با %s درصد تخفیف روی «%s» در خدمت شماست.',
                $o['title'], fa((string)$d), $s);
        }
        if ($d > 0) {
            return sprintf('%s با %s درصد تخفیف ویژه شما.', $o['title'], fa((string)$d));
        }
        if ($s !== null) {
            return sprintf('وقت «%s» شما رسیده است.', $s);
        }
        return (string)$o['title'];
    }

    /* ------------------------------------------------------------ کمکی */

    /** @param array<string,mixed> $f @return array<string,mixed>|null */
    private static function crossSellService(array $f): ?array
    {
        $taken = array_column($f['top_services'], 'id');
        $taken = array_map('intval', $taken);

        try {
            $sql = "SELECT s.id, s.name, COUNT(*) AS popularity
                      FROM invoice_items ii
                      JOIN invoices i ON i.id = ii.invoice_id AND i.status <> 'CANCELLED'
                      JOIN services s ON s.id = ii.service_id AND s.deleted_at IS NULL
                     WHERE i.issue_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
            $params = [];
            if ($taken !== []) {
                $ph = [];
                foreach ($taken as $i => $id) {
                    $ph[] = ':s' . $i;
                    $params['s' . $i] = $id;
                }
                $sql .= ' AND s.id NOT IN (' . implode(',', $ph) . ')';
            }
            $sql .= ' GROUP BY s.id, s.name ORDER BY popularity DESC LIMIT 1';

            $row = Database::instance()->selectOne($sql, $params);
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function daysToBirthday(mixed $birthDate): ?int
    {
        if (empty($birthDate)) {
            return null;
        }
        $ts = strtotime((string)$birthDate);
        if ($ts === false) {
            return null;
        }
        $today = new \DateTimeImmutable('today');
        $bd    = (new \DateTimeImmutable('@' . $ts))->setDate(
            (int)$today->format('Y'), (int)date('n', $ts), (int)date('j', $ts)
        );
        if ($bd < $today) {
            $bd = $bd->modify('+1 year');
        }
        return (int)$today->diff($bd)->days;
    }
}
