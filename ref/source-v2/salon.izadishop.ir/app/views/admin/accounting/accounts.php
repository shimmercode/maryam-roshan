<?php
use App\Core\View;

View::extend('admin');

/**
 * دفتر حساب‌ها + قواعد سند خودکار.
 *
 * قواعد ثبت اینجا قابل تغییرند تا نگاشت رویداد به حساب در کد قفل نشود؛
 * اگر مجموعه فردا بخواهد درآمد محصول را به حساب دیگری ببرد، بدون تغییر
 * کد ممکن است.
 *
 * @var array $accounts @var array $rules @var bool $canManage
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<link rel="stylesheet" href="<?= asset('css/accounting.css') ?>">
<?php
View::endSection();

View::section('content');

$types = [
    'ASSET' => 'دارایی', 'LIABILITY' => 'بدهی', 'EQUITY' => 'سرمایه',
    'REVENUE' => 'درآمد', 'COGS' => 'بهای تمام‌شده', 'EXPENSE' => 'هزینه',
];
$postable = array_values(array_filter($accounts, static fn ($a): bool => (int)$a['is_postable'] === 1));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> / دفتر حساب‌ها
        </div>
        <h1>دفتر حساب‌ها</h1>
        <p>کدینگ حساب‌ها و نگاشت رویدادهای مالی به حساب‌های بدهکار و بستانکار.</p>
    </div>
</div>

<section class="mr-card mb-4">
    <header class="mr-card__head"><h2 class="mr-card__title">حساب‌ها</h2></header>
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead><tr><th>کد</th><th>نام</th><th>گروه</th><th>ماهیت</th><th>قابل ثبت</th><th>وضعیت</th></tr></thead>
            <tbody>
                <?php foreach ($accounts as $a): ?>
                    <tr>
                        <td class="mr-num" dir="ltr"><?= e((string)$a['code']) ?></td>
                        <td>
                            <?php if ((int)$a['is_postable'] === 1): ?>
                                <a href="<?= url('/admin/accounting/ledger/' . (int)$a['id']) ?>"><?= e((string)$a['name']) ?></a>
                            <?php else: ?>
                                <strong><?= e((string)$a['name']) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><?= e($types[(string)$a['type']] ?? (string)$a['type']) ?></td>
                        <td><?= (string)$a['normal_side'] === 'DEBIT' ? 'بدهکار' : 'بستانکار' ?></td>
                        <td>
                            <?php if ((int)$a['is_postable'] === 1): ?>
                                <span class="mr-badge mr-badge--success">بله</span>
                            <?php else: ?>
                                <span class="mr-badge mr-badge--muted">کل / گروه</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)$a['is_active'] === 1): ?>
                                <span class="mr-badge mr-badge--info">فعال</span>
                            <?php else: ?>
                                <span class="mr-badge mr-badge--muted">غیرفعال</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($canManage): ?>
    <section class="mr-card mb-4">
        <header class="mr-card__head"><h2 class="mr-card__title">افزودن حساب</h2></header>
        <form class="mr-card__body fw-grid" method="post" action="<?= url('/admin/accounting/accounts') ?>">
            <?= csrf_field() ?>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="code">کد حساب</label>
                <input class="mr-input mr-num" id="code" name="code" dir="ltr" required pattern="[0-9]{3,8}">
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="name">نام حساب</label>
                <input class="mr-input" id="name" name="name" required>
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="type">گروه</label>
                <select class="mr-select" id="type" name="type" required>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= e($k) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="normal_side">ماهیت</label>
                <select class="mr-select" id="normal_side" name="normal_side">
                    <option value="">پیش‌فرض گروه</option>
                    <option value="DEBIT">بدهکار</option>
                    <option value="CREDIT">بستانکار</option>
                </select>
            </div>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="parent_code">زیرمجموعه حساب</label>
                <select class="mr-select" id="parent_code" name="parent_code">
                    <option value="">—</option>
                    <?php foreach ($accounts as $a): ?>
                        <option value="<?= e((string)$a['code']) ?>">
                            <?= e((string)$a['code']) ?> — <?= e((string)$a['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fw-field--full">
                <button class="mr-btn mr-btn--primary" type="submit">افزودن حساب</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="mr-card">
    <header class="mr-card__head">
        <h2 class="mr-card__title">قواعد سند خودکار</h2>
        <span class="fw-hint">تعیین می‌کند هر رویداد مالی کدام حساب را بدهکار و کدام را بستانکار کند.</span>
    </header>
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead><tr><th>رویداد</th><th>شرح</th><th>بدهکار</th><th>بستانکار</th><th>وضعیت</th><?= $canManage ? '<th></th>' : '' ?></tr></thead>
            <tbody>
                <?php foreach ($rules as $r): ?>
                    <?php $ev = (string)$r['event_code']; $fid = 'rule_' . preg_replace('/[^a-z0-9_]/i', '_', $ev); ?>
                    <tr>
                        <td class="mr-num" dir="ltr"><?= e($ev) ?></td>
                        <td><?= e((string)$r['description']) ?></td>
                        <td>
                            <?php if ($canManage): ?>
                                <label class="sr-only" for="d_<?= e($fid) ?>">حساب بدهکار</label>
                                <select class="mr-select" id="d_<?= e($fid) ?>" name="debit_code" form="<?= e($fid) ?>">
                                    <?php foreach ($postable as $a): ?>
                                        <option value="<?= e((string)$a['code']) ?>"
                                            <?= (string)$a['code'] === (string)$r['debit_code'] ? 'selected' : '' ?>>
                                            <?= e((string)$a['code']) ?> — <?= e((string)$a['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <span class="mr-num" dir="ltr"><?= e((string)$r['debit_code']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($canManage): ?>
                                <label class="sr-only" for="c_<?= e($fid) ?>">حساب بستانکار</label>
                                <select class="mr-select" id="c_<?= e($fid) ?>" name="credit_code" form="<?= e($fid) ?>">
                                    <?php foreach ($postable as $a): ?>
                                        <option value="<?= e((string)$a['code']) ?>"
                                            <?= (string)$a['code'] === (string)$r['credit_code'] ? 'selected' : '' ?>>
                                            <?= e((string)$a['code']) ?> — <?= e((string)$a['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <span class="mr-num" dir="ltr"><?= e((string)$r['credit_code']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($canManage): ?>
                                <label class="mr-check">
                                    <input type="checkbox" name="is_active" value="1" form="<?= e($fid) ?>"
                                        <?= (int)$r['is_active'] === 1 ? 'checked' : '' ?>>
                                    <span>فعال</span>
                                </label>
                            <?php elseif ((int)$r['is_active'] === 1): ?>
                                <span class="mr-badge mr-badge--success">فعال</span>
                            <?php else: ?>
                                <span class="mr-badge mr-badge--muted">غیرفعال</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($canManage): ?>
                            <td>
                                <button class="mr-btn mr-btn--soft mr-btn--sm" type="submit" form="<?= e($fid) ?>">ذخیره</button>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($canManage): ?>
    <?php /* فرم هر قاعده بیرون از جدول تعریف می‌شود و سلول‌ها با form= به آن وصل‌اند. */ ?>
    <?php foreach ($rules as $r): ?>
        <?php $fid = 'rule_' . preg_replace('/[^a-z0-9_]/i', '_', (string)$r['event_code']); ?>
        <form id="<?= e($fid) ?>" method="post" action="<?= url('/admin/accounting/rules') ?>" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="event_code" value="<?= e((string)$r['event_code']) ?>">
        </form>
    <?php endforeach; ?>
<?php endif; ?>
<?php
View::endSection();
