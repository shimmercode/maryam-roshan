<?php
declare(strict_types=1);

/**
 * جادوگر ورود اطلاعات قدیمی — آزمون‌های واحد بدون پایگاه داده.
 *
 * ⚠ داده واقعی اکسل مشتریان در محیط تست در دسترس نیست (فایل‌های ورودی
 *   گمشده‌اند) → ورودی واقعی/BLOCKED در ماتریس تست ثبت می‌شود و اینجا از
 *   فایل مصنوعی XLSX (ساخته‌شده در همین تست) استفاده می‌شود.
 */

use App\Services\Import\LegacyImportService;
use App\Services\Import\XlsxStreamingReader;

/** ساخت XLSX مصنوعی معتبر: sharedStrings + inlineStr + تاریخ با style */
function li_build_fixture(string $path): void
{
    if (is_file($path)) {
        unlink($path);
    }
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('fixture zip failed');
    }
    $ct = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $wb = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $wbRels = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';
    // 0=موبایل 1=نام 2=تاریخ 3=علی رضایی 4=۰۹۱۲۹۸۷۶۵۴۳
    $sst = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="5" uniqueCount="5">'
        . '<si><t>موبایل</t></si><si><t>نام</t></si><si><t>تاریخ</t></si>'
        . '<si><t>علی رضایی</t></si><si><t>۰۹۱۲۹۸۷۶۵۴۳</t></si>'
        . '</sst>';
    $styles = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="1"><font/></fonts><fills count="1"><fill/></fills><borders count="1"><border/></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" xfId="0"/><xf numFmtId="14" xfId="0" applyNumberFormat="1"/></cellXfs>'
        . '</styleSheet>';
    // ردیف۱ هدر | ردیف۲: عدد + inlineStr + تاریخ serial | ردیف۳: موبایل فارسی shared
    $sheet = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        . '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row>'
        . '<row r="2"><c r="A2"><v>9121234567</v></c><c r="B2" t="inlineStr"><is><t>زهرا محمدی</t></is></c><c r="C2" s="1"><v>45000</v></c></row>'
        . '<row r="3"><c r="A3" t="s"><v>4</v></c><c r="B3" t="s"><v>3</v></c><c r="C3" t="inlineStr"><is><t>۱۴۰۳/۰۲/۲۳</t></is></c></row>'
        . '</sheetData></worksheet>';

    $zip->addFromString('[Content_Types].xml', $ct);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $wb);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/sharedStrings.xml', $sst);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();
}

function li_private(string $cls, string $method): ReflectionMethod
{
    $r = new ReflectionClass($cls);
    $m = $r->getMethod($method);
    $m->setAccessible(true);
    return $m;
}

T::suite('LegacyImportService — ساختار ورودی‌ها');
$inputs = LegacyImportService::INPUTS;
T::same([1, 2, 3], array_column($inputs, 'order'), 'سه ورودی با ترتیب ۱/۲/۳ تعریف شده');
T::same(32 * 1048576, LegacyImportService::maxBytes(), 'پیش‌فرض سقف ورودی ۳۲ مگابایت است');
T::same(['xlsx', 'xlsm', 'csv'], LegacyImportService::ALLOWED_EXT, 'فرمت‌های مجاز درستند');
foreach ($inputs as $key => $def) {
    T::ok(isset($def['target']) && $def['target'] !== '', "ورودی {$key} جدول هدف دارد");
    T::ok(is_array($def['fields']) && $def['fields'] !== [], "ورودی {$key} ستون‌های تعریف‌شده دارد");
    $req = array_filter($def['fields'], static fn ($f) => !empty($f['required']));
    T::ok($req !== [], "ورودی {$key} حداقل یک ستون اجباری دارد");
}
T::ok(isset($inputs['CUSTOMER_BEHAVIOR']['fields']['mobile']['syn']), 'فیلد mobile مترادف‌های نگاشت دارد');

T::suite('LegacyImportService — اعتبارسنجی بارگذاری (preflight)');
$tmpBase = sys_get_temp_dir() . '/li_fake_' . getmypid();

file_put_contents($tmpBase . '.txt', 'hello');
$bad = LegacyImportService::preflight(['name' => 'x.txt', 'type' => 'text/plain', 'size' => 10, 'tmp_name' => $tmpBase . '.txt', 'error' => 0], 'CUSTOMER_BEHAVIOR');
T::ok($bad !== [] && str_contains(implode(' ', $bad), 'پسوند'), 'پسوند غیرمجاز رد می‌شود');

// zip خراب: سردر PK دارد تا mime zip شود ولی ساختار ندارد
file_put_contents($tmpBase . '.xlsx', "PK\x03\x04corrupted-not-a-real-zip");
$bad2 = LegacyImportService::preflight(['name' => 'x.xlsx', 'type' => 'application/zip', 'size' => 24, 'tmp_name' => $tmpBase . '.xlsx', 'error' => 0], 'CUSTOMER_BEHAVIOR');
T::ok($bad2 !== [] && (str_contains(implode(' ', $bad2), 'باز شدن') || str_contains(implode(' ', $bad2), 'سازگار نیست')), 'فایل اکسل خراب رد می‌شود');

$bad3 = LegacyImportService::preflight(['name' => 'x.csv', 'type' => 'text/csv', 'size' => 33 * 1048576, 'tmp_name' => '/dev/null', 'error' => 0], 'CUSTOMER_BEHAVIOR');
T::ok($bad3 !== [] && str_contains(implode(' ', $bad3), 'سقف'), 'فایل بزرگ‌تر از ۳۲ مگابایت رد می‌شود');

$bad4 = LegacyImportService::preflight(['name' => 'x.xlsx', 'type' => 'application/zip', 'size' => 10, 'tmp_name' => '/dev/null', 'error' => 0], 'NO_SUCH_TYPE');
T::ok($bad4 !== [] && str_contains(implode(' ', $bad4), 'نامعتبر'), 'نوع ورودی ناشناخته رد می‌شود');
unlink($tmpBase . '.txt');
unlink($tmpBase . '.xlsx');

T::suite('XlsxStreamingReader — خواندن فایل مصنوعی (synthetic fixture)');
$fx = sys_get_temp_dir() . '/li_fixture_' . getmypid() . '.xlsx';
li_build_fixture($fx);
T::ok(is_file($fx), 'فایل XLSX مصنوعی ساخته شد');
$rdr = new XlsxStreamingReader($fx);
$all = [];
foreach ($rdr->rows() as $row) {
    $all[] = $row;
}
T::same(3, count($all), 'سه ردیف (هدر + ۲ داده) خوانده شد');
T::same(['موبایل', 'نام', 'تاریخ'], array_values($all[0] ?? []), 'ردیف هدر به‌درستی خوانده می‌شود');
$rows = array_slice($all, 1);
T::same('9121234567', $rows[0][0] ?? null, 'سلول عددی (موبایل بدون صفر) رشته می‌شود');
T::same('زهرا محمدی', $rows[0][1] ?? null, 'سلول inlineStr خوانده می‌شود');
T::same('2023-03-15 00:00:00', $rows[0][2] ?? null, 'تاریخ Excel serial با style تاریخ تبدیل می‌شود');
T::same('۰۹۱۲۹۸۷۶۵۴۳', $rows[1][0] ?? null, 'رشته مشترک (فارسی) خوانده می‌شود');
T::same('۱۴۰۳/۰۲/۲۳', $rows[1][2] ?? null, 'متن تاریخ جلالی همان‌طور هست (تبدیل بعداً در سرویس)');
T::same(3, $rdr->countRows(), 'countRows شامل هدر = ۳ (سرویس کم هدر می‌کند)');
T::same(0, XlsxStreamingReader::colIndex('A1'), 'ستون A ایندکس ۰ است');
T::same(27, XlsxStreamingReader::colIndex('AB3'), 'ستون AB ایندکس ۲۷ است');
$rdr->close();
unlink($fx);

T::suite('LegacyImportService — توابع تبدیل (بازتاب)');
$nm = li_private(LegacyImportService::class, 'normalizeMobile');
T::same('09121234567', $nm->invoke(null, '۰۹۱۲۱۲۳۴۵۶۷'), 'موبایل فارسی نرمال می‌شود');
T::same('09121234567', $nm->invoke(null, '9121234567'), 'موبایل بدون صفر اولش صفر می‌گیرد');
T::same('09121234567', $nm->invoke(null, '+989121234567'), 'پیش‌شور +98 تبدیل می‌شود');
T::same('12345', $nm->invoke(null, '12345'), 'موبایل نامعتبر دست‌نخورده برمی‌گردد (اعتبارسنجی بعداً)');

$fd = li_private(LegacyImportService::class, 'faDigits');
T::same('1403/02/23', $fd->invoke(null, '۱۴۰۳/۰۲/۲۳'), 'ارقام فارسی به لاتین');

$pd = li_private(LegacyImportService::class, 'parseDate');
T::same('2024-05-12', $pd->invoke(null, '1403/02/23'), 'تاریخ جلالی به میلادی');
T::same('2024-05-12', $pd->invoke(null, '2024-05-12'), 'تاریخ میلادی عبور می‌کند');
T::same('2024-05-12', $pd->invoke(null, '1403/2/23'), 'تاریخ جلالی تک‌رقمی');
T::same(null, $pd->invoke(null, 'یازدهم اردیبهشت'), 'تاریخ نامفهوم null می‌شود');

$ms = li_private(LegacyImportService::class, 'methodSlug');
T::same('GATEWAY', $ms->invoke(null, 'آنلاین'), 'روش پرداخت آنلاین → GATEWAY');
T::same('GATEWAY', $ms->invoke(null, 'پرداخت اینترنتی'), 'پرداخت اینترنتی → GATEWAY');
T::same('CARD', $ms->invoke(null, 'کارت'), 'روش پرداخت کارت');
T::same('CASH', $ms->invoke(null, 'نامشخص‌هرچیز'), 'روش پرداخت پیش‌فرض نقدی');

$nm2 = li_private(LegacyImportService::class, 'num');
T::same(1500000.0, $nm2->invoke(null, '۱٬۵۰۰٬۰۰۰ تومان'), 'مبلغ با جداکننده فارسی');
T::same(0.0, $nm2->invoke(null, 'نامشخص'), 'مبلغ نامفهوم صفر می‌شود');

T::suite('LegacyImportService — نگاشت خودکار ستون‌ها');
$am = li_private(LegacyImportService::class, 'autoMap');
$header = ['موبایل', 'نام', 'نام خانوادگی', 'شماره فاکتور', 'مبلغ', 'روش پرداخت', 'تاریخ ایجاد'];
$mapC = $am->invoke(null, $header, $inputs['CUSTOMER_BEHAVIOR']['fields']);
T::same(0, $mapC['mobile'] ?? null, 'موبایل → ستون ۰');
T::same(1, $mapC['first_name'] ?? null, 'نام → ستون ۱');
T::same(2, $mapC['last_name'] ?? null, 'نام خانوادگی → ستون ۲');

$mapT = $am->invoke(null, $header, $inputs['TRANSACTIONS']['fields']);
T::same(3, $mapT['invoice_number'] ?? null, 'شماره فاکتور → ستون ۳');
T::same(4, $mapT['total'] ?? null, 'مبلغ → ستون ۴');
T::same(5, $mapT['payment_method'] ?? null, 'روش پرداخت → ستون ۵');
T::same(6, $mapT['issue_date'] ?? null, 'تاریخ ایجاد → ستون ۶');
T::same(0, $mapT['customer_mobile'] ?? null, 'موبایل مشتری به همان ستون ۰ می‌رود');

T::suite('LegacyImportService — جهت‌گیری ترتیب ورودی (سه مرحله‌ای)');
T::same('customers', $inputs['CUSTOMER_BEHAVIOR']['target'], 'ورودی ۱ به customers می‌رود');
T::same('invoices + payments', $inputs['TRANSACTIONS']['target'], 'ورودی ۲ به فاکتور+پرداخت می‌رود');
T::same('invoice_items', $inputs['TRANSACTION_DETAILS']['target'], 'ورودی ۳ به اقلام فاکتور می‌رود');
