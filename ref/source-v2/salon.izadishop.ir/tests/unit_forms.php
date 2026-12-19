<?php
declare(strict_types=1);

/**
 * Forms Engine — pure-logic tests (no database).
 *
 * Covers the parts where a bug would be expensive: schema validation, the
 * formula evaluator that prices services, and the weighted scoring that feeds
 * staff payroll and ranking.
 */

use App\Core\Exceptions\ValidationException;
use App\Services\Forms\FormCalculator;
use App\Services\Forms\FormSchema;

/* ------------------------------------------------------- schema definition */

T::suite('فرم‌ها — تعریف اسکیما');

$fields = FormSchema::normalise([
    ['key' => 'Base Price', 'label' => 'قیمت پایه', 'type' => 'money', 'required' => true],
    ['key' => 'extra',      'label' => 'اضافه قیمت', 'type' => 'money'],
]);
T::same('base_price', $fields[0]['key'], 'شناسه فیلد نرمال‌سازی می‌شود');
T::same(true, $fields[0]['required'], 'الزامی بودن حفظ می‌شود');
T::same('full', $fields[1]['width'], 'عرض پیش‌فرض full است');

T::throws(
    static fn () => FormSchema::normalise([]),
    ValidationException::class,
    'فرم بدون فیلد رد می‌شود'
);
T::throws(
    static fn () => FormSchema::normalise([
        ['key' => 'a', 'label' => 'الف', 'type' => 'text'],
        ['key' => 'a', 'label' => 'دوم', 'type' => 'text'],
    ]),
    ValidationException::class,
    'شناسه تکراری رد می‌شود'
);
T::throws(
    static fn () => FormSchema::normalise([['key' => 'a', 'label' => 'الف', 'type' => 'rocket']]),
    ValidationException::class,
    'نوع فیلد ناشناخته رد می‌شود'
);
T::throws(
    static fn () => FormSchema::normalise([
        ['key' => 'a', 'label' => 'الف', 'type' => 'score', 'min' => 10, 'max' => 5],
    ]),
    ValidationException::class,
    'حداقل بزرگ‌تر از حداکثر رد می‌شود'
);

/* ------------------------------------------------------- value validation */

T::suite('فرم‌ها — اعتبارسنجی مقادیر');

$schema = FormSchema::normalise([
    ['key' => 'name',    'label' => 'نام',      'type' => 'text',   'required' => true],
    ['key' => 'price',   'label' => 'مبلغ',     'type' => 'money',  'required' => true, 'min' => 0],
    ['key' => 'rate',    'label' => 'درصد',     'type' => 'percent'],
    ['key' => 'active',  'label' => 'فعال',     'type' => 'checkbox'],
    ['key' => 'grade',   'label' => 'درجه',     'type' => 'select', 'options' => ['a', 'b']],
    ['key' => 'visited', 'label' => 'تاریخ',    'type' => 'date'],
]);

$clean = FormSchema::validate($schema, [
    'name' => 'مریم', 'price' => '250000', 'rate' => '12.5',
    'active' => 'on', 'grade' => 'b', 'visited' => '2026-09-21',
]);
T::same(250000.0, $clean['price'], 'مبلغ به عدد تبدیل می‌شود');
T::same(true, $clean['active'], 'چک‌باکس به boolean تبدیل می‌شود');
T::same('b', $clean['grade'], 'گزینه معتبر پذیرفته می‌شود');

// Persian digits are the norm on a Persian keyboard — must be accepted.
$fa = FormSchema::validate($schema, ['name' => 'سارا', 'price' => '۱۲۳۴۵۰']);
T::same(123450.0, $fa['price'], 'ارقام فارسی در مبلغ پذیرفته می‌شوند');

// Thousands separators get pasted from spreadsheets constantly.
$sep = FormSchema::validate($schema, ['name' => 'سارا', 'price' => '1,250,000']);
T::same(1250000.0, $sep['price'], 'جداکننده هزارگان نادیده گرفته می‌شود');

T::throws(
    static fn () => FormSchema::validate($schema, ['name' => 'سارا']),
    ValidationException::class,
    'فیلد الزامی خالی رد می‌شود'
);
T::throws(
    static fn () => FormSchema::validate($schema, ['name' => 'س', 'price' => '-5']),
    ValidationException::class,
    'مبلغ منفی رد می‌شود'
);
T::throws(
    static fn () => FormSchema::validate($schema, ['name' => 'س', 'price' => '10', 'rate' => '140']),
    ValidationException::class,
    'درصد بیش از ۱۰۰ رد می‌شود'
);
T::throws(
    static fn () => FormSchema::validate($schema, ['name' => 'س', 'price' => '10', 'grade' => 'z']),
    ValidationException::class,
    'گزینه خارج از فهرست رد می‌شود'
);
T::throws(
    static fn () => FormSchema::validate($schema, ['name' => 'س', 'price' => '10', 'visited' => '1405/06/30']),
    ValidationException::class,
    'تاریخ شمسی خام در فیلد تاریخ رد می‌شود (باید میلادی ذخیره شود)'
);

// Drafts must save even when incomplete, otherwise "Save Draft" is a lie.
$draft = FormSchema::validate($schema, ['name' => 'نیمه‌کاره'], true);
T::same(null, $draft['price'], 'در پیش‌نویس فیلد الزامی خالی مجاز است');

/* ----------------------------------------------------------- the formula */

T::suite('فرم‌ها — موتور محاسبه قیمت');

$vals = ['base_price' => 500000, 'extra' => 120000, 'discount' => 70000];
T::same(550000.0, FormCalculator::evaluate('base_price + extra - discount', $vals), 'قیمت نهایی درست محاسبه می‌شود');
T::same(10.0, FormCalculator::evaluate('(2 + 3) * 2', []), 'پرانتز و اولویت عملگر رعایت می‌شود');
T::same(0.0, FormCalculator::evaluate('unknown_field * 3', []), 'فیلد ناموجود صفر در نظر گرفته می‌شود');
T::same(-5.0, FormCalculator::evaluate('-5', []), 'منفی یکانی پشتیبانی می‌شود');
T::same(null, FormCalculator::evaluate('10 / 0', []), 'تقسیم بر صفر به‌جای خطا null برمی‌گرداند');
T::same(null, FormCalculator::evaluate('2 +', []), 'عبارت ناقص null برمی‌گرداند');

// The parser must never execute anything — admins can edit formulas.
T::same(null, FormCalculator::evaluate('phpinfo()', []), 'فراخوانی تابع اجرا نمی‌شود');
T::same(null, FormCalculator::evaluate('`ls`', []), 'کاراکتر شل رد می‌شود');

/* --------------------------------------------------- computed field pass */

T::suite('فرم‌ها — فیلد محاسبه‌شده');

$priceSchema = FormSchema::normalise([
    ['key' => 'base_price', 'label' => 'قیمت پایه',  'type' => 'money'],
    ['key' => 'extra',      'label' => 'اضافه قیمت', 'type' => 'money'],
    ['key' => 'discount',   'label' => 'تخفیف',      'type' => 'money'],
    ['key' => 'final_price', 'label' => 'قیمت نهایی', 'type' => 'computed',
     'formula' => 'base_price + extra - discount'],
]);

$applied = FormCalculator::apply($priceSchema, [
    'base_price' => 800000, 'extra' => 50000, 'discount' => 100000,
]);
T::same(750000.0, $applied['final_price'], 'قیمت نهایی توسط سرور محاسبه می‌شود');

// A client-supplied value for a computed field must be overwritten.
$tampered = FormCalculator::apply($priceSchema, [
    'base_price' => 800000, 'extra' => 0, 'discount' => 0, 'final_price' => 1,
]);
T::same(800000.0, $tampered['final_price'], 'مقدار دستکاری‌شده سمت کلاینت بازنویسی می‌شود');

// Circular formulas must terminate instead of hanging the request.
$circular = FormSchema::normalise([
    ['key' => 'a', 'label' => 'الف', 'type' => 'computed', 'formula' => 'b + 1'],
    ['key' => 'b', 'label' => 'ب',   'type' => 'computed', 'formula' => 'a + 1'],
]);
$res = FormCalculator::apply($circular, []);
T::ok(is_float($res['a']) && is_float($res['b']), 'فرمول حلقه‌ای متوقف می‌شود و برنامه قفل نمی‌کند');

/* ------------------------------------------------------- weighted scoring */

T::suite('فرم‌ها — امتیازدهی وزنی (زنجیره ارزیابی)');

$evalSchema = FormSchema::normalise([
    ['key' => 'satisfaction', 'label' => 'رضایت مشتری', 'type' => 'score', 'min' => 0, 'max' => 5,   'weight' => 40],
    ['key' => 'sales',        'label' => 'میزان فروش',  'type' => 'score', 'min' => 0, 'max' => 100, 'weight' => 40],
    ['key' => 'discipline',   'label' => 'نظم',         'type' => 'score', 'min' => 0, 'max' => 5,   'weight' => 20],
    ['key' => 'note',         'label' => 'توضیح',       'type' => 'textarea'],
]);

$perfect = FormCalculator::summary($evalSchema, ['satisfaction' => 5, 'sales' => 100, 'discipline' => 5]);
T::same(100.0, $perfect['percent'], 'امتیاز کامل ۱۰۰ درصد می‌شود');
T::same(100.0, $perfect['total_weight'], 'مجموع وزن‌ها درست است');

// Different scales must normalise — this is the whole point of the weighting.
$mixed = FormCalculator::summary($evalSchema, ['satisfaction' => 5, 'sales' => 50, 'discipline' => 0]);
T::same(60.0, $mixed['percent'], 'مقیاس‌های متفاوت به‌درستی نرمال‌سازی می‌شوند');

$empty = FormCalculator::summary($evalSchema, []);
T::same(0.0, $empty['percent'], 'فرم خالی امتیاز صفر می‌گیرد');
T::same(true, $empty['has_score'], 'فرم ارزیابی به‌عنوان امتیازی شناخته می‌شود');

$noScore = FormCalculator::summary(
    FormSchema::normalise([['key' => 'x', 'label' => 'متن', 'type' => 'text']]),
    ['x' => 'سلام']
);
T::same(false, $noScore['has_score'], 'فرم غیرامتیازی به‌درستی تشخیص داده می‌شود');

// A field with zero weight must not dilute the result.
$zeroWeight = FormCalculator::summary(
    FormSchema::normalise([
        ['key' => 'a', 'label' => 'الف', 'type' => 'score', 'min' => 0, 'max' => 10, 'weight' => 50],
        ['key' => 'b', 'label' => 'ب',   'type' => 'score', 'min' => 0, 'max' => 10, 'weight' => 0],
    ]),
    ['a' => 10, 'b' => 0]
);
T::same(100.0, $zeroWeight['percent'], 'فیلد با وزن صفر در محاسبه اثر ندارد');
