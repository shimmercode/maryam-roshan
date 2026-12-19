<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $order @var array $items @var array $receipts @var array $movements @var array $statuses */

$statusPill = static fn (string $s): string => match ($s) {
    'DRAFT'    => 'pending',
    'ORDERED'  => 'open',
    'PARTIAL'  => 'low',
    'RECEIVED' => 'completed',
    default    => 'inactive',
};
$outstanding = 0.0;
foreach ($items as $i) {
    $outstanding += max(0, (float)$i['quantity'] - (float)$i['received_quantity']);
}
$canReceive = can('inventory.manage')
    && in_array($order['status'], ['ORDERED', 'PARTIAL'], true)
    && $outstanding > 0;
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / انبار و تأمین / درخواست خرید</div>
        <h1 class="mr-num"><?= fa((string)$order['po_number']) ?></h1>
        <p>
            <?= e($order['supplier_name']) ?> · <?= e($order['branch_name'] ?? '—') ?>
            · ثبت <?= jdate((string)$order['created_at'], 'Y/m/d H:i') ?>
            <?= $order['creator_name'] !== null ? ' توسط ' . e($order['creator_name']) : '' ?>
        </p>
    </div>
    <div class="flex gap-2 items-center flex-wrap">
        <span class="bs <?= $statusPill((string)$order['status']) ?>"><?= e($statuses[$order['status']] ?? $order['status']) ?></span>
        <?php if (can('inventory.manage') && $order['status'] === 'DRAFT'): ?>
            <form method="post" action="<?= url('/admin/procurement/' . (int)$order['id'] . '/status') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="ORDERED">
                <button class="mr-btn mr-btn--primary" type="submit">ارسال به تأمین‌کننده</button>
            </form>
        <?php endif; ?>
        <?php if ($canReceive): ?>
            <button class="mr-btn mr-btn--primary" type="button" id="receiveBtn">ثبت رسید کالا</button>
        <?php endif; ?>
        <?php if (can('inventory.manage') && !in_array($order['status'], ['RECEIVED', 'CANCELLED'], true)): ?>
            <form method="post" action="<?= url('/admin/procurement/' . (int)$order['id'] . '/status') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="CANCELLED">
                <button class="mr-btn mr-btn--ghost" type="submit">لغو سفارش</button>
            </form>
        <?php endif; ?>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/procurement') ?>">بازگشت</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', ['label' => 'جمع اقلام', 'icon' => '🧮', 'value' => money($order['subtotal'], false)]) ?>
    <?= component('kpi', ['label' => 'مالیات', 'icon' => '％', 'value' => money($order['tax_amount'], false), 'tone' => 'info']) ?>
    <?= component('kpi', ['label' => 'مبلغ نهایی', 'icon' => '💰', 'value' => money($order['total'], false), 'tone' => 'success']) ?>
    <?= component('kpi', [
        'label' => 'باقی‌ماندهٔ دریافت', 'icon' => '📦', 'tone' => $outstanding > 0 ? 'warning' : 'success',
        'value' => fa($outstanding), 'hint' => fa(count($receipts)) . ' رسید ثبت شده',
    ]) ?>
</section>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">اقلام سفارش</h2>
        <span class="text-xs text-muted">
            تأمین‌کننده: <?= e($order['contact_name'] ?? $order['supplier_name']) ?>
            <?= $order['supplier_phone'] !== null ? ' · ' . fa((string)$order['supplier_phone']) : '' ?>
        </span>
    </div>
    <div class="mr-card__body">
        <?php if ($items === []): ?>
            <?= component('empty', ['icon' => '📦', 'title' => 'این سفارش ردیفی ندارد']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr><th>کالا</th><th>سفارش</th><th>دریافت‌شده</th><th>باقی‌مانده</th><th>قیمت واحد</th><th>جمع</th><th>موجودی فعلی شعبه</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it):
                        $left = max(0, (float)$it['quantity'] - (float)$it['received_quantity']);
                    ?>
                        <tr>
                            <td>
                                <?= e($it['product_name']) ?>
                                <div class="text-xs text-muted mr-num"><?= e($it['sku']) ?></div>
                            </td>
                            <td class="mr-num"><?= fa((float)$it['quantity']) ?> <?= e($it['unit']) ?></td>
                            <td class="mr-num"><?= fa((float)$it['received_quantity']) ?></td>
                            <td class="mr-num <?= $left > 0 ? 'text-warning font-bold' : '' ?>"><?= fa($left) ?></td>
                            <td class="mr-num"><?= money($it['unit_price'], false) ?></td>
                            <td class="mr-num"><?= money($it['total'], false) ?></td>
                            <td class="mr-num text-xs"><?= fa((float)$it['on_hand']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">رسیدهای کالا</h2></div>
    <div class="mr-card__body">
        <?php if ($receipts === []): ?>
            <?= component('empty', ['icon' => '🧾', 'title' => 'رسیدی ثبت نشده', 'text' => 'پس از دریافت کالا، رسید و گردش انبار اینجا نمایش داده می‌شود.']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>شمارهٔ رسید</th><th>تاریخ</th><th>ثبت‌کننده</th><th>مقدار واردشده</th><th>توضیح</th></tr></thead>
                    <tbody>
                    <?php foreach ($receipts as $r): ?>
                        <tr>
                            <td class="mr-num text-xs"><?= fa((string)$r['receipt_number']) ?></td>
                            <td class="text-xs"><?= jdate((string)$r['received_at'], 'Y/m/d H:i') ?></td>
                            <td class="text-xs"><?= e($r['receiver_name'] ?? '—') ?></td>
                            <td class="mr-num"><?= fa((float)$r['received_qty']) ?></td>
                            <td class="text-xs text-muted"><?= e($r['notes'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">گردش انبار این سفارش</h2>
        <span class="text-xs text-muted">مستقیماً از inventory_transactions</span>
    </div>
    <div class="mr-card__body">
        <?php if ($movements === []): ?>
            <?= component('empty', ['icon' => '🔁', 'title' => 'گردشی ثبت نشده']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>کالا</th><th>نوع</th><th>مقدار</th><th>موجودی پس از تراکنش</th><th>بهای واحد</th><th>کاربر</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php foreach ($movements as $m): ?>
                        <tr>
                            <td><?= e($m['product_name']) ?></td>
                            <td><span class="bs <?= $m['type'] === 'IN' ? 'completed' : 'pending' ?>"><?= e($m['type']) ?></span></td>
                            <td class="mr-num"><?= fa((float)$m['quantity']) ?> <?= e($m['unit']) ?></td>
                            <td class="mr-num"><?= fa((float)$m['balance_after']) ?></td>
                            <td class="mr-num"><?= money($m['unit_cost'], false) ?></td>
                            <td class="text-xs"><?= e($m['user_name'] ?? '—') ?></td>
                            <td class="text-xs"><?= jdate((string)$m['created_at'], 'Y/m/d H:i') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canReceive): ?>
<div class="mr-modal" id="receiveModal" hidden>
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/procurement/' . (int)$order['id'] . '/receive') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">ثبت رسید کالا</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="receiveModal">✕</button>
            </div>
            <div class="mr-card__body">
                <p class="text-xs text-muted mb-3">
                    مقدار دریافتی هر ردیف را وارد کنید. با ثبت رسید، موجودی انبار شعبهٔ
                    «<?= e($order['branch_name'] ?? '—') ?>» افزوده و گردش انبار ثبت می‌شود.
                </p>
                <div class="mr-table__wrap tr">
                    <table class="mr-table dt">
                        <thead><tr><th>کالا</th><th>باقی‌مانده</th><th>دریافت</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $it):
                            $left = max(0, (float)$it['quantity'] - (float)$it['received_quantity']);
                            if ($left <= 0) { continue; }
                        ?>
                            <tr>
                                <td class="text-xs"><?= e($it['product_name']) ?></td>
                                <td class="mr-num text-xs"><?= fa($left) ?> <?= e($it['unit']) ?></td>
                                <td>
                                    <input class="mr-input mr-num" type="number" step="0.001" min="0" max="<?= e((string)$left) ?>"
                                           name="quantity[<?= (int)$it['id'] ?>]" value="<?= e((string)$left) ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mr-field mb-0 mt-3">
                    <label class="mr-label" for="receiveNotes">توضیح رسید</label>
                    <input class="mr-input" id="receiveNotes" name="notes" maxlength="255" placeholder="شمارهٔ بارنامه یا توضیح">
                </div>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="receiveModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ثبت رسید و افزایش موجودی</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

if ($canReceive):
View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';
document.getElementById('receiveBtn')?.addEventListener('click', () => openModal('receiveModal'));
</script>
<?php View::endSection();
endif;
