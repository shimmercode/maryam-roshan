<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $suppliers @var array $branches @var array $products @var int|null $scopedBranchId */
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / انبار و تأمین / درخواست خرید</div>
        <h1>ثبت سفارش خرید</h1>
        <p>سفارش با وضعیت «پیش‌نویس» ثبت می‌شود؛ پس از ارسال به تأمین‌کننده می‌توانید رسید کالا بزنید</p>
    </div>
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/procurement') ?>">بازگشت</a>
</div>

<?php if ($suppliers === [] || $products === []): ?>
    <?= component('empty', [
        'icon'  => '🛒',
        'title' => 'پیش‌نیاز ثبت سفارش کامل نیست',
        'text'  => $suppliers === []
            ? 'ابتدا دست‌کم یک تأمین‌کنندهٔ فعال ثبت کنید.'
            : 'ابتدا دست‌کم یک کالای فعال در فهرست محصولات ثبت کنید.',
        'actionHref'  => $suppliers === [] ? '/admin/suppliers' : '/admin/inventory/products',
        'actionLabel' => $suppliers === [] ? 'تأمین‌کنندگان' : 'محصولات',
    ]) ?>
<?php else: ?>
<form method="post" action="<?= url('/admin/procurement') ?>">
    <?= csrf_field() ?>
    <div class="mr-card mb-4">
        <div class="mr-card__head"><h2 class="mr-card__title">اطلاعات سفارش</h2></div>
        <div class="mr-card__body grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="mr-field mb-0">
                <label class="mr-label" for="supplier_id">تأمین‌کننده</label>
                <select class="mr-select" id="supplier_id" name="supplier_id" required>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (string)old('supplier_id') === (string)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (error_for('supplier_id')): ?><span class="mr-help text-danger"><?= e(error_for('supplier_id')) ?></span><?php endif; ?>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="branch_id">شعبه</label>
                <select class="mr-select" id="branch_id" name="branch_id" required>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>"
                            <?= $scopedBranchId !== null && (int)$b['id'] === $scopedBranchId ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (error_for('branch_id')): ?><span class="mr-help text-danger"><?= e(error_for('branch_id')) ?></span><?php endif; ?>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="order_date">تاریخ سفارش</label>
                <input class="mr-input mr-num" id="order_date" name="order_date" type="date"
                       value="<?= e(old('order_date', date('Y-m-d'))) ?>" required>
                <?php if (error_for('order_date')): ?><span class="mr-help text-danger"><?= e(error_for('order_date')) ?></span><?php endif; ?>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="expected_date">تاریخ تحویل موردانتظار</label>
                <input class="mr-input mr-num" id="expected_date" name="expected_date" type="date" value="<?= e(old('expected_date')) ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="tax_rate">درصد مالیات</label>
                <input class="mr-input mr-num" id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" max="100"
                       value="<?= e(old('tax_rate', '0')) ?>">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="notes">توضیحات</label>
                <input class="mr-input" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>">
            </div>
        </div>
    </div>

    <div class="mr-card mb-4">
        <div class="mr-card__head">
            <h2 class="mr-card__title">اقلام سفارش</h2>
            <button class="mr-btn mr-btn--soft mr-btn--sm" type="button" id="addLine">افزودن ردیف</button>
        </div>
        <div class="mr-card__body">
            <div class="mr-table__wrap tr">
                <table class="mr-table dt" id="lineTable">
                    <thead>
                    <tr><th>کالا</th><th>مقدار</th><th>قیمت واحد</th><th>جمع ردیف</th><th></th></tr>
                    </thead>
                    <tbody id="lineBody">
                    <tr data-line>
                        <td>
                            <select class="mr-select" name="product_id[]" data-product>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>" data-price="<?= e((string)$p['purchase_price']) ?>">
                                        <?= e($p['name']) ?> (<?= e($p['sku']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input class="mr-input mr-num" name="quantity[]" type="number" step="0.001" min="0" value="1" data-qty></td>
                        <td><input class="mr-input mr-num" name="unit_price[]" type="number" step="0.01" min="0"
                                   value="<?= e((string)$products[0]['purchase_price']) ?>" data-price-input></td>
                        <td class="mr-num" data-row-total>—</td>
                        <td><button class="mr-btn mr-btn--ghost mr-btn--sm" type="button" data-remove>حذف</button></td>
                    </tr>
                    </tbody>
                    <tfoot>
                    <tr>
                        <th colspan="3">جمع کل اقلام</th>
                        <th class="mr-num" id="grandTotal">—</th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="mr-card__foot flex gap-2 justify-end">
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/procurement') ?>">انصراف</a>
            <button class="mr-btn mr-btn--primary" type="submit">ثبت سفارش</button>
        </div>
    </div>
</form>
<?php endif; ?>
<?php View::endSection();

if ($suppliers !== [] && $products !== []):
View::section('scripts'); ?>
<script type="module">
import { toFa } from '<?= asset('js/core.js') ?>';

const body = document.getElementById('lineBody');

function recalc() {
    let grand = 0;
    body.querySelectorAll('[data-line]').forEach((row) => {
        const qty   = Number(row.querySelector('[data-qty]').value || 0);
        const price = Number(row.querySelector('[data-price-input]').value || 0);
        const total = qty * price;
        grand += total;
        row.querySelector('[data-row-total]').textContent = toFa(total.toLocaleString('en-US'));
    });
    document.getElementById('grandTotal').textContent = toFa(grand.toLocaleString('en-US'));
}

function wire(row) {
    row.querySelector('[data-product]').addEventListener('change', (ev) => {
        const opt = ev.target.selectedOptions[0];
        if (opt?.dataset.price) row.querySelector('[data-price-input]').value = opt.dataset.price;
        recalc();
    });
    row.querySelectorAll('[data-qty], [data-price-input]').forEach((i) => i.addEventListener('input', recalc));
    row.querySelector('[data-remove]').addEventListener('click', () => {
        if (body.querySelectorAll('[data-line]').length > 1) { row.remove(); recalc(); }
    });
}

body.querySelectorAll('[data-line]').forEach(wire);

document.getElementById('addLine').addEventListener('click', () => {
    const clone = body.querySelector('[data-line]').cloneNode(true);
    clone.querySelector('[data-qty]').value = '1';
    body.appendChild(clone);
    wire(clone);
    recalc();
});

recalc();
</script>
<?php View::endSection();
endif;
