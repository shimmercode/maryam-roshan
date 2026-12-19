<?php
use App\Core\View;

View::extend('admin');

/**
 * موتور رزرو — booking engine rules + live-board alert thresholds.
 *
 * @var array $rule @var int|null $branchId @var array $branches @var bool $inherited
 * @var array $thresholds @var array $rules
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/live-board.css') ?>">
<?php
View::endSection();

View::section('content');
$branchNames = array_column($branches, 'name', 'id');
$scopeLabel  = $branchId !== null ? (string)($branchNames[$branchId] ?? 'شعبه') : 'پیش‌فرض';
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / تنظیمات</div>
        <h1>موتور رزرو</h1>
        <p>این قواعد هنگام ثبت هر نوبت (آنلاین، تلفنی یا در پنل) واقعاً اعمال می‌شوند</p>
    </div>
    <div class="flex gap-2 items-center">
        <form method="get" action="<?= url('/admin/booking-rules') ?>">
            <select class="mr-select" name="branch" onchange="this.form.submit()">
                <option value="">قاعده پیش‌فرض (همه شعب)</option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>>
                        <?= e($b['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/live') ?>">تخته وضعیت زنده</a>
    </div>
</div>

<?php if ($inherited): ?>
    <div class="mr-alert mr-alert--info mb-4">
        این شعبه هنوز قاعده اختصاصی ندارد و از قاعده پیش‌فرض پیروی می‌کند. با ذخیره این فرم، یک قاعده اختصاصی برای آن ساخته می‌شود.
    </div>
<?php endif; ?>

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <form class="mr-card col-span-2" method="post" action="<?= url('/admin/booking-rules') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="branch_id" value="<?= $branchId !== null ? (int)$branchId : '' ?>">
        <div class="mr-card__head">
            <h2 class="mr-card__title">
                قواعد رزرو — <?= e($scopeLabel) ?>
            </h2>
        </div>
        <div class="mr-card__body grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="mr-field mb-0">
                <label class="mr-label" for="work_start">شروع ساعات کاری</label>
                <input class="mr-input mr-num" id="work_start" name="work_start" type="time" dir="ltr"
                       value="<?= e(substr((string)$rule['work_start'], 0, 5)) ?>">
                <span class="mr-help">بازه کاری سالن؛ خارج از آن هیچ نوبتی پذیرفته نمی‌شود.</span>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="work_end">پایان ساعات کاری</label>
                <input class="mr-input mr-num" id="work_end" name="work_end" type="time" dir="ltr"
                       value="<?= e(substr((string)$rule['work_end'], 0, 5)) ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="slot_step_minutes">طول هر اسلات (دقیقه)</label>
                <input class="mr-input mr-num" id="slot_step_minutes" name="slot_step_minutes" type="number" dir="ltr"
                       min="5" max="240" value="<?= (int)$rule['slot_step_minutes'] ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="buffer_minutes">فاصله بین نوبت‌ها (دقیقه)</label>
                <input class="mr-input mr-num" id="buffer_minutes" name="buffer_minutes" type="number" dir="ltr"
                       min="0" max="240" value="<?= (int)$rule['buffer_minutes'] ?>">
                <span class="mr-help">حداقل فاصله‌ای که بعد از هر نوبت برای نظافت/آماده‌سازی رزرو می‌شود.</span>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="min_lead_minutes">حداقل فاصله تا زمان رزرو (دقیقه)</label>
                <input class="mr-input mr-num" id="min_lead_minutes" name="min_lead_minutes" type="number" dir="ltr"
                       min="0" max="10080" value="<?= (int)$rule['min_lead_minutes'] ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="max_advance_days">حداکثر رزرو تا چند روز آینده</label>
                <input class="mr-input mr-num" id="max_advance_days" name="max_advance_days" type="number" dir="ltr"
                       min="1" max="365" value="<?= (int)$rule['max_advance_days'] ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="max_concurrent_per_staff">حداکثر کار هم‌زمان هر متخصص</label>
                <input class="mr-input mr-num" id="max_concurrent_per_staff" name="max_concurrent_per_staff" type="number" dir="ltr"
                       min="1" max="10" value="<?= (int)$rule['max_concurrent_per_staff'] ?>">
                <span class="mr-help">در پنل کار پرسنل هم اعمال می‌شود.</span>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="cancellation_hours">مهلت لغو (ساعت قبل)</label>
                <input class="mr-input mr-num" id="cancellation_hours" name="cancellation_hours" type="number" dir="ltr"
                       min="0" max="720" value="<?= (int)$rule['cancellation_hours'] ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="no_show_penalty_amount">جریمه عدم مراجعه (تومان)</label>
                <input class="mr-input mr-num" id="no_show_penalty_amount" name="no_show_penalty_amount" type="number" dir="ltr"
                       min="0" step="1000" value="<?= (int)(float)$rule['no_show_penalty_amount'] ?>">
                <span class="mr-help">هنگام ثبت «عدم مراجعه» از کیف پول مشتری کسر و برای او اعلان می‌شود.</span>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="deposit_percent">درصد بیعانه</label>
                <input class="mr-input mr-num" id="deposit_percent" name="deposit_percent" type="number" dir="ltr"
                       min="0" max="100" step="0.5" value="<?= e((string)$rule['deposit_percent']) ?>">
            </div>

            <div class="mr-field mb-0 md:col-span-2 flex flex-col gap-2">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="block_double_booking" value="1" <?= (int)$rule['block_double_booking'] ? 'checked' : '' ?>>
                    <span>جلوگیری از رزرو هم‌زمان یک متخصص (توصیه‌شده)</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="auto_assign_specialist" value="1" <?= (int)$rule['auto_assign_specialist'] ? 'checked' : '' ?>>
                    <span>انتخاب خودکار متخصص آزاد وقتی مشتری متخصص خاصی نمی‌خواهد</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="allow_online_booking" value="1" <?= (int)$rule['allow_online_booking'] ? 'checked' : '' ?>>
                    <span>رزرو آنلاین از وب‌سایت فعال باشد</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="require_deposit" value="1" <?= (int)$rule['require_deposit'] ? 'checked' : '' ?>>
                    <span>دریافت بیعانه هنگام رزرو الزامی باشد</span>
                </label>
            </div>
        </div>
        <div class="mr-card__foot">
            <button class="mr-btn mr-btn--primary" type="submit">ذخیره قواعد رزرو</button>
        </div>
    </form>

    <form class="mr-card" method="post" action="<?= url('/admin/booking-rules/thresholds') ?>">
        <?= csrf_field() ?>
        <div class="mr-card__head"><h2 class="mr-card__title">هشدارهای تخته زنده</h2></div>
        <div class="mr-card__body">
            <div class="mr-field">
                <label class="mr-label" for="poll_seconds">فاصله بروزرسانی (ثانیه)</label>
                <input class="mr-input mr-num" id="poll_seconds" name="poll_seconds" type="number" dir="ltr"
                       min="5" max="300" value="<?= (int)$thresholds['poll_seconds'] ?>">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="overrun_minutes">هشدار تأخیر پایان کار (دقیقه)</label>
                <input class="mr-input mr-num" id="overrun_minutes" name="overrun_minutes" type="number" dir="ltr"
                       min="1" max="240" value="<?= (int)$thresholds['overrun_minutes'] ?>">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="idle_minutes">هشدار بیکاری پرسنل (دقیقه)</label>
                <input class="mr-input mr-num" id="idle_minutes" name="idle_minutes" type="number" dir="ltr"
                       min="1" max="480" value="<?= (int)$thresholds['idle_minutes'] ?>">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="waiting_minutes">هشدار انتظار مشتری (دقیقه)</label>
                <input class="mr-input mr-num" id="waiting_minutes" name="waiting_minutes" type="number" dir="ltr"
                       min="1" max="240" value="<?= (int)$thresholds['waiting_minutes'] ?>">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="no_checkin_minutes">هشدار عدم ثبت ورود (دقیقه)</label>
                <input class="mr-input mr-num" id="no_checkin_minutes" name="no_checkin_minutes" type="number" dir="ltr"
                       min="1" max="480" value="<?= (int)$thresholds['no_checkin_minutes'] ?>">
            </div>
            <label class="flex items-center gap-2 mb-3">
                <input type="checkbox" name="notify_chair_free" value="1" <?= $thresholds['notify_chair_free'] ? 'checked' : '' ?>>
                <span>هنگام آزاد شدن صندلی، اعلان ساخته شود</span>
            </label>
            <button class="mr-btn mr-btn--primary mr-btn--block" type="submit">ذخیره هشدارها</button>
        </div>
    </form>
</section>

<section class="mr-card mt-4">
    <div class="mr-card__head"><h2 class="mr-card__title">قواعد فعال</h2></div>
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead><tr>
                <th>دامنه</th><th>ساعات کاری</th><th>اسلات</th><th>فاصله</th>
                <th>مهلت لغو</th><th>کار هم‌زمان</th><th>جلوگیری از تداخل</th><th>رزرو آنلاین</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rules as $r): ?>
                <tr>
                    <td class="font-medium"><?= $r['branch_id'] === null ? 'پیش‌فرض (همه شعب)' : e((string)$r['branch_name']) ?></td>
                    <td class="mr-num"><?= fa(substr((string)($r['work_start'] ?? '09:00'), 0, 5)) ?> — <?= fa(substr((string)($r['work_end'] ?? '21:00'), 0, 5)) ?></td>
                    <td class="mr-num"><?= fa((int)$r['slot_step_minutes']) ?>′</td>
                    <td class="mr-num"><?= fa((int)($r['buffer_minutes'] ?? 0)) ?>′</td>
                    <td class="mr-num"><?= fa((int)$r['cancellation_hours']) ?> ساعت</td>
                    <td class="mr-num"><?= fa((int)($r['max_concurrent_per_staff'] ?? 1)) ?></td>
                    <td><span class="bs <?= (int)($r['block_double_booking'] ?? 1) ? 'active' : 'inactive' ?>">
                        <?= (int)($r['block_double_booking'] ?? 1) ? 'فعال' : 'غیرفعال' ?></span></td>
                    <td><span class="bs <?= (int)$r['allow_online_booking'] ? 'active' : 'inactive' ?>">
                        <?= (int)$r['allow_online_booking'] ? 'فعال' : 'غیرفعال' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
View::endSection();
