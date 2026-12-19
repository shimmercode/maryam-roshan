<?php

declare(strict_types=1);

use App\Services\Platform\ModuleRegistry;

/*
 * ماژول‌های اختصاصی.
 *
 * چون یک کنترلر و یک ویو به همه‌ی این ماژول‌ها سرویس می‌دهند، یک توصیف
 * معیوب می‌تواند صفحه‌ای را بشکند که دستی آزمایش نشده. این آزمون‌ها خودِ
 * توصیف‌ها را می‌سنجند تا خطا پیش از رسیدن به کاربر گرفته شود.
 */

T::suite('ماژول‌های اختصاصی — سلامت دفتر ثبت');

$all = ModuleRegistry::all();
T::ok(count($all) >= 30, 'دست‌کم سی ماژول اختصاصی تعریف شده است');

$validTypes = ['text', 'textarea', 'number', 'money', 'date', 'datetime', 'select', 'bool', 'ref'];

$badKey = $badTitle = $badPerm = $badField = $badType = $badSelect = $badDup = null;

foreach ($all as $key => $m) {
    if (!preg_match('/^[a-z_]+$/', $key)) {
        $badKey ??= $key;  // مسیر فقط حروف کوچک و زیرخط را می‌پذیرد
    }
    if (($m['title'] ?? '') === '' || ($m['description'] ?? '') === '' || ($m['icon'] ?? '') === '') {
        $badTitle ??= $key;
    }
    if (($m['permission'] ?? '') === '' || !str_contains((string)$m['permission'], '.')) {
        $badPerm ??= $key;
    }

    $seen = [];
    foreach ($m['fields'] ?? [] as $f) {
        if (count($f) < 4) {
            $badField ??= $key;
            continue;
        }
        [$name, $label, $type, $opts] = $f;
        if (!preg_match('/^[a-z_]+$/', (string)$name) || $label === '') {
            $badField ??= $key . '.' . $name;
        }
        if (!in_array($type, $validTypes, true)) {
            $badType ??= $key . '.' . $name;
        }
        if ($type === 'select' && ($opts['options'] ?? []) === []) {
            $badSelect ??= $key . '.' . $name;
        }
        if (isset($seen[$name])) {
            $badDup ??= $key . '.' . $name;
        }
        $seen[$name] = true;
    }
}

T::same(null, $badKey, 'کلید همه ماژول‌ها برای مسیر امن است');
T::same(null, $badTitle, 'همه ماژول‌ها عنوان، توضیح و آیکن دارند');
T::same(null, $badPerm, 'هر ماژول به یک مجوز معتبر گره خورده است');
T::same(null, $badField, 'ساختار همه فیلدها کامل است');
T::same(null, $badType, 'هیچ فیلدی نوع ناشناخته ندارد');
T::same(null, $badSelect, 'هر فیلد انتخابی گزینه دارد');
T::same(null, $badDup, 'نام فیلدها در هر ماژول تکراری نیست');

// نام ستون‌ها نباید با ستون‌های ساختاری جدول برخورد کند
$reserved = ['id', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'branch_id'];
$clash = null;
foreach ($all as $key => $m) {
    foreach ($m['fields'] as [$name]) {
        if (in_array($name, $reserved, true)) {
            $clash ??= $key . '.' . $name;
        }
    }
}
T::same(null, $clash, 'هیچ فیلدی با ستون‌های ساختاری جدول تداخل ندارد');

T::suite('ماژول‌های اختصاصی — نام جدول و گروه‌بندی');

T::same('mod_equipment', ModuleRegistry::table('equipment'), 'نام جدول با پیشوند mod_ ساخته می‌شود');
T::same(null, ModuleRegistry::get('ماژول-ناموجود'), 'ماژول ناشناس null برمی‌گرداند');
T::ok(ModuleRegistry::get('payroll') !== null, 'ماژول شناخته‌شده پیدا می‌شود');

$tables = array_map([ModuleRegistry::class, 'table'], array_keys($all));
T::same(count($tables), count(array_unique($tables)), 'نام هیچ دو جدولی یکسان نیست');

$groups = ModuleRegistry::byGroup();
T::ok(count($groups) >= 4, 'ماژول‌ها در چند گروه معنادار دسته‌بندی شده‌اند');

$sum = 0;
foreach ($groups as $g) {
    $sum += count($g);
}
T::same(count($all), $sum, 'هر ماژول دقیقاً در یک گروه قرار دارد');
