<?php

declare(strict_types=1);

use App\Services\Ai\AiAssistants;

/*
 * این مجموعه آزمون، «مسیر بدون هوش مصنوعی» را می‌سنجد.
 *
 * مهم‌ترین ویژگی این ده قابلیت این است که نبودِ کلید یا قطعی سرویس نباید
 * هیچ صفحه‌ای را از کار بیندازد. چون در محیط آزمون کلیدی تنظیم نیست،
 * هر فراخوانی طبیعتاً به قاعده‌ها برمی‌گردد — و دقیقاً همان چیزی است که
 * می‌خواهیم تضمین کنیم.
 */

T::suite('هوش مصنوعی — فهرست قابلیت‌ها');

$cat = AiAssistants::catalogue();
T::same(10, count($cat), 'هر ده قابلیت در فهرست هستند');

$keys = array_column($cat, 'key');
T::same(count($keys), count(array_unique($keys)), 'کلید هیچ دو قابلیتی تکراری نیست');

$complete = true;
foreach ($cat as $a) {
    if (($a['key'] ?? '') === '' || ($a['title'] ?? '') === ''
        || ($a['description'] ?? '') === '' || ($a['where'] ?? '') === '') {
        $complete = false;
    }
}
T::ok($complete, 'هر قابلیت کلید، عنوان، توضیح و محل استفاده دارد');

T::suite('هوش مصنوعی — بازگشت امن به قاعده‌ها');

// تحلیل نظر: بدون سرویس هم باید احساس را از روی واژه‌ها تشخیص دهد
$neg = AiAssistants::reviewInsight('برخورد پرسنل خیلی بد بود و خیلی دیر شد');
T::ok($neg['ok'], 'تحلیل نظر منفی بدون خطا پاسخ می‌دهد');
T::same('NEGATIVE', $neg['data']['sentiment'], 'نظر منفی درست تشخیص داده می‌شود');
T::ok($neg['data']['urgent'], 'نظر منفی برای پیگیری علامت می‌خورد');

$pos = AiAssistants::reviewInsight('عالی بود، از برخورد حرفه‌ای و تمیزی راضی بودم');
T::same('POSITIVE', $pos['data']['sentiment'], 'نظر مثبت درست تشخیص داده می‌شود');
T::ok(!$pos['data']['urgent'], 'نظر مثبت نیازی به پیگیری فوری ندارد');

$empty = AiAssistants::reviewInsight('');
T::same('RULES', $empty['source'], 'نظر خالی اصلاً به سرویس فرستاده نمی‌شود');
T::ok($empty['ok'], 'نظر خالی هم خطا تولید نمی‌کند');

// جستجوی طبیعی
$q = AiAssistants::parseSearch('');
T::same('RULES', $q['source'], 'جستجوی خالی به سرویس فرستاده نمی‌شود');
T::same([], $q['data']['filters'], 'جستجوی خالی فیلتری نمی‌سازد');

// راهنما: باید فقط نشانی‌های واقعی پرتال را بدهد
$h = AiAssistants::helpAnswer('حسابداری کجاست؟');
T::ok($h['ok'], 'راهنما بدون سرویس هم پاسخ می‌دهد');
$paths = array_column($h['data']['links'] ?? [], 'path');
$realPaths = true;
foreach ($paths as $p) {
    if (!str_starts_with((string)$p, '/admin/')) {
        $realPaths = false;
    }
}
T::ok($realPaths, 'راهنما نشانی ساختگی تولید نمی‌کند');

$h2 = AiAssistants::helpAnswer('');
T::ok($h2['ok'] && $h2['source'] === 'RULES', 'پرسش خالی به سرویس نمی‌رود');

T::suite('هوش مصنوعی — تشخیص ناهنجاری مالی');

// سری یکنواخت: هیچ روزی نباید غیرعادی شمرده شود
$flat = [];
foreach (range(1, 10) as $d) {
    $flat[] = ['date' => sprintf('2025-01-%02d', $d), 'value' => 1_000_000];
}
$r1 = AiAssistants::financeAnomalies($flat);
T::same([], $r1['data']['anomalies'], 'در سری یکنواخت ناهنجاری گزارش نمی‌شود');

// یک جهش بزرگ باید دیده شود
$spike = $flat;
$spike[5]['value'] = 9_000_000;
$r2 = AiAssistants::financeAnomalies($spike);
T::ok(count($r2['data']['anomalies']) >= 1, 'جهش ناگهانی تشخیص داده می‌شود');
T::same('HIGH', $r2['data']['anomalies'][0]['direction'] ?? '', 'جهت انحراف رو به بالا گزارش می‌شود');

// داده کم: نباید با تقسیم بر صفر یا نتیجه بی‌معنا بشکند
$r3 = AiAssistants::financeAnomalies([['date' => '2025-01-01', 'value' => 5]]);
T::same([], $r3['data']['anomalies'], 'با داده ناکافی ناهنجاری اعلام نمی‌شود');
T::ok($r3['ok'], 'داده ناکافی خطا تولید نمی‌کند');

$r4 = AiAssistants::financeAnomalies([]);
T::ok($r4['ok'], 'سری خالی بدون خطا مدیریت می‌شود');

T::suite('هوش مصنوعی — تفسیر شاخص‌ها و کمپین');

$nar = AiAssistants::dashboardNarrative([
    'فروش' => ['current' => 120, 'previous' => 100],
    'نوبت' => ['current' => 80,  'previous' => 95],
]);
T::ok($nar['ok'], 'تفسیر شاخص‌ها بدون سرویس هم کار می‌کند');
T::ok(count($nar['data']['highlights']) >= 2, 'برای هر شاخص یک نکته تولید می‌شود');

$copy = AiAssistants::campaignCopy('جذب دوباره مشتری', 'مشتریان خاموش', 3);
T::ok($copy['ok'] && count($copy['data']['variants']) >= 1, 'متن کمپین دست‌کم یک نسخه دارد');

$ev = AiAssistants::evaluationSummary(['percent' => 82.5, 'rank' => 'ممتاز']);
T::ok(str_contains($ev['data']['summary'], 'ممتاز'), 'جمع‌بندی ارزیابی شامل رتبه است');
