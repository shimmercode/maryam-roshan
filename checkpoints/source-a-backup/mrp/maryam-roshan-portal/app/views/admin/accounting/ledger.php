<?php
use App\Core\View;

View::extend('admin');

/**
 * دفتر معین یک حساب با مانده تجمعی.
 *
 * @var array $account @var array $rows @var string $from @var string $to @var array $accounts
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
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> / دفتر معین
        </div>
        <h1>
            <span class="mr-num" dir="ltr"><?= e((string)$account['code']) ?></span>
            — <?= e((string)$account['name']) ?>
        </h1>
        <p>
            ماهیت <?= (string)$account['normal_side'] === 'DEBIT' ? 'بدهکار' : 'بستانکار' ?> ·
            گروه <?= e((string)$account['type']) ?>
        </p>
    </div>
</div>

<form class="mr-card mr-card__body flex flex-wrap items-end gap-3 mb-4" method="get"
      action="<?= url('/admin/accounting/ledger/' . (int)$account['id']) ?>">
    <div class="mr-field">
        <label class="mr-label" for="acct">حساب</label>
        <select class="mr-select" id="acct"
                onchange="window.location.href='<?= url('/admin/accounting/ledger/') ?>' + this.value + '?from=<?= e($from) ?>&to=<?= e($to) ?>'">
            <?php foreach ($accounts as $a): ?>
                <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === (int)$account['id'] ? 'selected' : '' ?>>
                    <?= e((string)$a['code']) ?> — <?= e((string)$a['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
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

<section class="mr-card">
    <div class="mr-table__wrap">
        <table class="mr-table">
            <thead>
                <tr><th>تاریخ</th><th>سند</th><th>شرح</th><th>بدهکار</th><th>بستانکار</th><th>مانده</th></tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="6" class="mr-state__text text-center">گردشی در این بازه ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= jdate((string)$r['entry_date'], 'j F Y') ?></td>
                        <td>
                            <a href="<?= url('/admin/accounting/entries/' . (int)$r['entry_id']) ?>" dir="ltr">
                                <?= e((string)$r['entry_no']) ?>
                            </a>
                        </td>
                        <td><?= e((string)($r['description'] ?: $r['entry_description'])) ?></td>
                        <td class="mr-num"><?= ((float)$r['debit']) > 0 ? fa(number_format((float)$r['debit'])) : '—' ?></td>
                        <td class="mr-num"><?= ((float)$r['credit']) > 0 ? fa(number_format((float)$r['credit'])) : '—' ?></td>
                        <td class="mr-num"><strong><?= fa(number_format((float)$r['running_balance'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
View::endSection();
