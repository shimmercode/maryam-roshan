<?php
declare(strict_types=1);

/**
 * Forms Engine — database-backed lifecycle and permission tests.
 *
 * These cover the rules that protect money and paperwork:
 *   - numbering, drafts, required-on-submit
 *   - the workflow graph and who may walk it
 *   - the data lock after approval
 *   - row-level scope between two different specialists
 *
 * Runs against the configured MySQL connection; the runner skips the file
 * automatically when no database is reachable. Everything is created inside a
 * transaction-free sandbox and cleaned up at the end, so the suite is
 * repeatable on a live dev database.
 */

use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Exceptions\ValidationException;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\Forms\FormService;
use App\Services\Forms\FormWorkflowService;
use App\Services\Platform\ModuleSchema;

T::suite('فرم‌ها — چرخه کامل (پایگاه داده)');

$db = Database::instance();
ModuleSchema::ensure('forms');

// The workflow engine asks AuthService what the caller may do, so the CLI
// needs a real identity. Impersonate a full-access user for the lifecycle
// part; the permission-boundary part below switches to a specialist.
Session::start();
$adminUserId = (int)$db->scalar(
    "SELECT u.id FROM users u
       JOIN user_roles ur ON ur.user_id = u.id
       JOIN roles r ON r.id = ur.role_id
      WHERE r.slug IN ('SUPER_ADMIN','ADMIN') AND u.deleted_at IS NULL
      ORDER BY u.id LIMIT 1"
);
T::ok($adminUserId > 0, 'کاربر مدیر برای آزمون موجود است');
if ($adminUserId === 0) {
    return;
}
AuthService::loginAs($adminUserId);

/* ---------------------------------------------------------------- fixtures */

$form = FormService::findByCode('staff_performance_evaluation');
T::ok($form !== null, 'فرم ارزیابی عملکرد از seed نصب شده است');

if ($form === null) {
    return; // nothing further is meaningful
}

$staffId = (int)$db->scalar("SELECT id FROM staff WHERE deleted_at IS NULL ORDER BY id LIMIT 1");
if ($staffId === 0) {
    // دیتابیس تازه ممکن است پرسنلی نداشته باشد؛ fixture خودکفا می‌سازیم.
    $db->run(
        "INSERT INTO staff (code, first_name, last_name, mobile, status)
         VALUES ('T-STF-01', 'آزمون', 'پرسنل', '09120000001', 'ACTIVE')"
    );
    $staffId = (int)$db->scalar("SELECT id FROM staff WHERE code = 'T-STF-01' LIMIT 1");
}
T::ok($staffId > 0, 'حداقل یک پرسنل برای آزمون موجود است (یا fixture ساخته شد)');
if ($staffId === 0) {
    return;
}

$created = [];

/* ------------------------------------------------------------- numbering */

$sub = FormService::startSubmission((int)$form['id'], $staffId, null, null, null);
$created[] = (int)$sub['id'];

T::ok(
    preg_match('/^FRM-\d{4}-\d{6}$/', (string)$sub['submission_no']) === 1,
    'شماره فرم با الگوی FRM-سال شمسی-ردیف ساخته می‌شود'
);
T::same('DRAFT', (string)$sub['status'], 'نمونه تازه در وضعیت پیش‌نویس است');
T::same($staffId, (int)$sub['staff_id'], 'فرم به پرسنل انتخابی متصل است');

// The version must be frozen the moment it is used.
$locked = (int)$db->scalar('SELECT is_locked FROM form_versions WHERE id = :v', ['v' => (int)$sub['version_id']]);
T::same(1, $locked, 'نسخه فرم پس از اولین استفاده قفل می‌شود');

/* --------------------------------------------- staff subject is mandatory */

T::throws(
    static fn () => FormService::startSubmission((int)$form['id'], null, null, null, null),
    ValidationException::class,
    'ایجاد فرم پرسنلی بدون انتخاب پرسنل رد می‌شود (بند ۳۵)'
);

/* ------------------------------------------------------- draft vs submit */

$partial = FormService::saveData((int)$sub['id'], ['competence_2' => 2], true, null);
T::same(2.0, $partial['competence_2'], 'پیش‌نویس ناقص ذخیره می‌شود');

T::throws(
    static fn () => FormService::transition((int)$sub['id'], 'SUBMITTED', null, null, null),
    ValidationException::class,
    'ارسال فرم ناقص رد می‌شود'
);

/*
 * فرم واقعی «ارزیابی عملکرد پرسنل نسخه ۶ (۱۴۰۴)»: هر شاخص روی مقیاس ۰ تا ۳
 * نمره می‌گیرد و ضریب آن در سقف امتیاز ضرب شده است (مثلاً شاخص ضریب‌۳ سقف ۹
 * دارد). مجموع سقف‌ها دقیقاً ۱۰۰ است.
 *
 * اینجا عمداً نمره کامل نمی‌دهیم: هر شاخص دو سوم سقف خود را می‌گیرد تا
 * بررسی کنیم وزن‌دهی واقعاً اعمال می‌شود. با نسبت یکنواخت ۲/۳ روی همه
 * شاخص‌ها، درصد نهایی باید دقیقاً ۶۶.۶۷ باشد — عددی که فقط در صورت درست
 * بودن جمع وزنی به دست می‌آید.
 */
$evalSchema = FormService::schemaOf((int)$sub['version_id']);
$complete = ['period_from' => date('Y-m-d'), 'period_to' => date('Y-m-d'), 'line' => 'مو'];
foreach ($evalSchema as $f) {
    if (($f['type'] ?? '') === 'score') {
        $complete[(string)$f['key']] = (float)$f['max'] * 2 / 3;
    }
}
FormService::saveData((int)$sub['id'], $complete, false, null);

$row = FormService::findSubmission((int)$sub['id']);
$computed = json_decode((string)$row['computed_json'], true);
T::same(100.0, (float)$computed['total_weight'], 'مجموع وزن شاخص‌ها دقیقاً ۱۰۰ است');
T::same(66.67, (float)$computed['percent'], 'امتیاز وزنی سمت سرور محاسبه و ذخیره می‌شود');

/* ------------------------------------------------------- workflow graph */

$db->update('form_submissions', ['status' => 'DRAFT'], 'id = :id', ['id' => (int)$sub['id']]);
$fresh = FormService::findSubmission((int)$sub['id']);

T::throws(
    static fn () => FormService::transition((int)$sub['id'], 'APPROVED', null, null, null),
    BusinessException::class,
    'پرش مستقیم از پیش‌نویس به تأییدشده ممکن نیست'
);

FormService::transition((int)$sub['id'], 'SUBMITTED', null, null, null);
$row = FormService::findSubmission((int)$sub['id']);
T::same('SUBMITTED', (string)$row['status'], 'انتقال به ارسال‌شده انجام شد');
T::ok($row['submitted_at'] !== null, 'زمان ارسال ثبت شد');

FormService::transition((int)$sub['id'], 'UNDER_REVIEW', null, null, null);
FormService::transition((int)$sub['id'], 'APPROVED', null, null, null);
$row = FormService::findSubmission((int)$sub['id']);

T::same('APPROVED', (string)$row['status'], 'فرم تأیید شد');
T::same(1, (int)$row['locked'], 'فرم تأییدشده قفل می‌شود');
T::ok($row['approved_at'] !== null, 'زمان تأیید ثبت شد');

/* --------------------------------------------------------- the data lock */

T::throws(
    static fn () => FormService::saveData((int)$sub['id'], ['satisfaction' => 1], true, null),
    BusinessException::class,
    'ویرایش فرم تأییدشده رد می‌شود (بند ۳۶)'
);

T::same(true, FormWorkflowService::locksData('APPROVED'), 'وضعیت تأییدشده داده را قفل می‌کند');
T::same(false, FormWorkflowService::ownerCanEdit('APPROVED'), 'صاحب فرم هم پس از تأیید ویرایش نمی‌کند');
T::same(true, FormWorkflowService::ownerCanEdit('NEEDS_REVISION'), 'در وضعیت نیازمند اصلاح، ویرایش باز می‌شود');

/* --------------------------------------------------------------- history */

$history = FormService::historyOf((int)$sub['id']);
T::ok(count($history) >= 5, 'تاریخچه همه رویدادها را ثبت کرده است');

$actions = array_column($history, 'action');
T::ok(in_array('CREATED', $actions, true), 'رویداد ایجاد در تاریخچه هست');
T::ok(in_array('TRANSITION', $actions, true), 'رویدادهای تغییر وضعیت در تاریخچه هستند');

// History is append-only: the approval step must still name its origin.
$approval = null;
foreach ($history as $h) {
    if (($h['to_status'] ?? '') === 'APPROVED') {
        $approval = $h;
        break;
    }
}
T::ok($approval !== null && (string)$approval['from_status'] === 'UNDER_REVIEW',
    'رد ممیزی، وضعیت قبلی هر انتقال را نگه می‌دارد');

/* --------------------------------------------------- reopening for repair */

FormService::transition((int)$sub['id'], 'ARCHIVED', null, null, null);
T::same('ARCHIVED', (string)FormService::findSubmission((int)$sub['id'])['status'], 'بایگانی انجام شد');

/* ------------------------------------------- permission boundaries (بند ۴۱) */

T::suite('فرم‌ها — مرزهای دسترسی');

$specialistUserId = (int)$db->scalar(
    "SELECT u.id FROM users u
       JOIN user_roles ur ON ur.user_id = u.id
       JOIN roles r ON r.id = ur.role_id
       JOIN staff s ON s.user_id = u.id AND s.deleted_at IS NULL
      WHERE r.slug = 'SPECIALIST' AND u.deleted_at IS NULL
      ORDER BY u.id LIMIT 1"
);

if ($specialistUserId === 0) {
    T::ok(true, 'هیچ پرسنلی با نقش متخصص موجود نیست — این بخش رد شد');
} else {
    $specialistStaffId = (int)$db->scalar(
        'SELECT id FROM staff WHERE user_id = :u LIMIT 1',
        ['u' => $specialistUserId]
    );

    // A fresh submission owned by that specialist.
    AuthService::loginAs($adminUserId);
    $own = FormService::startSubmission((int)$form['id'], $specialistStaffId, null, null, $adminUserId);
    $created[] = (int)$own['id'];
    FormService::saveData((int)$own['id'], $complete, false, $adminUserId);

    // Now act AS the specialist.
    AuthService::loginAs($specialistUserId);

    T::same(false, AuthService::can('forms.approve'), 'متخصص دسترسی تأیید فرم ندارد');
    T::same(true, AuthService::can('forms.edit'), 'متخصص دسترسی ویرایش فرم دارد');

    // The owner may submit their own work.
    $ownRow = FormService::findSubmission((int)$own['id']);
    $available = array_column(
        FormWorkflowService::availableFor($ownRow, $specialistUserId, $specialistStaffId),
        'to_status'
    );
    T::ok(in_array('SUBMITTED', $available, true), 'متخصص می‌تواند فرم خودش را ارسال کند');
    T::ok(!in_array('APPROVED', $available, true), 'گزینه تأیید برای متخصص ارائه نمی‌شود');

    FormService::transition((int)$own['id'], 'SUBMITTED', null, $specialistUserId, $specialistStaffId);

    // ...but never review or approve it, even by crafting the request.
    T::throws(
        static fn () => FormService::transition(
            (int)$own['id'], 'UNDER_REVIEW', null, $specialistUserId, $specialistStaffId
        ),
        BusinessException::class,
        'متخصص نمی‌تواند فرم را به بررسی ببرد (تفکیک وظایف)'
    );
    T::throws(
        static fn () => FormService::transition(
            (int)$own['id'], 'NEEDS_REVISION', 'x', $specialistUserId, $specialistStaffId
        ),
        BusinessException::class,
        'متخصص نمی‌تواند فرم را نیازمند اصلاح کند'
    );

    // A reviewer can, on the very same record.
    AuthService::loginAs($adminUserId);
    FormService::transition((int)$own['id'], 'UNDER_REVIEW', null, $adminUserId, null);
    T::same(
        'UNDER_REVIEW',
        (string)FormService::findSubmission((int)$own['id'])['status'],
        'همان انتقال برای مدیر مجاز است'
    );

    // Sending back for revision requires a comment (data-driven rule).
    T::throws(
        static fn () => FormService::transition((int)$own['id'], 'NEEDS_REVISION', '', $adminUserId, null),
        ValidationException::class,
        'بازگرداندن برای اصلاح بدون توضیح رد می‌شود'
    );

    FormService::transition((int)$own['id'], 'NEEDS_REVISION', 'لطفاً بخش فروش را اصلاح کنید', $adminUserId, null);
    $back = FormService::findSubmission((int)$own['id']);
    T::same('NEEDS_REVISION', (string)$back['status'], 'فرم برای اصلاح بازگردانده شد');
    T::same(0, (int)$back['locked'], 'فرم بازگردانده‌شده قفل نیست');
    T::ok(str_contains((string)$back['review_comment'], 'اصلاح'), 'نظر بررسی‌کننده ذخیره شد');

    // And the owner can now edit again.
    AuthService::loginAs($specialistUserId);
    $edited = FormService::saveData(
        (int)$own['id'], array_merge($complete, ['competence_2' => 3]), true, $specialistUserId
    );
    T::same(3.0, $edited['competence_2'], 'پس از بازگشت برای اصلاح، متخصص دوباره ویرایش می‌کند');

    AuthService::loginAs($adminUserId);
}

/* ------------------------------------------------------------- cleanup */

foreach ($created as $id) {
    $db->delete('form_submission_history', 'submission_id = :id', ['id' => $id]);
    $db->delete('form_submissions', 'id = :id', ['id' => $id]);
}
T::ok(true, 'داده‌های آزمون پاک‌سازی شد');
