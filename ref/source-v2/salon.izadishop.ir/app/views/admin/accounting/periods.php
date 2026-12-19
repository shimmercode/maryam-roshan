<?php
use App\Core\View;

View::extend('admin');

/**
 * دوره‌های مالی.
 *
 * بستن دوره یعنی دیگر نمی‌توان در آن بازه سند ثبت کرد. این تنها راه
 * اطمینان از این است که گزارش امضاشده فردا عوض نشود.
 *
 * @var array $periods @var bool $canClose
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
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> / دوره‌های مالی
        </div>
        <h1>دوره‌های مالی</h1>
        <p>پس از بستن دوره، ثبت سند در آن بازه ممکن نیست و گزارش‌ها تثبیت می‌شوند.</p>
    </div>
</div>

<section class="mr-card mb-4">
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead><tr><th>کد</th><th>عنوان</th><th>از</th><th>تا</th><th>وضعیت</th><?= $canClose ? '<th></th>' : '' ?></tr></thead>
            <tbody>
                <?php if ($periods === []): ?>
                    <tr><td colspan="6" class="mr-state__text text-center">هنوز دوره‌ای تعریف نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($periods as $p): ?>
                    <?php $st = (string)$p['status']; ?>
                    <tr>
                        <td class="mr-num" dir="ltr"><?= e((string)$p['code']) ?></td>
                        <td><?= e((string)$p['title']) ?></td>
                        <td><?= jdate((string)$p['start_date'], 'j F Y') ?></td>
                        <td><?= jdate((string)$p['end_date'], 'j F Y') ?></td>
                        <td>
                            <?php if ($st === 'OPEN'): ?>
                                <span class="mr-badge mr-badge--success">باز</span>
                            <?php elseif ($st === 'CLOSED'): ?>
                                <span class="mr-badge mr-badge--warning">بسته</span>
                            <?php else: ?>
                                <span class="mr-badge mr-badge--muted">قفل‌شده</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($canClose): ?>
                            <td>
                                <?php if ($st === 'OPEN'): ?>
                                    <form method="post"
                                          action="<?= url('/admin/accounting/periods/' . (int)$p['id'] . '/close') ?>">
                                        <?= csrf_field() ?>
                                        <button class="mr-btn mr-btn--soft mr-btn--sm" type="submit"
                                                onclick="return confirm('پس از بستن دوره، ثبت سند در این بازه ممکن نیست. ادامه می‌دهید؟');">
                                            بستن دوره
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="fw-hint">—</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($canClose): ?>
    <section class="mr-card">
        <header class="mr-card__head"><h2 class="mr-card__title">تعریف دوره تازه</h2></header>
        <form class="mr-card__body fw-grid" method="post" action="<?= url('/admin/accounting/periods') ?>">
            <?= csrf_field() ?>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="code">کد دوره</label>
                <input class="mr-input mr-num" id="code" name="code" dir="ltr" placeholder="1405-06" required>
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="title">عنوان</label>
                <input class="mr-input" id="title" name="title" placeholder="شهریور ۱۴۰۵">
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="start_date">از تاریخ</label>
                <input class="mr-input" id="start_date" type="date" name="start_date" dir="ltr" required>
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="end_date">تا تاریخ</label>
                <input class="mr-input" id="end_date" type="date" name="end_date" dir="ltr" required>
            </div>
            <div class="fw-field--full">
                <button class="mr-btn mr-btn--primary" type="submit">ایجاد دوره</button>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php
View::endSection();
