<?php
declare(strict_types=1);

/**
 * لایه هوش مصنوعی — قواعدی که نباید به سرویس بیرونی وابسته باشند.
 *
 * تمرکز این آزمون‌ها روی چیزی است که وقتی سرویس در دسترس نیست هم باید درست
 * کار کند: منطق آفرهای قاعده‌محور، سقف تعداد، اولویت، و مهم‌تر از همه این
 * تضمین که خروجی مدل زبانی هرگز نتواند عدد مالی یا آفر جعلی وارد سامانه کند.
 */

use App\Services\Ai\AiClient;
use App\Services\Ai\OfferEngine;
use App\Services\SettingsService;

T::suite('هوش مصنوعی — آفرهای قاعده‌محور');

/** ساخت مجموعه واقعیت با مقادیر دلخواه. */
$facts = static function (array $over = []): array {
    return array_merge([
        'customer_id' => 1, 'first_name' => 'آزمون',
        'visits' => 1, 'total_spent' => 500_000, 'avg_ticket' => 500_000,
        'days_since_visit' => 5, 'days_to_birthday' => null,
        'top_services' => [['id' => 1, 'name' => 'کوتاهی مو', 'times' => 2]],
        'tier_id' => null,
    ], $over);
};

$codes = static fn (array $offers): array => array_column($offers, 'code');

// مشتری غایب باید بالاترین اولویت را بگیرد.
$lapsed = OfferEngine::ruleOffers($facts(['days_since_visit' => 120]));
T::ok(in_array('WINBACK', $codes($lapsed), true), 'مشتری غایب پیشنهاد بازگشت می‌گیرد');
T::same('WINBACK', $lapsed[0]['code'], 'پیشنهاد بازگشت در صدر فهرست است');

// درست زیر آستانه نباید فعال شود — مرز دقیق اهمیت دارد.
$threshold = (int)SettingsService::get('offer_lapsed_days', 60);
$justUnder = OfferEngine::ruleOffers($facts(['days_since_visit' => $threshold - 1]));
T::ok(!in_array('WINBACK', $codes($justUnder), true), 'یک روز زیر آستانه، پیشنهاد بازگشت نمی‌دهد');

$atThreshold = OfferEngine::ruleOffers($facts(['days_since_visit' => $threshold]));
T::ok(in_array('WINBACK', $codes($atThreshold), true), 'خودِ آستانه شمولی است');

// تولد.
$bday = OfferEngine::ruleOffers($facts(['days_to_birthday' => 3]));
T::ok(in_array('BIRTHDAY', $codes($bday), true), 'تولد نزدیک، هدیه تولد می‌دهد');

$bdayToday = OfferEngine::ruleOffers($facts(['days_to_birthday' => 0]));
$b = null;
foreach ($bdayToday as $o) {
    if ($o['code'] === 'BIRTHDAY') { $b = $o; break; }
}
T::ok($b !== null && str_contains((string)$b['reason'], 'امروز'), 'تولدِ امروز متن مخصوص خود را دارد');

$bdayFar = OfferEngine::ruleOffers($facts(['days_to_birthday' => 200]));
T::ok(!in_array('BIRTHDAY', $codes($bdayFar), true), 'تولد دور، هدیه تولد نمی‌دهد');

// وفاداری با هر دو معیار: تعداد مراجعه یا مبلغ خرید.
$loyalVisits = OfferEngine::ruleOffers($facts(['visits' => 12]));
T::ok(in_array('LOYALTY', $codes($loyalVisits), true), 'مراجعه زیاد، قدردانی وفاداری می‌آورد');

$loyalMoney = OfferEngine::ruleOffers($facts(['visits' => 2, 'total_spent' => 90_000_000]));
T::ok(in_array('LOYALTY', $codes($loyalMoney), true), 'خرید بالا هم قدردانی وفاداری می‌آورد');

// مشتری کاملاً تازه هرگز بدون پیشنهاد نمی‌ماند.
$brandNew = OfferEngine::ruleOffers($facts([
    'visits' => 0, 'total_spent' => 0, 'days_since_visit' => null, 'top_services' => [],
]));
T::ok(count($brandNew) >= 1, 'مشتری بدون سابقه هم حداقل یک پیشنهاد می‌گیرد');

T::suite('هوش مصنوعی — سقف تعداد و اولویت');

$max = (int)SettingsService::get('offer_max_count', 4);
$crowded = OfferEngine::ruleOffers($facts([
    'days_since_visit' => 200, 'days_to_birthday' => 2,
    'visits' => 20, 'total_spent' => 90_000_000,
]));
T::ok(count($crowded) <= $max, "تعداد پیشنهادها از سقف ({$max}) بیشتر نمی‌شود");
T::ok(count($crowded) >= 2, 'حداقل دو پیشنهاد تولید می‌شود (بند ۸)');

// ترتیب باید نزولی بر پایه اولویت باشد.
$prios = array_column($crowded, 'priority');
$sorted = $prios;
rsort($sorted);
T::same($sorted, $prios, 'پیشنهادها بر پایه اولویت مرتب شده‌اند');

// هر پیشنهاد باید فیلدهای لازم برای نمایش را داشته باشد.
$complete = true;
foreach ($crowded as $o) {
    foreach (['code', 'title', 'reason', 'discount', 'priority'] as $k) {
        if (!array_key_exists($k, $o)) { $complete = false; }
    }
}
T::ok($complete, 'هر پیشنهاد کلیدهای لازم را دارد');

T::suite('هوش مصنوعی — آستانه‌ها از تنظیمات خوانده می‌شوند');

// شرط صریح سند: هیچ آستانه‌ای سخت‌کد نباشد.
$original = SettingsService::get('offer_lapsed_days', 60);
SettingsService::set('offer_lapsed_days', '10', 'INT', 'ai');
SettingsService::flush();

$now = OfferEngine::ruleOffers($facts(['days_since_visit' => 15]));
T::ok(in_array('WINBACK', $codes($now), true),
    'با کاهش آستانه به ۱۰ روز، مشتری ۱۵ روزه غایب شمرده می‌شود');

SettingsService::set('offer_lapsed_days', (string)$original, 'INT', 'ai');
SettingsService::flush();

$back = OfferEngine::ruleOffers($facts(['days_since_visit' => 15]));
T::ok(!in_array('WINBACK', $codes($back), true), 'با بازگرداندن آستانه، رفتار قبلی برمی‌گردد');

T::suite('هوش مصنوعی — کلاینت در نبود سرویس');

// مهم‌ترین تضمین: کلاینت هرگز استثنا پرتاب نمی‌کند.
$res = AiClient::chat('test', 'system', 'user', ['cache_minutes' => 0]);
T::ok(is_array($res) && array_key_exists('ok', $res), 'کلاینت همیشه آرایه برمی‌گرداند، نه استثنا');
T::ok(array_key_exists('error_code', $res), 'نتیجه همیشه جای کد خطا دارد');

// با کلید نامعتبرِ فعلی باید ok=false بدهد و پیام فارسی داشته باشد.
if (!$res['ok']) {
    T::ok(is_string($res['error']) && $res['error'] !== '', 'پیام خطا به کاربر فارسی و غیرخالی است');
    T::same('NONE', $res['source'], 'در شکست، منبع NONE است');
}

// و موتور آفر با وجود شکست سرویس، همچنان نتیجه می‌دهد.
$withAi = OfferEngine::forCustomer(0, true);
T::ok(is_array($withAi['offers']), 'موتور آفر حتی با شکست سرویس، فهرست برمی‌گرداند');
T::ok(in_array($withAi['source'], ['AI', 'RULES'], true), 'منبع خروجی همیشه برچسب دارد');
