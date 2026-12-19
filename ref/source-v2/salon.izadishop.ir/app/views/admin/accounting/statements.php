<?php
use App\Core\View;

View::extend('admin');

/**
 * صورت سود و زیان + ترازنامه.
 *
 * هر دو صورت در یک صفحه‌اند چون با هم خوانده می‌شوند: سود دوره از صورت
 * سود و زیان به حقوق صاحبان سرمایه در ترازنامه می‌رود، و اگر این دو با
 * هم نخوانند یعنی جایی اشکال هست.
 *
 * @var array $income @var array $balance @var string $from @var string $to
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<link rel="stylesheet" href="<?= asset('css/accounting.css') ?>">
<?php
View::endSection();

View::section('content');

$money = static fn (float $v): string => fa(number_format($v));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> / صورت‌های مالی
        </div>
        <h1>صورت‌های مالی</h1>
        <p>
            دوره <?= jdate($from, 'j F Y') ?> تا <?= jdate($to, 'j F Y') ?>
        </p>
    </div>
    <div>
        <button class="mr-btn mr-btn--ghost" type="button" onclick="window.print()">
            <i class="bi bi-printer"></i> چاپ
        </button>
    </div>
</div>

<form class="mr-card mr-card__body flex flex-wrap items-end gap-3 mb-4 mr-no-print" method="get"
      action="<?= url('/admin/accounting/statements') ?>">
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

<?php /* ----------------------------------------- صورت سود و زیان -- */ ?>
<section class="mr-card mb-4">
    <header class="mr-card__head">
        <h2 class="mr-card__title">صورت سود و زیان</h2>
    </header>
    <div class="mr-table__wrap">
        <table class="mr-table">
            <tbody>
                <tr class="acc-group"><td colspan="2"><strong>درآمدها</strong></td></tr>
                <?php foreach ($income['revenue'] as $r): ?>
                    <tr>
                        <td class="acc-indent">
                            <span class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></span>
                            — <?= e((string)$r['name']) ?>
                        </td>
                        <td class="mr-num"><?= $money((float)$r['balance']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="acc-total">
                    <td>جمع درآمدها</td>
                    <td class="mr-num"><?= $money((float)$income['total_revenue']) ?></td>
                </tr>

                <tr class="acc-group"><td colspan="2"><strong>بهای تمام‌شده</strong></td></tr>
                <?php foreach ($income['cogs'] as $r): ?>
                    <tr>
                        <td class="acc-indent">
                            <span class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></span>
                            — <?= e((string)$r['name']) ?>
                        </td>
                        <td class="mr-num">(<?= $money((float)$r['balance']) ?>)</td>
                    </tr>
                <?php endforeach; ?>
                <tr class="acc-total">
                    <td>جمع بهای تمام‌شده</td>
                    <td class="mr-num">(<?= $money((float)$income['total_cogs']) ?>)</td>
                </tr>

                <tr class="acc-subtotal">
                    <td><strong>سود ناخالص</strong></td>
                    <td class="mr-num"><strong><?= $money((float)$income['gross_profit']) ?></strong></td>
                </tr>

                <tr class="acc-group"><td colspan="2"><strong>هزینه‌های عملیاتی</strong></td></tr>
                <?php foreach ($income['expense'] as $r): ?>
                    <tr>
                        <td class="acc-indent">
                            <span class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></span>
                            — <?= e((string)$r['name']) ?>
                        </td>
                        <td class="mr-num">(<?= $money((float)$r['balance']) ?>)</td>
                    </tr>
                <?php endforeach; ?>
                <tr class="acc-total">
                    <td>جمع هزینه‌ها</td>
                    <td class="mr-num">(<?= $money((float)$income['total_expense']) ?>)</td>
                </tr>

                <tr class="acc-final">
                    <td><strong>سود (زیان) خالص</strong></td>
                    <td class="mr-num">
                        <strong class="<?= ((float)$income['net_profit']) >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= $money((float)$income['net_profit']) ?>
                        </strong>
                        <span class="fw-hint">حاشیه <?= fa((float)$income['margin']) ?>٪</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php /* ----------------------------------------------- ترازنامه -- */ ?>
<section class="mr-card">
    <header class="mr-card__head">
        <h2 class="mr-card__title">ترازنامه در تاریخ <?= jdate($to, 'j F Y') ?></h2>
        <span class="mr-badge mr-badge--<?= $balance['balanced'] ? 'success' : 'danger' ?>">
            <?= $balance['balanced'] ? 'متوازن' : 'نامتوازن' ?>
        </span>
    </header>

    <?php if (!$balance['balanced']): ?>
        <div class="mr-alert mr-alert--error">
            <i class="bi bi-exclamation-octagon"></i>
            دارایی‌ها با مجموع بدهی‌ها و حقوق صاحبان سرمایه برابر نیست.
            این یعنی سندی ناقص ثبت شده — پیش از استناد به این گزارش، تراز آزمایشی را بررسی کنید.
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-0">
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead><tr><th colspan="2">دارایی‌ها</th></tr></thead>
                <tbody>
                    <?php foreach ($balance['assets'] as $r): ?>
                        <tr>
                            <td class="acc-indent">
                                <span class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></span>
                                — <?= e((string)$r['name']) ?>
                            </td>
                            <td class="mr-num"><?= $money((float)$r['balance']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="acc-final">
                        <td><strong>جمع دارایی‌ها</strong></td>
                        <td class="mr-num"><strong><?= $money((float)$balance['total_assets']) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead><tr><th colspan="2">بدهی‌ها و حقوق صاحبان سرمایه</th></tr></thead>
                <tbody>
                    <?php foreach ($balance['liabilities'] as $r): ?>
                        <tr>
                            <td class="acc-indent">
                                <span class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></span>
                                — <?= e((string)$r['name']) ?>
                            </td>
                            <td class="mr-num"><?= $money((float)$r['balance']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="acc-total">
                        <td>جمع بدهی‌ها</td>
                        <td class="mr-num"><?= $money((float)$balance['total_liabilities']) ?></td>
                    </tr>

                    <?php foreach ($balance['equity'] as $r): ?>
                        <tr>
                            <td class="acc-indent">
                                <span class="mr-num" dir="ltr"><?= e((string)$r['code']) ?></span>
                                — <?= e((string)$r['name']) ?>
                            </td>
                            <td class="mr-num"><?= $money((float)$r['balance']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="acc-indent">سود (زیان) دوره جاری</td>
                        <td class="mr-num"><?= $money((float)$balance['current_profit']) ?></td>
                    </tr>
                    <tr class="acc-total">
                        <td>جمع حقوق صاحبان سرمایه</td>
                        <td class="mr-num"><?= $money((float)$balance['total_equity']) ?></td>
                    </tr>

                    <tr class="acc-final">
                        <td><strong>جمع بدهی‌ها و سرمایه</strong></td>
                        <td class="mr-num">
                            <strong><?= $money((float)$balance['total_liabilities'] + (float)$balance['total_equity']) ?></strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php
View::endSection();
