<?php
use App\Core\View;

View::extend('admin');

/**
 * تراز آزمایشی — سنگ محک صحت دفتر.
 *
 * @var array $trial @var string $from @var string $to
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<link rel="stylesheet" href="<?= asset('css/accounting.css') ?>">
<?php
View::endSection();

View::section('content');
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> / تراز آزمایشی
        </div>
        <h1>تراز آزمایشی</h1>
        <p><?= jdate($from, 'j F Y') ?> تا <?= jdate($to, 'j F Y') ?></p>
    </div>
    <div>
        <button class="mr-btn mr-btn--ghost" type="button" onclick="window.print()">
            <i class="bi bi-printer"></i> چاپ
        </button>
    </div>
</div>

<form class="mr-card mr-card__body flex flex-wrap items-end gap-3 mb-4 mr-no-print" method="get"
      action="<?= url('/admin/accounting/trial-balance') ?>">
    <div class="mr-field">
        <label class="mr-label" for="from">از تاریخ</label>
        <input class="mr-input" id="from" type="date" name="from" value="<?= e($from) ?>" dir="ltr">
    </div>
    <div class="mr-field">
        <label class="mr-label" for="to">تا تاریخ</label>
        <input class="mr-input" id="to" type="date" name="to" value="<?= e($to) ?>" dir="ltr">
    </div>
    <button class="mr-btn mr-btn--ghost" type="submit">اعمال</button>
</form>

<?php if (!$trial['balanced']): ?>
    <div class="mr-alert mr-alert--error mb-4">
        <i class="bi bi-exclamation-octagon"></i>
        اختلاف <span class="mr-num"><?= fa(number_format(abs((float)$trial['debit'] - (float)$trial['credit']))) ?></span>
        تومان بین بدهکار و بستانکار وجود دارد.
    </div>
<?php endif; ?>

<section class="mr-card">
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead>
                <tr><th>کد</th><th>نام حساب</th><th>گروه</th><th>گردش بدهکار</th><th>گردش بستانکار</th><th>مانده</th></tr>
            </thead>
            <tbody>
                <?php if ($trial['rows'] === []): ?>
                    <tr><td colspan="6" class="mr-state__text text-center">گردشی در این بازه وجود ندارد.</td></tr>
                <?php endif; ?>
                <?php foreach ($trial['rows'] as $r): ?>
                    <tr>
                        <td class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></td>
                        <td>
                            <a href="<?= url('/admin/accounting/ledger/' . (int)$r['id'] . '?from=' . e($from) . '&to=' . e($to)) ?>">
                                <?= e((string)$r['name']) ?>
                            </a>
                        </td>
                        <td><?= e((string)$r['type']) ?></td>
                        <td class="mr-num"><?= fa(number_format((float)$r['debit'])) ?></td>
                        <td class="mr-num"><?= fa(number_format((float)$r['credit'])) ?></td>
                        <td class="mr-num"><strong><?= fa(number_format((float)$r['balance'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="acc-final">
                    <td colspan="3"><strong>جمع کل</strong></td>
                    <td class="mr-num"><strong><?= fa(number_format((float)$trial['debit'])) ?></strong></td>
                    <td class="mr-num"><strong><?= fa(number_format((float)$trial['credit'])) ?></strong></td>
                    <td class="mr-num">
                        <?php if ($trial['balanced']): ?>
                            <span class="mr-badge mr-badge--success">تراز</span>
                        <?php else: ?>
                            <span class="mr-badge mr-badge--danger">نامتراز</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<?php
View::endSection();
