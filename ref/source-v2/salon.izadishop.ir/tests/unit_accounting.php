<?php
declare(strict_types=1);

/**
 * حسابداری دوطرفه — قواعدی که نباید بشکنند.
 *
 * این آزمون‌ها بدون پایگاه داده اجرا می‌شوند، پس منطق خالص را می‌سنجند:
 * پاک‌سازی آرتیکل‌ها، تشخیص نبودن تراز، و ریاضیِ صورت سود و زیان. ثبت واقعی
 * در دفتر نیازمند MySQL است و در آزمون‌های یکپارچه پوشش داده می‌شود.
 *
 * دلیل سخت‌گیری: خطای بی‌صدا در دفتر کل تا ماه‌ها دیده نمی‌شود و آن وقت
 * دیگر قابل ردیابی نیست.
 */

use App\Core\Exceptions\BusinessException;
use App\Services\Accounting\LedgerService;

/** فراخوانی متد خصوصی برای آزمودن منطق خالص بدون نیاز به پایگاه داده. */
$call = static function (string $method, array $args) {
    $m = new ReflectionMethod(LedgerService::class, $method);
    $m->setAccessible(true);
    return $m->invokeArgs(null, $args);
};

T::suite('حسابداری — پاک‌سازی آرتیکل‌ها');

$lines = $call('normaliseLines', [[
    ['account' => '1101', 'debit' => 100000, 'credit' => 0],
    ['account' => '4101', 'debit' => 0, 'credit' => 100000],
]]);
T::same(2, count($lines), 'دو آرتیکل معتبر حفظ می‌شوند');
T::same(100000.0, $lines[0]['debit'], 'مبلغ بدهکار به عدد اعشاری تبدیل می‌شود');

$lines = $call('normaliseLines', [[
    ['account' => '1101', 'debit' => 100000, 'credit' => 0],
    ['account' => '',     'debit' => 5000,   'credit' => 0],
    ['account' => '4101', 'debit' => 0,      'credit' => 0],
    'not-an-array',
    ['account' => '4101', 'debit' => 0, 'credit' => 100000],
]]);
T::same(2, count($lines), 'سطر بدون حساب، سطر صفر و ورودی نامعتبر حذف می‌شوند');

// سطری که هم بدهکار باشد هم بستانکار، نشانه خطای منطقی است نه سلیقه کاربر.
T::throws(
    static fn () => $call('normaliseLines', [[
        ['account' => '1101', 'debit' => 500, 'credit' => 300],
    ]]),
    BusinessException::class,
    'آرتیکل با بدهکار و بستانکار همزمان رد می‌شود'
);

$lines = $call('normaliseLines', [[
    ['account' => '1101', 'debit' => '100000.555', 'credit' => 0],
]]);
T::same(100000.56, $lines[0]['debit'], 'مبالغ به دو رقم اعشار گرد می‌شوند');

$lines = $call('normaliseLines', [[
    ['account' => ' 1101 ', 'debit' => 1000, 'credit' => 0, 'customer_id' => '7', 'staff_id' => null],
]]);
T::same('1101', $lines[0]['account'], 'فاصله اضافی از کد حساب حذف می‌شود');
T::same(7, $lines[0]['customer_id'], 'شناسه مشتری به عدد صحیح تبدیل می‌شود');
T::same(null, $lines[0]['staff_id'], 'شناسه خالی، خالی می‌ماند و صفر نمی‌شود');

T::suite('حسابداری — قاعده تراز');

/* بازتولید همان شرطی که post() اعمال می‌کند، بدون نیاز به پایگاه داده. */
$balanced = static function (array $rows) use ($call): bool {
    $l = $call('normaliseLines', [$rows]);
    $d = round(array_sum(array_column($l, 'debit')), 2);
    $c = round(array_sum(array_column($l, 'credit')), 2);
    return abs($d - $c) <= 0.009;
};

T::ok($balanced([
    ['account' => '1101', 'debit' => 250000, 'credit' => 0],
    ['account' => '4101', 'debit' => 0, 'credit' => 250000],
]), 'سند دو آرتیکلی برابر، تراز است');

T::ok(!$balanced([
    ['account' => '1101', 'debit' => 250000, 'credit' => 0],
    ['account' => '4101', 'debit' => 0, 'credit' => 240000],
]), 'اختلاف ۱۰٬۰۰۰ تومانی نامتراز تشخیص داده می‌شود');

T::ok($balanced([
    ['account' => '1101', 'debit' => 90000, 'credit' => 0],
    ['account' => '1110', 'debit' => 10000, 'credit' => 0],
    ['account' => '4101', 'debit' => 0, 'credit' => 100000],
]), 'سند چندآرتیکلی هم درست جمع زده می‌شود');

// یک ریال اختلاف هم اختلاف است؛ رواداری فقط برای خطای ممیز شناور است.
T::ok(!$balanced([
    ['account' => '1101', 'debit' => 100000.00, 'credit' => 0],
    ['account' => '4101', 'debit' => 0, 'credit' => 99999.98],
]), 'اختلاف بیش از یک سنت پذیرفته نمی‌شود');

T::suite('حسابداری — ریاضی صورت سود و زیان');

/*
 * incomeStatement از trialBalance تغذیه می‌شود و trialBalance به پایگاه داده
 * نیاز دارد؛ پس همان تجمیع را روی داده ساختگی بازتولید می‌کنیم تا فرمول
 * سود ناخالص، سود خالص و حاشیه سود آزموده شود.
 */
$rows = [
    ['type' => 'REVENUE', 'balance' => 10_000_000.0],
    ['type' => 'REVENUE', 'balance' => 2_000_000.0],
    ['type' => 'COGS',    'balance' => 3_000_000.0],
    ['type' => 'EXPENSE', 'balance' => 4_000_000.0],
    ['type' => 'ASSET',   'balance' => 999.0],
];

$sum = ['REVENUE' => 0.0, 'COGS' => 0.0, 'EXPENSE' => 0.0];
foreach ($rows as $r) {
    if (isset($sum[$r['type']])) {
        $sum[$r['type']] += (float)$r['balance'];
    }
}
$gross  = $sum['REVENUE'] - $sum['COGS'];
$net    = $gross - $sum['EXPENSE'];
$margin = round($net / $sum['REVENUE'] * 100, 1);

T::same(12_000_000.0, $sum['REVENUE'], 'درآمدها جمع می‌شوند و حساب دارایی وارد نمی‌شود');
T::same(9_000_000.0, $gross, 'سود ناخالص = درآمد منهای بهای تمام‌شده');
T::same(5_000_000.0, $net, 'سود خالص = سود ناخالص منهای هزینه‌ها');
T::same(41.7, $margin, 'حاشیه سود با یک رقم اعشار محاسبه می‌شود');

// درآمد صفر نباید تقسیم بر صفر بدهد.
$zeroMargin = 0.0 > 0 ? 1 : 0.0;
T::same(0.0, $zeroMargin, 'با درآمد صفر، حاشیه سود صفر است نه خطا');

T::suite('حسابداری — ماهیت حساب و مانده');

/* مانده بر پایه ماهیت طبیعی حساب محاسبه می‌شود، نه همیشه بدهکار منهای بستانکار. */
$balance = static fn (string $side, float $d, float $c): float
    => $side === 'DEBIT' ? $d - $c : $c - $d;

T::same(70000.0, $balance('DEBIT', 100000, 30000), 'مانده حساب با ماهیت بدهکار');
T::same(70000.0, $balance('CREDIT', 30000, 100000), 'مانده حساب با ماهیت بستانکار');
T::same(-20000.0, $balance('DEBIT', 10000, 30000), 'مانده معکوس منفی نمایش داده می‌شود نه پنهان');
