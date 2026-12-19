<?php
use App\Core\View;

View::extend('admin');

/**
 * دفتر روزنامه — فهرست اسناد به ترتیب تاریخ.
 *
 * @var array $rows @var string $from @var string $to @var string $source @var bool $canPost
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<link rel="stylesheet" href="<?= asset('css/accounting.css') ?>">
<?php
View::endSection();

View::section('content');

$sources = [
    'MANUAL' => 'دستی', 'INVOICE' => 'فاکتور', 'PAYMENT' => 'دریافت',
    'REFUND' => 'استرداد', 'COMMISSION' => 'سهم پرسنل', 'PURCHASE' => 'خرید',
    'INVENTORY' => 'انبار', 'WALLET' => 'کیف پول', 'PAYROLL' => 'حقوق',
    'OPENING' => 'افتتاحیه', 'CLOSING' => 'اختتامیه', 'ADJUSTMENT' => 'اصلاحی',
];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> / دفتر روزنامه
        </div>
        <h1>دفتر روزنامه</h1>
        <p>همه اسناد ثبت‌شده به ترتیب تاریخ. سند ثبت‌شده ویرایش نمی‌شود؛ اصلاح فقط با سند معکوس.</p>
    </div>
    <?php if ($canPost): ?>
        <div>
            <a class="mr-btn mr-btn--primary" href="<?= url('/admin/accounting/entries/create') ?>">
                <i class="bi bi-plus-lg"></i> ثبت سند
            </a>
        </div>
    <?php endif; ?>
</div>

<form class="mr-card mr-card__body flex flex-wrap items-end gap-3 mb-4" method="get"
      action="<?= url('/admin/accounting/entries') ?>">
    <div class="mr-field">
        <label class="mr-label" for="from">از تاریخ</label>
        <input class="mr-input" id="from" type="date" name="from" value="<?= e($from) ?>" dir="ltr">
    </div>
    <div class="mr-field">
        <label class="mr-label" for="to">تا تاریخ</label>
        <input class="mr-input" id="to" type="date" name="to" value="<?= e($to) ?>" dir="ltr">
    </div>
    <div class="mr-field">
        <label class="mr-label" for="source">منبع</label>
        <select class="mr-select" id="source" name="source">
            <option value="">همه</option>
            <?php foreach ($sources as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $source === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="mr-btn mr-btn--ghost" type="submit">اعمال</button>
</form>

<section class="mr-card">
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead>
                <tr>
                    <th>شماره سند</th><th>تاریخ</th><th>منبع</th><th>شرح</th>
                    <th>بدهکار</th><th>بستانکار</th><th>وضعیت</th><th>ثبت‌کننده</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="8" class="mr-state__text text-center">سندی در این بازه ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <?php $st = (string)$r['status']; ?>
                    <tr>
                        <td>
                            <a href="<?= url('/admin/accounting/entries/' . (int)$r['id']) ?>" dir="ltr">
                                <?= e((string)$r['entry_no']) ?>
                            </a>
                        </td>
                        <td><?= jdate((string)$r['entry_date'], 'j F Y') ?></td>
                        <td><?= e($sources[(string)$r['source']] ?? (string)$r['source']) ?></td>
                        <td><?= e(mb_substr((string)$r['description'], 0, 60)) ?></td>
                        <td class="mr-num"><?= fa(number_format((float)$r['total_debit'])) ?></td>
                        <td class="mr-num"><?= fa(number_format((float)$r['total_credit'])) ?></td>
                        <td>
                            <?php if ($st === 'REVERSED'): ?>
                                <span class="mr-badge mr-badge--muted">خنثی‌شده</span>
                            <?php elseif ($st === 'DRAFT'): ?>
                                <span class="mr-badge mr-badge--warning">پیش‌نویس</span>
                            <?php else: ?>
                                <span class="mr-badge mr-badge--success">ثبت‌شده</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e((string)($r['creator_name'] ?? '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
View::endSection();
