<?php
use App\Core\View;

View::extend('admin');

/**
 * ثبت سند دستی.
 *
 * جمع بدهکار و بستانکار به‌صورت زنده محاسبه و مقایسه می‌شود تا کاربر
 * پیش از ارسال بداند سند تراز است یا نه. سرور هم دوباره بررسی می‌کند —
 * اعتبارسنجی سمت کلاینت راحتی است، نه امنیت.
 *
 * @var array $accounts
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
            <a href="<?= url('/admin/accounting') ?>">حسابداری</a> /
            <a href="<?= url('/admin/accounting/entries') ?>">دفتر روزنامه</a>
        </div>
        <h1>ثبت سند دستی</h1>
        <p>برای رویدادهایی که خودکار ثبت نمی‌شوند: هزینه‌ها، سرمایه، اصلاحات و افتتاحیه.</p>
    </div>
</div>

<form method="post" action="<?= url('/admin/accounting/entries') ?>" data-acc-entry>
    <?= csrf_field() ?>

    <section class="mr-card mb-4">
        <div class="mr-card__body fw-grid">
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="entry_date">تاریخ سند</label>
                <input class="mr-input" id="entry_date" type="date" name="entry_date" dir="ltr"
                       value="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="mr-field fw-field--full">
                <label class="mr-label" for="description">شرح سند</label>
                <input class="mr-input" id="description" name="description" required
                       placeholder="مثلاً: پرداخت اجاره شهریور">
            </div>
        </div>
    </section>

    <section class="mr-card mb-4">
        <header class="mr-card__head">
            <h2 class="mr-card__title">آرتیکل‌ها</h2>
            <span class="fw-hint">هر سطر یا بدهکار است یا بستانکار، نه هر دو.</span>
        </header>
        <div class="mr-table__wrap">
            <table class="mr-table" id="acc-lines">
                <thead>
                    <tr><th style="width:40%">حساب</th><th>شرح</th><th>بدهکار</th><th>بستانکار</th></tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <tr>
                            <td>
                                <label class="sr-only" for="acc_<?= $i ?>">حساب سطر <?= $i + 1 ?></label>
                                <select class="mr-select" id="acc_<?= $i ?>" name="lines[<?= $i ?>][account]">
                                    <option value="">— انتخاب حساب —</option>
                                    <?php foreach ($accounts as $a): ?>
                                        <option value="<?= e((string)$a['code']) ?>">
                                            <?= e((string)$a['code']) ?> — <?= e((string)$a['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <label class="sr-only" for="dsc_<?= $i ?>">شرح سطر <?= $i + 1 ?></label>
                                <input class="mr-input" id="dsc_<?= $i ?>" name="lines[<?= $i ?>][description]">
                            </td>
                            <td>
                                <label class="sr-only" for="deb_<?= $i ?>">بدهکار سطر <?= $i + 1 ?></label>
                                <input class="mr-input mr-num" id="deb_<?= $i ?>" dir="ltr" type="number"
                                       min="0" step="1" name="lines[<?= $i ?>][debit]" data-debit>
                            </td>
                            <td>
                                <label class="sr-only" for="crd_<?= $i ?>">بستانکار سطر <?= $i + 1 ?></label>
                                <input class="mr-input mr-num" id="crd_<?= $i ?>" dir="ltr" type="number"
                                       min="0" step="1" name="lines[<?= $i ?>][credit]" data-credit>
                            </td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
                <tfoot>
                    <tr class="acc-final">
                        <td colspan="2"><strong>جمع</strong></td>
                        <td class="mr-num"><strong data-sum-debit>۰</strong></td>
                        <td class="mr-num"><strong data-sum-credit>۰</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mr-card__foot">
            <span data-balance-note class="fw-hint">مبالغ را وارد کنید.</span>
        </div>
    </section>

    <div class="fw-actionbar">
        <button class="mr-btn mr-btn--primary" type="submit">ثبت سند</button>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/accounting/entries') ?>">انصراف</a>
    </div>
</form>
<?php
View::endSection();

View::section('scripts');
?>
<script type="module">
/*
 * محاسبه زنده تراز. هدف کاهش خطای کاربر است، نه جایگزینی اعتبارسنجی
 * سرور — سرور در هر حال دوباره بررسی می‌کند.
 */
const form = document.querySelector('[data-acc-entry]');
if (form) {
  const fa = (n) => new Intl.NumberFormat('fa-IR').format(n);
  const sum = (sel) => [...form.querySelectorAll(sel)]
    .reduce((t, el) => t + (parseFloat(el.value) || 0), 0);

  const refresh = () => {
    const d = sum('[data-debit]');
    const c = sum('[data-credit]');
    form.querySelector('[data-sum-debit]').textContent  = fa(d);
    form.querySelector('[data-sum-credit]').textContent = fa(c);

    const note = form.querySelector('[data-balance-note]');
    if (d === 0 && c === 0) {
      note.textContent = 'مبالغ را وارد کنید.';
      note.className = 'fw-hint';
    } else if (Math.abs(d - c) < 0.01) {
      note.textContent = '✓ سند تراز است.';
      note.className = 'fw-hint text-success';
    } else {
      note.textContent = `سند تراز نیست — اختلاف ${fa(Math.abs(d - c))} تومان.`;
      note.className = 'fw-hint text-danger';
    }
  };

  form.addEventListener('input', refresh);
  refresh();
}
</script>
<?php
View::endSection();
