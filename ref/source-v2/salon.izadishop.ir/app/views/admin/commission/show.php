<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * ردیف‌های پورسانت یک پرسنل در یک دوره.
 *
 * @var array $staff @var string $period @var array $periods @var array $summary
 * @var array $lines @var bool $canSettle
 */
$name  = trim((string)$staff['first_name'] . ' ' . (string)$staff['last_name']);
$calcs = ['PERCENT' => 'درصدی', 'FIXED' => 'مبلغ ثابت', 'TIERED' => 'پلکانی'];
$unsettled = (float)$summary['pending'];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            پنل مدیریت / <a href="<?= url('/admin/commission?period=' . urlencode($period)) ?>">پورسانت</a>
        </div>
        <h1><?= e($name) ?></h1>
        <p>
            <?= e((string)($staff['job_title'] ?? 'پرسنل')) ?>
            <?= $staff['branch_name'] !== null ? ' · ' . e((string)$staff['branch_name']) : '' ?>
            · دوره <span class="mr-num" dir="ltr"><?= fa($period) ?></span>
        </p>
    </div>
    <div class="flex gap-2 flex-wrap items-end">
        <form method="get" action="<?= url('/admin/commission/' . (int)$staff['id']) ?>" class="flex gap-2 items-end">
            <div class="mr-field mb-0">
                <label class="mr-label" for="period">دوره</label>
                <input class="mr-input mr-num" id="period" name="period" type="month" dir="ltr" value="<?= e($period) ?>">
            </div>
            <button class="mr-btn mr-btn--ghost" type="submit">نمایش</button>
        </form>
        <?php if ($canSettle && $unsettled > 0): ?>
            <form method="post" action="<?= url('/admin/commission/settle') ?>"
                  onsubmit="return confirm('پورسانت این دوره تسویه شود؟');">
                <?= csrf_field() ?>
                <input type="hidden" name="staff_id" value="<?= (int)$staff['id'] ?>">
                <input type="hidden" name="period" value="<?= e($period) ?>">
                <button class="mr-btn mr-btn--primary" type="submit">تسویه دوره</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'پورسانت دوره', 'icon' => '💸', 'tone' => 'primary',
        'value' => money($summary['total'], false), 'hint' => fa((int)$summary['items']) . ' ردیف',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تسویه‌شده', 'icon' => '✅', 'tone' => 'success',
        'value' => money($summary['paid'], false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تسویه‌نشده', 'icon' => '⏳', 'tone' => 'warning',
        'value' => money($unsettled, false), 'hint' => 'در انتظار پرداخت',
    ]) ?>
    <?= component('kpi', [
        'label' => 'درصد پیش‌فرض پرسنل', 'icon' => '📐', 'tone' => 'info',
        'value' => fa((float)$staff['commission_percent']) . '٪',
        'hint'  => e($calcs[$staff['commission_type']] ?? (string)$staff['commission_type']),
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">ردیف‌های پورسانت</h2>
        <span class="text-xs text-muted">نوع و مقدار محاسبه روی هر ردیف ذخیره شده است</span>
    </div>
    <div class="mr-card__body">
        <?php if ($lines === []): ?>
            <?= component('empty', [
                'icon'  => '💸',
                'title' => 'در این دوره ردیفی برای این پرسنل ثبت نشده است',
                'text'  => 'دوره دیگری را انتخاب کنید.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr>
                        <th>تاریخ ثبت</th>
                        <th>فاکتور</th>
                        <th>خدمت</th>
                        <th>مبلغ مبنا</th>
                        <th>نوع محاسبه</th>
                        <th>مقدار</th>
                        <th>پورسانت</th>
                        <th>وضعیت</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lines as $l): ?>
                        <tr>
                            <td class="mr-num text-xs"><?= jdate((string)$l['created_at'], 'Y/m/d') ?></td>
                            <td class="mr-num text-xs" dir="ltr"><?= e((string)($l['invoice_number'] ?? '—')) ?></td>
                            <td><?= e((string)($l['service_name'] ?? 'سایر')) ?></td>
                            <td class="mr-num"><?= money($l['base_amount'], false) ?></td>
                            <td class="text-xs"><?= e($calcs[$l['calc_type']] ?? (string)$l['calc_type']) ?></td>
                            <td class="mr-num text-xs">
                                <?= $l['calc_type'] === 'FIXED'
                                    ? money($l['calc_value'], false)
                                    : fa((float)$l['calc_value']) . '٪' ?>
                            </td>
                            <td class="mr-num font-bold"><?= money($l['amount'], false) ?></td>
                            <td>
                                <?php if ($l['status'] === 'PAID'): ?>
                                    <span class="bs paid">تسویه شده</span>
                                <?php elseif ($l['status'] === 'CANCELLED'): ?>
                                    <span class="bs cancelled">لغو شده</span>
                                <?php elseif ($l['status'] === 'APPROVED'): ?>
                                    <span class="bs confirmed">تأیید شده</span>
                                <?php else: ?>
                                    <span class="bs pending">در انتظار</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
