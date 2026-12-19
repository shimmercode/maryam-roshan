<?php
declare(strict_types=1);

/**
 * جادوگر ارتقا — آزمون‌های واحد بدون پایگاه داده.
 * (آزمون‌های یکپارچگی نیازمند DB در integration_* پوشش داده می‌شوند.)
 */

use App\Core\Database;
use App\Services\platform\MigrationRunner;
use App\Services\platform\UpgradeOrchestrator;

T::suite('MigrationRunner — کشف فایل‌های ارتقا');
$up = MigrationRunner::upgradeFiles(MR_TEST_ROOT . '/database');
T::ok(isset($up['0.3.0_wizards']), 'فایل upgrade_0.3.0_wizards.sql کشف می‌شود');
T::ok(isset($up['0.1.4']), 'فایل ارتقای 0.1.4 کشف می‌شود');
T::ok(isset($up['0.1.5_live_operations']), 'فایل ارتقای 0.1.5 کشف می‌شود');
T::ok(isset($up['0.1.6_ai_openrouter']), 'فایل ارتقای 0.1.6 کشف می‌شود');
foreach ($up as $name => $file) {
    $sql = (string)file_get_contents($file);
    // idempotency: هر CREATE TABLE باید IF NOT EXISTS داشته باشد؛ فایل‌های
    // صرفاً UPDATE/INSERT باید WHERE NOT EXISTS/ON DUPLICATE داشته باشند.
    T::ok(!preg_match('/^\s*CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)/mi', $sql), "SQL ارتقای {$name} فقط CREATE جدول idempotent دارد");
    T::ok(!preg_match('/^\s*DROP\s+TABLE/im', $sql), "SQL ارتقای {$name} حذف جدول ندارد");
    T::ok(!preg_match('/^\s*TRUNCATE/im', $sql), "SQL ارتقای {$name} TRUNCATE ندارد");
}
$rb = glob(MR_TEST_ROOT . '/database/rollback_*.sql') ?: [];
T::ok(count($rb) >= 1, 'فایل rollback متناظر با ارتقا وجود دارد');

T::suite('UpgradeOrchestrator — ساختار state و مراحل (بدون DB)');
$wiz = new UpgradeOrchestrator();
$wiz->reset();
$st = $wiz->state();
T::same(14, count($st['stages']), 'دقیقاً ۱۴ مرحله در state هست');
T::same('IDLE', $st['status'], 'وضعیت اولیه IDLE است');
T::same(0, $st['percent'], 'درصد اولیه صفر است');
T::same(-1, $st['current_stage'], 'هنوز مرحله‌ای انتخاب نشده است');
foreach ($st['stages'] as $s) {
    T::same('PENDING', $s['status'], "مرحله {$s['key']} در ابتدا PENDING است");
    T::ok($s['label'] !== '', "مرحله {$s['key']} برچسب فارسی دارد");
}
$keys = array_column($st['stages'], 'key');
T::same('version_current', $keys[0], 'نخستین مرحله version_current است');
T::same('report', $keys[13], 'آخرین مرحله report است');
T::same('backup_create', $keys[7], 'مرحله ۸ (ایندکس ۷) تهیه پشتیبان است');
T::same('migrations_run', $keys[10], 'مرحله ۱۱ (ایندکس ۱۰) اجرای مهاجرت‌هاست');
T::same('record_version', $keys[12], 'مرحله ۱۳ (ایندکس ۱۲) ثبت نسخه است');

T::suite('UpgradeOrchestrator — اجرای مراحل (مسیر شکست قطعی)');
// شکست قطعی و بدون اثر جانبی: نسخه نصب‌شده را موقتاً «بالاتر از هدف» می‌کنیم
// تا مرحله version_target کاهش نسخه را رد کند — مستقل از در دسترس بودن DB.
$flagFile = MR_TEST_ROOT . '/storage/installed.lock';
$origFlag = is_file($flagFile) ? (string)file_get_contents($flagFile) : null;
file_put_contents(
    $flagFile,
    json_encode(['installed_at' => '2026-01-01T00:00:00+00:00', 'version' => '9.9.9'], JSON_UNESCAPED_UNICODE)
);
$wiz->reset();

$one = $wiz->runNext();
T::same('version_current', $one['state']['stages'][0]['key'], 'نخستین اجرا روی version_current است');
T::same('OK', $one['state']['stages'][0]['status'], 'مرحله version_current موفق است');
T::same(false, $one['done'], 'هنوز تمام نشده است');

$fail = $wiz->runNext(); // version_target — باید کاهش نسخه را رد کند
T::same('FAILED', $fail['state']['stages'][1]['status'], 'version_target با نسخه نصب‌شده بالاتر FAILED می‌شود');
T::same('FAILED', $fail['state']['status'], 'وضعیت کل FAILED می‌شود');
T::same(true, $fail['done'], 'پس از شکست، اجرای حلقه متوقف می‌شود');
T::ok($fail['ok'] === false, 'ok در شکست false است');
T::same('version_target', $fail['state']['failed_stage'], 'مرحله شکست‌خورده ثبت شده است');

$again = $wiz->runNext();
T::same(false, $again['ok'], 'runNext پس از شکست اجرا نمی‌شود');
T::same(true, $again['done'], 'پیام توقف با done=true برمی‌گردد');

$retry = $wiz->retry();
T::same(true, $retry['ok'], 'retry مجاز است چون مرحله FAILED داریم');
T::same('PENDING', $retry['state']['stages'][1]['status'], 'retry مرحله شکست‌خورده را PENDING می‌کند');
T::same(null, $retry['state']['failed_stage'] ?? null, 'پس از retry نشانگر شکست پاک می‌شود');

// بازگردانی installed.lock به وضعیت اصلی
if ($origFlag === null) {
    @unlink($flagFile);
} else {
    file_put_contents($flagFile, $origFlag);
}
$wiz->reset();

T::suite('UpgradeOrchestrator — ریست و فایل state');
$wiz->reset();
$st2 = $wiz->state();
T::same('IDLE', $st2['status'], 'reset وضعیت را به IDLE برمی‌گرداند');
T::same(0, $st2['percent'], 'reset درصد را صفر می‌کند');
$stFile = MR_TEST_ROOT . '/storage/cache/upgrade-wizard-state.json';
T::ok(is_file($stFile), 'فایل state پس از اجرا ایجاد می‌شود');
$raw = json_decode((string)file_get_contents($stFile), true);
T::ok(is_array($raw) && isset($raw['stages']), 'فایل state JSON معتبر با کلید stages است');

T::suite('UpgradeOrchestrator — پاک‌سازی اطلاعات حساس در گزارش');
$r = new ReflectionClass(UpgradeOrchestrator::class);
$m = $r->getMethod('scrub');
$m->setAccessible(true);
$dirty = 'connect mysql://user:pass@127.0.0.1/db password=TopSecret DB_PASSWORD=Another';
$clean = (string)$m->invoke(null, $dirty);
T::ok(!str_contains($clean, 'pass@'), 'اطلاعات اتصال ماسک می‌شود');
T::ok(!str_contains($clean, 'TopSecret'), 'password= ماسک می‌شود');
T::ok(!str_contains($clean, 'Another'), 'DB_PASSWORD ماسک می‌شود');
T::ok(str_contains($clean, '***'), 'نشانگر ماسک در خروجی هست');
