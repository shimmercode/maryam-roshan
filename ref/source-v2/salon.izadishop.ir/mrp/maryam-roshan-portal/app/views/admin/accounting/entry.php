<?php
use App\Core\View;

View::extend('admin');

/**
 * نمایش یک سند و آرتیکل‌هایش.
 *
 * دکمه‌ای برای ویرایش یا حذف وجود ندارد — عمدی. تنها راه اصلاح، سند
 * معکوس است تا تاریخچه مالی قابل دفاع بماند.
 *
 * @var array $entry @var array $lines @var bool $canPost
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<link rel="stylesheet" href="<?= asset('css/accounting.css') ?>">
<?php
View::endSection();

View::section('content');

$status = (string)$entry['status'];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> /
            <a href="<?= url('/admin/accounting/entries') ?>">دفتر روزنامه</a>
        </div>
        <h1>سند <span dir="ltr" class="mr-num"><?= e((string)$entry['entry_no']) ?></span></h1>
        <p><?= e((string)$entry['description']) ?></p>
    </div>
    <div>
        <?php if ($status === 'REVERSED'): ?>
            <span class="mr-badge mr-badge--muted">خنثی‌شده</span>
        <?php else: ?>
            <span class="mr-badge mr-badge--success">ثبت‌شده</span>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($entry['reverses_id'])): ?>
    <div class="mr-alert mr-alert--info mb-4">
        <i class="bi bi-arrow-counterclockwise"></i>
        این یک سند معکوس است که سند
        <a href="<?= url('/admin/accounting/entries/' . (int)$entry['reverses_id']) ?>">شماره <?= fa((int)$entry['reverses_id']) ?></a>
        را خنثی می‌کند.
    </div>
<?php endif; ?>

<?php if (!empty($entry['reversed_by_id'])): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        <i class="bi bi-exclamation-triangle"></i>
        این سند با
        <a href="<?= url('/admin/accounting/entries/' . (int)$entry['reversed_by_id']) ?>">سند معکوس</a>
        خنثی شده است و در گزارش‌های مالی اثری ندارد.
    </div>
<?php endif; ?>

<section class="mr-card mb-4">
    <div class="mr-card__body fw-grid">
        <div class="mr-field fw-field--third">
            <span class="mr-label">تاریخ سند</span>
            <strong><?= jdate((string)$entry['entry_date'], 'j F Y') ?></strong>
        </div>
        <div class="mr-field fw-field--third">
            <span class="mr-label">منبع</span>
            <strong><?= e((string)$entry['source']) ?></strong>
        </div>
        <div class="mr-field fw-field--third">
            <span class="mr-label">ثبت‌کننده</span>
            <strong><?= e((string)($entry['creator_name'] ?? '—')) ?></strong>
        </div>
    </div>
</section>

<section class="mr-card mb-4">
    <header class="mr-card__head"><h2 class="mr-card__title">آرتیکل‌های سند</h2></header>
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead>
                <tr><th>#</th><th>حساب</th><th>شرح</th><th>تفصیل</th><th>بدهکار</th><th>بستانکار</th></tr>
            </thead>
            <tbody>
                <?php foreach ($lines as $l): ?>
                    <tr>
                        <td class="mr-num"><?= fa((int)$l['line_no']) ?></td>
                        <td>
                            <a href="<?= url('/admin/accounting/ledger/' . (int)$l['account_id']) ?>">
                                <span class="mr-num" dir="ltr"><?= e((string)$l['code']) ?></span>
                                — <?= e((string)$l['account_name']) ?>
                            </a>
                        </td>
                        <td><?= e((string)($l['description'] ?? '—')) ?></td>
                        <td>
                            <?php $t = trim((string)($l['customer_name'] ?? '')) ?: trim((string)($l['staff_name'] ?? '')); ?>
                            <?= $t !== '' ? e($t) : '—' ?>
                        </td>
                        <td class="mr-num"><?= ((float)$l['debit']) > 0 ? fa(number_format((float)$l['debit'])) : '—' ?></td>
                        <td class="mr-num"><?= ((float)$l['credit']) > 0 ? fa(number_format((float)$l['credit'])) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="acc-final">
                    <td colspan="4"><strong>جمع</strong></td>
                    <td class="mr-num"><strong><?= fa(number_format((float)$entry['total_debit'])) ?></strong></td>
                    <td class="mr-num"><strong><?= fa(number_format((float)$entry['total_credit'])) ?></strong></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php if ($canPost && $status === 'POSTED' && empty($entry['reverses_id'])): ?>
    <section class="mr-card">
        <header class="mr-card__head"><h2 class="mr-card__title">خنثی‌سازی سند</h2></header>
        <form class="mr-card__body" method="post"
              action="<?= url('/admin/accounting/entries/' . (int)$entry['id'] . '/reverse') ?>">
            <?= csrf_field() ?>
            <p class="fw-hint mb-2">
                سند ثبت‌شده حذف یا ویرایش نمی‌شود. با این کار یک سند تازه با بدهکار و
                بستانکارِ جابه‌جاشده ثبت می‌شود و هر دو سند در دفتر باقی می‌مانند.
            </p>
            <div class="mr-field">
                <label class="mr-label" for="reason">دلیل خنثی‌سازی</label>
                <input class="mr-input" id="reason" name="reason" required
                       placeholder="مثلاً: ثبت اشتباه مبلغ">
            </div>
            <button class="mr-btn mr-btn--danger mt-2" type="submit"
                    onclick="return confirm('سند معکوس ثبت شود؟');">
                ثبت سند معکوس
            </button>
        </form>
    </section>
<?php endif; ?>
<?php
View::endSection();
