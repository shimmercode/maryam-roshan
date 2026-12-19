<?php
use App\Core\View;
use App\Services\AttendanceService;

View::extend('admin');

/**
 * حضور و غیاب.
 *
 * @var array $rows @var array $missing @var array $summary @var array $totals
 * @var array $filters @var array $statuses @var array $branches @var array $staff
 * @var bool  $canChooseBranch @var bool $canEdit
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/live-board.css') ?>">
<?php
View::endSection();

View::section('content');
$query = http_build_query(array_filter([
    'from'      => $filters['from'],
    'to'        => $filters['to'],
    'month'     => $filters['month'],
    'staff_id'  => $filters['staff_id'],
    'branch'    => $canChooseBranch ? $filters['branch_id'] : null,
]));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / پرسنل</div>
        <h1>حضور و غیاب</h1>
        <p>
            از <?= jdate($filters['from'], 'j F Y') ?> تا <?= jdate($filters['to'], 'j F Y') ?> —
            داده‌ها از ثبت ورود/خروج پرسنل در پنل کار خوانده می‌شود
        </p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/attendance/export?' . $query) ?>">خروجی CSV</a>
        <a class="mr-btn mr-btn--primary" href="<?= url('/admin/live') ?>">تخته وضعیت زنده</a>
    </div>
</div>

<section class="kg">
    <?= component('kpi', ['label' => 'رکوردهای ثبت‌شده', 'icon' => '🗂', 'value' => fa($totals['records'])]) ?>
    <?= component('kpi', [
        'label' => 'مجموع کارکرد', 'icon' => '⏳', 'tone' => 'success',
        'value' => fa(AttendanceService::hours($totals['worked_minutes'])), 'hint' => 'ساعت:دقیقه',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مجموع تأخیر', 'icon' => '⏰', 'tone' => 'warning',
        'value' => fa($totals['late_minutes']), 'hint' => 'دقیقه',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بدون ثبت ورود (امروز)', 'icon' => '🚫', 'tone' => 'danger',
        'value' => fa(count($missing)),
    ]) ?>
</section>

<form class="mr-card mb-4" method="get" action="<?= url('/admin/attendance') ?>">
    <div class="mr-card__body grid grid-cols-1 md:grid-cols-5 gap-3">
        <div class="mr-field mb-0">
            <label class="mr-label" for="from">از تاریخ</label>
            <input class="mr-input mr-num" id="from" name="from" type="date" dir="ltr" value="<?= e($filters['from']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="to">تا تاریخ</label>
            <input class="mr-input mr-num" id="to" name="to" type="date" dir="ltr" value="<?= e($filters['to']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="staff_id">پرسنل</label>
            <select class="mr-select" id="staff_id" name="staff_id">
                <option value="">همه</option>
                <?php foreach ($staff as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= (int)$filters['staff_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                        <?= e($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($canChooseBranch): ?>
            <div class="mr-field mb-0">
                <label class="mr-label" for="branch">شعبه</label>
                <select class="mr-select" id="branch" name="branch">
                    <option value="">همه</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$filters['branch_id'] === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="mr-field mb-0 flex items-end">
            <button class="mr-btn mr-btn--primary mr-btn--block" type="submit">اعمال فیلتر</button>
        </div>
    </div>
</form>

<?php if ($missing !== []): ?>
<section class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">شیفت دارند ولی ورود نزده‌اند — <?= jdate($filters['to'], 'j F') ?></h2>
    </div>
    <div class="mr-card__body flex flex-wrap gap-2">
        <?php foreach ($missing as $m): ?>
            <span class="lb-chip <?= $m['leave_type'] ? 'lb-chip--leave' : 'lb-chip--overrun' ?>">
                <?= e($m['staff_name']) ?> · شیفت <?= fa(substr((string)$m['shift_start'], 0, 5)) ?>
                <?= $m['leave_type'] ? ' (در مرخصی)' : '' ?>
            </span>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">رکوردهای حضور</h2></div>
    <?php if ($rows === []): ?>
        <?= component('empty', [
            'icon' => '🕒', 'title' => 'در این بازه رکوردی ثبت نشده است',
            'text' => 'پرسنل با ثبت ورود در «پنل کار من» این جدول را پر می‌کنند.',
        ]) ?>
    <?php else: ?>
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead><tr>
                    <th>تاریخ</th><th>پرسنل</th><th>شیفت</th><th>ورود</th><th>خروج</th>
                    <th>کارکرد</th><th>تأخیر</th><th>وضعیت</th><th>یادداشت</th><?= $canEdit ? '<th></th>' : '' ?>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="mr-num"><?= jdate((string)$row['work_date'], 'Y/m/d') ?></td>
                        <td>
                            <span class="lb-swatch" style="background:<?= e($row['color']) ?>"></span>
                            <span class="font-medium"><?= e($row['staff_name']) ?></span>
                            <div class="text-xs text-muted"><?= e($row['branch_name'] ?? '') ?></div>
                        </td>
                        <td class="text-sm text-muted mr-num">
                            <?= $row['shift'] !== null ? fa($row['shift']['start'] . ' — ' . $row['shift']['end']) : '—' ?>
                        </td>
                        <td class="mr-num"><?= $row['check_in'] ? fa(date('H:i', strtotime((string)$row['check_in']))) : '—' ?></td>
                        <td class="mr-num"><?= $row['check_out'] ? fa(date('H:i', strtotime((string)$row['check_out']))) : '—' ?></td>
                        <td class="mr-num"><?= fa(AttendanceService::hours((int)$row['worked_minutes'])) ?></td>
                        <td class="mr-num <?= (int)$row['late_minutes'] > 0 ? 'text-danger' : '' ?>">
                            <?= fa($row['late_minutes']) ?>
                        </td>
                        <td>
                            <span class="bs <?= $row['status'] === 'PRESENT' ? 'completed' : ($row['status'] === 'LATE' ? 'pending' : 'inactive') ?>">
                                <?= e($statuses[$row['status']] ?? $row['status']) ?>
                            </span>
                        </td>
                        <td class="text-xs text-muted truncate" style="max-width:180px"><?= e($row['notes'] ?? '') ?></td>
                        <?php if ($canEdit): ?>
                            <td>
                                <button class="mr-btn mr-btn--ghost mr-btn--sm" type="button"
                                        data-att-edit
                                        data-staff="<?= (int)$row['staff_id'] ?>"
                                        data-date="<?= e((string)$row['work_date']) ?>"
                                        data-in="<?= $row['check_in'] ? e(date('H:i', strtotime((string)$row['check_in']))) : '' ?>"
                                        data-out="<?= $row['check_out'] ? e(date('H:i', strtotime((string)$row['check_out']))) : '' ?>"
                                        data-status="<?= e((string)$row['status']) ?>"
                                        data-notes="<?= e((string)($row['notes'] ?? '')) ?>">اصلاح</button>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($canEdit): ?>
<section class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">ثبت / اصلاح دستی</h2>
        <span class="text-xs text-muted">برای اصلاح یک ردیف، دکمه «اصلاح» همان ردیف را بزنید</span>
    </div>
    <form method="post" action="<?= url('/admin/attendance') ?>" id="attForm">
        <?= csrf_field() ?>
        <div class="mr-card__body grid grid-cols-1 md:grid-cols-6 gap-3">
            <div class="mr-field mb-0">
                <label class="mr-label" for="att_staff">پرسنل</label>
                <select class="mr-select" id="att_staff" name="staff_id" required>
                    <?php foreach ($staff as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="att_date">تاریخ</label>
                <input class="mr-input mr-num" id="att_date" name="work_date" type="date" dir="ltr"
                       value="<?= e($filters['to']) ?>" required>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="att_in">ورود</label>
                <input class="mr-input mr-num" id="att_in" name="check_in" type="time" dir="ltr">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="att_out">خروج</label>
                <input class="mr-input mr-num" id="att_out" name="check_out" type="time" dir="ltr">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="att_status">وضعیت</label>
                <select class="mr-select" id="att_status" name="status">
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="att_notes">یادداشت</label>
                <input class="mr-input" id="att_notes" name="notes" maxlength="255">
            </div>
        </div>
        <div class="mr-card__foot">
            <button class="mr-btn mr-btn--primary" type="submit">ذخیره رکورد</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">خلاصه ماهانه — <?= jdate($filters['month'] . '-01', 'F Y') ?></h2>
    </div>
    <?php if ($summary === []): ?>
        <?= component('empty', ['icon' => '📆', 'title' => 'داده‌ای برای این ماه نیست']) ?>
    <?php else: ?>
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead><tr>
                    <th>پرسنل</th><th>شعبه</th><th>روزهای ثبت‌شده</th><th>کارکرد</th>
                    <th>تأخیر (دقیقه)</th><th>روزهای تأخیر</th><th>غیبت</th><th>مرخصی</th>
                </tr></thead>
                <tbody>
                <?php foreach ($summary as $s): ?>
                    <tr>
                        <td>
                            <span class="lb-swatch" style="background:<?= e($s['color']) ?>"></span>
                            <span class="font-medium"><?= e($s['staff_name']) ?></span>
                        </td>
                        <td class="text-sm text-muted"><?= e($s['branch_name'] ?? '') ?></td>
                        <td class="mr-num"><?= fa($s['days_recorded']) ?></td>
                        <td class="mr-num"><?= fa(AttendanceService::hours((int)$s['worked_minutes'])) ?></td>
                        <td class="mr-num"><?= fa($s['late_minutes']) ?></td>
                        <td class="mr-num"><?= fa((int)$s['late_days']) ?></td>
                        <td class="mr-num"><?= fa((int)$s['absent_days']) ?></td>
                        <td class="mr-num"><?= fa((int)$s['leave_days']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
View::endSection();

if ($canEdit) {
    View::section('scripts');
    ?>
    <script>
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-att-edit]');
        if (!button) { return; }
        var form = document.getElementById('attForm');
        if (!form) { return; }
        form.querySelector('#att_staff').value  = button.getAttribute('data-staff');
        form.querySelector('#att_date').value   = button.getAttribute('data-date');
        form.querySelector('#att_in').value     = button.getAttribute('data-in');
        form.querySelector('#att_out').value    = button.getAttribute('data-out');
        form.querySelector('#att_status').value = button.getAttribute('data-status');
        form.querySelector('#att_notes').value  = button.getAttribute('data-notes');
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
    </script>
    <?php
    View::endSection();
}
