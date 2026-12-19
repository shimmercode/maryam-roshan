<?php
use App\Core\View;

View::extend('admin');

/**
 * دفتر تماس‌ها.
 *
 * تا وقتی تلفن ابری متصل نشده، این صفحه خالی نمی‌ماند: فرم ثبت دستی تماس
 * در دسترس است تا پذیرش از همین امروز تماس‌ها را ثبت کند. وقتی سرویس متصل
 * شد، همین جدول خودکار پر می‌شود و داده قبلی از بین نمی‌رود.
 *
 * @var array $rows @var array $stats @var array $statuses @var array $intents
 * @var string $status @var string $intent @var bool $connected @var bool $canManage
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');

$tone = static fn (string $s): string => match ($s) {
    'ANSWERED'  => 'success',
    'MISSED', 'FAILED' => 'danger',
    'BUSY'      => 'warning',
    default     => 'muted',
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت</div>
        <h1>تماس‌ها</h1>
        <p>دفتر تماس‌های ورودی و خروجی، تطبیق با پرونده مشتری و تحلیل موضوع تماس.</p>
    </div>
    <div>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/integrations') ?>">
            <i class="bi bi-plug"></i> تنظیم تلفن ابری
        </a>
    </div>
</div>

<?php if (!$connected): ?>
    <div class="mr-alert mr-alert--info mb-4">
        <i class="bi bi-info-circle"></i>
        تلفن ابری هنوز متصل نیست، بنابراین تماس‌ها خودکار ثبت نمی‌شوند.
        می‌توانید تماس‌ها را دستی ثبت کنید؛ پس از اتصال سرویس، همین داده‌ها حفظ می‌شود.
    </div>
<?php endif; ?>

<div class="mr-kpi-grid grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
    <div class="mr-kpi">
        <span class="mr-kpi__label">تماس (۳۰ روز)</span>
        <strong class="mr-kpi__value"><?= fa((int)$stats['total']) ?></strong>
    </div>
    <div class="mr-kpi">
        <span class="mr-kpi__label">پاسخ داده‌شده</span>
        <strong class="mr-kpi__value"><?= fa((int)$stats['answered']) ?></strong>
    </div>
    <div class="mr-kpi">
        <span class="mr-kpi__label">بی‌پاسخ</span>
        <strong class="mr-kpi__value"><?= fa((int)$stats['missed']) ?></strong>
    </div>
    <div class="mr-kpi">
        <span class="mr-kpi__label">میانگین مکالمه</span>
        <strong class="mr-kpi__value"><?= fa((int)round(((int)$stats['avg_seconds']) / 60)) ?> دقیقه</strong>
    </div>
    <div class="mr-kpi">
        <span class="mr-kpi__label">تبدیل به نوبت</span>
        <strong class="mr-kpi__value"><?= fa((float)$stats['conversion']) ?>٪</strong>
    </div>
</div>

<form class="mr-card mr-card__body flex flex-wrap items-end gap-3 mb-3" method="get" action="<?= url('/admin/calls') ?>">
    <div class="mr-field">
        <label class="mr-label" for="f_status">وضعیت</label>
        <select class="mr-select" id="f_status" name="status">
            <option value="">همه</option>
            <?php foreach ($statuses as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mr-field">
        <label class="mr-label" for="f_intent">موضوع</label>
        <select class="mr-select" id="f_intent" name="intent">
            <option value="">همه</option>
            <?php foreach ($intents as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $intent === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="mr-btn mr-btn--ghost" type="submit">اعمال</button>
</form>

<?php if ($canManage): ?>
    <details class="mr-card mb-4">
        <summary class="mr-card__head">ثبت دستی تماس</summary>
        <form class="mr-card__body grid grid-cols-1 md:grid-cols-3 gap-3" method="post"
              action="<?= url('/admin/calls') ?>">
            <?= csrf_field() ?>
            <div class="mr-field">
                <label class="mr-label" for="c_dir">نوع</label>
                <select class="mr-select" id="c_dir" name="direction">
                    <option value="INBOUND">ورودی</option>
                    <option value="OUTBOUND">خروجی</option>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="c_from">شماره تماس‌گیرنده</label>
                <input class="mr-input mr-num" id="c_from" dir="ltr" name="from_number" required>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="c_dur">مدت (ثانیه)</label>
                <input class="mr-input mr-num" id="c_dur" dir="ltr" type="number" min="0" name="duration_seconds" value="0">
            </div>
            <div class="mr-field md:col-span-3">
                <label class="mr-label" for="c_notes">یادداشت</label>
                <textarea class="mr-input" id="c_notes" name="notes" rows="2"></textarea>
            </div>
            <div><button class="mr-btn mr-btn--primary" type="submit">ثبت تماس</button></div>
        </form>
    </details>
<?php endif; ?>

<section class="mr-card">
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead>
                <tr>
                    <th>زمان</th><th>نوع</th><th>شماره</th><th>مشتری</th>
                    <th>وضعیت</th><th>مدت</th><th>موضوع</th><th>خلاصه</th><th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="9" class="mr-state__text text-center">هنوز تماسی ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <?php $st = (string)$r['status']; ?>
                    <tr>
                        <td><?= $r['started_at'] ? jdate((string)$r['started_at'], 'j F — H:i') : '—' ?></td>
                        <td><?= $r['direction'] === 'OUTBOUND' ? 'خروجی' : 'ورودی' ?></td>
                        <td dir="ltr" class="mr-num"><?= e((string)($r['from_number'] ?? '—')) ?></td>
                        <td>
                            <?php if (!empty($r['customer_id'])): ?>
                                <a href="<?= url('/admin/customers/' . (int)$r['customer_id']) ?>">
                                    <?= e(trim((string)$r['customer_name']) ?: 'پرونده مشتری') ?>
                                </a>
                            <?php else: ?>
                                <span class="mr-help">ناشناس</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="mr-badge mr-badge--<?= e($tone($st)) ?>"><?= e($statuses[$st] ?? $st) ?></span></td>
                        <td class="mr-num"><?= fa((int)$r['duration_seconds']) ?> ثانیه</td>
                        <td><?= e($intents[(string)($r['intent'] ?? '')] ?? '—') ?></td>
                        <td ><?= e(mb_substr((string)($r['summary'] ?? ''), 0, 120)) ?></td>
                        <td>
                            <?php if ($canManage && !empty($r['transcript'])): ?>
                                <form method="post" action="<?= url('/admin/calls/' . (int)$r['id'] . '/analyse') ?>">
                                    <?= csrf_field() ?>
                                    <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">تحلیل</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
View::endSection();
