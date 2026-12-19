<?php
use App\Core\View;

View::extend('admin');

/**
 * داشبورد حسابداری.
 *
 * مهم‌ترین عنصر این صفحه نشانگر «تراز» است. اگر دفتر تراز نباشد، هر عدد
 * دیگری روی صفحه مشکوک است — پس این وضعیت بالای صفحه و با رنگ صریح
 * می‌آید، نه در گوشه‌ای پنهان.
 *
 * @var string $from @var string $to @var array $income @var array $balance
 * @var array $trial @var array $pending @var array $recent
 * @var bool $canPost @var bool $canManage
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<link rel="stylesheet" href="<?= asset('css/accounting.css') ?>">
<?php
View::endSection();

View::section('content');

$pendingTotal = (int)$pending['invoices'] + (int)$pending['payments'];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت</div>
        <h1>حسابداری</h1>
        <p>دفتر کل دوطرفه، تراز آزمایشی، سود و زیان و ترازنامه.</p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/accounting/entries') ?>">دفتر روزنامه</a>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/accounting/statements') ?>">صورت‌های مالی</a>
        <?php if ($canPost): ?>
            <a class="mr-btn mr-btn--primary" href="<?= url('/admin/accounting/entries/create') ?>">
                <i class="bi bi-plus-lg"></i> ثبت سند
            </a>
        <?php endif; ?>
    </div>
</div>

<?php /* وضعیت تراز — مهم‌ترین عدد این صفحه */ ?>
<?php if ($trial['balanced']): ?>
    <div class="mr-alert mr-alert--success mb-4">
        <i class="bi bi-check-circle"></i>
        <strong>دفتر تراز است.</strong>
        مجموع بدهکار و بستانکار در این بازه برابرند
        (<span class="mr-num"><?= fa(number_format((float)$trial['debit'])) ?></span> تومان).
    </div>
<?php else: ?>
    <div class="mr-alert mr-alert--error mb-4">
        <i class="bi bi-exclamation-octagon"></i>
        <strong>دفتر تراز نیست.</strong>
        بدهکار <span class="mr-num"><?= fa(number_format((float)$trial['debit'])) ?></span>
        در برابر بستانکار <span class="mr-num"><?= fa(number_format((float)$trial['credit'])) ?></span> —
        اختلاف <span class="mr-num"><?= fa(number_format(abs((float)$trial['debit'] - (float)$trial['credit']))) ?></span> تومان.
        تا رفع این اختلاف، به گزارش‌های مالی استناد نکنید.
    </div>
<?php endif; ?>

<?php if ($pendingTotal > 0): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        <i class="bi bi-hourglass-split"></i>
        <strong><?= fa($pendingTotal) ?> رویداد مالی هنوز سند نخورده است</strong>
        (<?= fa((int)$pending['invoices']) ?> فاکتور، <?= fa((int)$pending['payments']) ?> پرداخت).
        تا زمانی که ثبت نشوند، صورت‌های مالی ناقص‌اند.
        <?php if ($canPost): ?>
            <form method="post" action="<?= url('/admin/accounting/backfill') ?>" class="mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="from" value="<?= e($from) ?>">
                <input type="hidden" name="to" value="<?= e($to) ?>">
                <button class="mr-btn mr-btn--soft mr-btn--sm" type="submit">ثبت اسناد جامانده</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form class="mr-card mr-card__body flex flex-wrap items-end gap-3 mb-4" method="get"
      action="<?= url('/admin/accounting') ?>">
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

<div class="kg mb-4">
    <?= component('kpi', [
        'label' => 'درآمد دوره', 'icon' => '💰',
        'value' => fa(number_format((float)$income['total_revenue'])),
    ]) ?>
    <?= component('kpi', [
        'label' => 'بهای تمام‌شده', 'icon' => '📦', 'tone' => 'warning',
        'value' => fa(number_format((float)$income['total_cogs'])),
    ]) ?>
    <?= component('kpi', [
        'label' => 'سود ناخالص', 'icon' => '📈', 'tone' => 'info',
        'value' => fa(number_format((float)$income['gross_profit'])),
    ]) ?>
    <?= component('kpi', [
        'label' => 'سود خالص', 'icon' => '🎯',
        'tone'  => ((float)$income['net_profit']) >= 0 ? 'success' : 'danger',
        'value' => fa(number_format((float)$income['net_profit'])),
    ]) ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
    <section class="mr-card">
        <header class="mr-card__head">
            <h2 class="mr-card__title">خلاصه ترازنامه</h2>
            <span class="mr-badge mr-badge--<?= $balance['balanced'] ? 'success' : 'danger' ?>">
                <?= $balance['balanced'] ? 'متوازن' : 'نامتوازن' ?>
            </span>
        </header>
        <div class="mr-card__body">
            <div class="pr-row">
                <div class="pr-row__label">جمع دارایی‌ها</div>
                <div class="pr-row__value mr-num"><?= fa(number_format((float)$balance['total_assets'])) ?></div>
            </div>
            <div class="pr-row">
                <div class="pr-row__label">جمع بدهی‌ها</div>
                <div class="pr-row__value mr-num"><?= fa(number_format((float)$balance['total_liabilities'])) ?></div>
            </div>
            <div class="pr-row">
                <div class="pr-row__label">سود دوره جاری</div>
                <div class="pr-row__value mr-num"><?= fa(number_format((float)$balance['current_profit'])) ?></div>
            </div>
            <div class="pr-row">
                <div class="pr-row__label"><strong>حقوق صاحبان سرمایه</strong></div>
                <div class="pr-row__value mr-num"><strong><?= fa(number_format((float)$balance['total_equity'])) ?></strong></div>
            </div>
        </div>
    </section>

    <section class="mr-card">
        <header class="mr-card__head">
            <h2 class="mr-card__title">آخرین اسناد</h2>
            <a class="mr-btn mr-btn--ghost mr-btn--sm" href="<?= url('/admin/accounting/entries') ?>">همه</a>
        </header>
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead><tr><th>شماره</th><th>تاریخ</th><th>شرح</th><th>مبلغ</th></tr></thead>
                <tbody>
                    <?php if ($recent === []): ?>
                        <tr><td colspan="4" class="mr-state__text text-center">هنوز سندی ثبت نشده است.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/accounting/entries/' . (int)$r['id']) ?>" dir="ltr">
                                    <?= e((string)$r['entry_no']) ?>
                                </a>
                                <?php if ((string)$r['status'] === 'REVERSED'): ?>
                                    <span class="mr-badge mr-badge--muted">خنثی‌شده</span>
                                <?php endif; ?>
                            </td>
                            <td><?= jdate((string)$r['entry_date'], 'j F') ?></td>
                            <td><?= e(mb_substr((string)$r['description'], 0, 40)) ?></td>
                            <td class="mr-num"><?= fa(number_format((float)$r['total_debit'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="flex flex-wrap gap-2">
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/accounting/trial-balance?from=' . e($from) . '&to=' . e($to)) ?>">
        تراز آزمایشی
    </a>
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/accounting/accounts') ?>">دفتر حساب‌ها</a>
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/accounting/periods') ?>">دوره‌های مالی</a>
</div>
<?php
View::endSection();
