<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $suppliers @var array $products @var array $statuses @var array $filters
 * @var array $summary @var array $purchased @var int $page @var int $lastPage
 * @var int $total @var array $query
 */
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / انبار و تأمین</div>
        <h1>تأمین‌کنندگان</h1>
        <p>دفترچهٔ تأمین‌کنندگان سالن — تعداد سفارش و مبلغ خرید از روی سفارش‌های واقعی محاسبه می‌شود</p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/procurement') ?>">درخواست خرید</a>
        <?php if (can('inventory.manage')): ?>
            <button class="mr-btn mr-btn--primary" type="button" id="newSupplierBtn">تأمین‌کنندهٔ جدید</button>
        <?php endif; ?>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'تأمین‌کنندگان', 'icon' => '🚚', 'tone' => 'primary',
        'value' => fa((int)($summary['total'] ?? 0)),
        'hint'  => fa((int)($summary['active_count'] ?? 0)) . ' مورد فعال',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مبلغ کل خرید', 'icon' => '🧾', 'tone' => 'success',
        'value' => money($purchased['purchased'] ?? 0, false),
        'hint'  => 'از ' . fa((int)($purchased['orders'] ?? 0)) . ' سفارش خرید',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مانده حساب', 'icon' => '⚖️', 'tone' => 'warning',
        'value' => money($summary['balance_total'] ?? 0, false),
        'hint'  => 'جمع مانده تأمین‌کنندگان',
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">فهرست تأمین‌کنندگان</h2>
        <span class="text-xs text-muted"><?= fa($total) ?> مورد</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/suppliers') ?>">
            <div class="mr-field">
                <label class="mr-label" for="status">وضعیت</label>
                <select class="mr-select" id="status" name="status">
                    <option value="">همه</option>
                    <?php foreach ($statuses as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="search">جستجو</label>
                <input class="mr-input" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="نام، رابط، تلفن یا ایمیل">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($suppliers === []): ?>
            <?= component('empty', [
                'icon'  => '🚚',
                'title' => 'تأمین‌کننده‌ای یافت نشد',
                'text'  => 'هنوز تأمین‌کننده‌ای ثبت نشده است یا فیلترها نتیجه‌ای ندارند.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>تأمین‌کننده</th>
                        <th>تماس</th>
                        <th>کالاهای تأمین‌شده</th>
                        <th>سفارش</th>
                        <th>مبلغ خرید</th>
                        <th>مانده</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($suppliers as $s): $list = $products[(int)$s['id']] ?? []; ?>
                        <tr>
                            <td>
                                <strong><?= e($s['name']) ?></strong>
                                <div class="text-xs text-muted">
                                    <?= $s['contact_name'] !== null ? 'رابط: ' . e($s['contact_name']) : 'بدون رابط' ?>
                                    <?php if ($s['last_order_date'] !== null): ?>
                                        · آخرین سفارش <?= jdate((string)$s['last_order_date']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-xs">
                                <div class="mr-num"><?= $s['phone'] !== null ? fa((string)$s['phone']) : '—' ?></div>
                                <div class="text-muted"><?= e($s['email'] ?? '') ?></div>
                            </td>
                            <td class="text-xs">
                                <?php if ($list === []): ?>
                                    <span class="text-muted">—</span>
                                <?php else: ?>
                                    <span class="mr-badge mr-badge--info"><?= fa(count($list)) ?> قلم</span>
                                    <div class="text-muted"><?= e(implode('، ', array_slice($list, 0, 3))) ?><?= count($list) > 3 ? ' …' : '' ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num">
                                <?= fa((int)$s['order_count']) ?>
                                <?php if ((int)$s['open_orders'] > 0): ?>
                                    <div class="text-xs text-warning"><?= fa((int)$s['open_orders']) ?> باز</div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num"><?= money($s['purchased_total'], false) ?></td>
                            <td class="mr-num"><?= money($s['balance'], false) ?></td>
                            <td><?= component('status_badge', ['status' => (string)$s['status']]) ?></td>
                            <td>
                                <?php if (can('inventory.manage')): ?>
                                    <button class="mr-btn mr-btn--soft mr-btn--sm" type="button"
                                            data-edit="<?= (int)$s['id'] ?>"
                                            data-name="<?= e($s['name']) ?>"
                                            data-contact="<?= e($s['contact_name'] ?? '') ?>"
                                            data-phone="<?= e($s['phone'] ?? '') ?>"
                                            data-email="<?= e($s['email'] ?? '') ?>"
                                            data-address="<?= e($s['address'] ?? '') ?>"
                                            data-status="<?= e($s['status']) ?>">ویرایش</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= component('pagination', ['page' => $page, 'lastPage' => $lastPage, 'query' => $query]) ?>
        <?php endif; ?>
    </div>
</div>

<?php if (can('inventory.manage')): ?>
<div class="mr-modal" id="supplierModal" hidden>
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/suppliers') ?>" id="supplierForm">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title" id="supplierModalTitle">تأمین‌کنندهٔ جدید</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="supplierModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field">
                    <label class="mr-label" for="supName">نام تأمین‌کننده</label>
                    <input class="mr-input" id="supName" name="name" maxlength="120" required>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="supContact">نام رابط</label>
                    <input class="mr-input" id="supContact" name="contact_name" maxlength="100">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="supPhone">تلفن</label>
                    <input class="mr-input mr-num" id="supPhone" name="phone" maxlength="20">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="supEmail">ایمیل</label>
                    <input class="mr-input" id="supEmail" name="email" type="email" maxlength="150">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="supAddress">نشانی</label>
                    <input class="mr-input" id="supAddress" name="address" maxlength="255">
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="supStatus">وضعیت</label>
                    <select class="mr-select" id="supStatus" name="status">
                        <?php foreach ($statuses as $k => $label): ?>
                            <option value="<?= e($k) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="supplierModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ذخیره</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

if (can('inventory.manage')):
View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';

const form   = document.getElementById('supplierForm');
const title  = document.getElementById('supplierModalTitle');
const create = '<?= url('/admin/suppliers') ?>';

function fill(data) {
    document.getElementById('supName').value    = data.name ?? '';
    document.getElementById('supContact').value = data.contact ?? '';
    document.getElementById('supPhone').value   = data.phone ?? '';
    document.getElementById('supEmail').value   = data.email ?? '';
    document.getElementById('supAddress').value = data.address ?? '';
    document.getElementById('supStatus').value  = data.status ?? 'ACTIVE';
}

document.getElementById('newSupplierBtn')?.addEventListener('click', () => {
    form.action = create;
    title.textContent = 'تأمین‌کنندهٔ جدید';
    fill({});
    openModal('supplierModal');
});

document.querySelectorAll('[data-edit]').forEach((btn) => {
    btn.addEventListener('click', () => {
        form.action = create + '/' + btn.dataset.edit + '/update';
        title.textContent = 'ویرایش ' + btn.dataset.name;
        fill(btn.dataset);
        openModal('supplierModal');
    });
});
</script>
<?php View::endSection();
endif;
