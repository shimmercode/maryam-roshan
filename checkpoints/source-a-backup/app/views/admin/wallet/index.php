<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * کیف پول — موجودی مشتریان و بدهی کل سالن.
 *
 * @var array $rows @var array $totals @var array $movement @var array $customers
 * @var array $filters @var int $page @var int $lastPage @var int $total
 * @var bool  $canAdjust
 */
$query = ['search' => $filters['search'], 'status' => $filters['status']];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / فروش و مالی</div>
        <h1>کیف پول</h1>
        <p><span class="mr-num"><?= fa($total) ?></span> کیف پول در این فهرست</p>
    </div>
    <?php if ($canAdjust): ?>
        <button class="mr-btn mr-btn--primary" type="button" data-open-adjust>ثبت شارژ یا برداشت</button>
    <?php endif; ?>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'بدهی کل کیف پول', 'icon' => '🏦', 'tone' => 'primary',
        'value' => money($totals['liability'], false), 'hint' => 'تومان — تعهد سالن به مشتریان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'کیف پول‌های ثبت‌شده', 'icon' => '👛', 'tone' => 'info',
        'value' => fa((int)$totals['accounts']), 'hint' => fa((int)$totals['funded']) . ' مورد دارای موجودی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'شارژ ۳۰ روز اخیر', 'icon' => '⬆️', 'tone' => 'success',
        'value' => money($movement['credited'], false), 'hint' => fa((int)$movement['tx_count']) . ' تراکنش',
    ]) ?>
    <?= component('kpi', [
        'label' => 'برداشت ۳۰ روز اخیر', 'icon' => '⬇️', 'tone' => 'warning',
        'value' => money($movement['debited'], false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'کیف پول مسدود', 'icon' => '🔒', 'tone' => 'danger',
        'value' => fa((int)$totals['frozen']), 'hint' => 'قابل برداشت نیست',
    ]) ?>
</section>

<form class="mr-card mb-4" method="get" action="<?= url('/admin/wallet') ?>">
    <div class="mr-card__body grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="mr-field mb-0 col-span-2">
            <label class="mr-label" for="search">جستجوی مشتری</label>
            <input class="mr-input" id="search" name="search" maxlength="80"
                   placeholder="نام، کد مشتری یا موبایل" value="<?= e($filters['search']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="status">وضعیت کیف پول</label>
            <select class="mr-select" id="status" name="status">
                <option value="">همه</option>
                <option value="ACTIVE" <?= ($filters['status'] ?? '') === 'ACTIVE' ? 'selected' : '' ?>>فعال</option>
                <option value="FROZEN" <?= ($filters['status'] ?? '') === 'FROZEN' ? 'selected' : '' ?>>مسدود</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button class="mr-btn mr-btn--primary flex-1" type="submit">اعمال فیلتر</button>
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/wallet') ?>">حذف</a>
        </div>
    </div>
</form>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">موجودی مشتریان</h2>
        <span class="text-xs text-muted">مرتب‌شده بر اساس بیشترین موجودی</span>
    </div>
    <div class="mr-card__body">
        <?php if ($rows === []): ?>
            <?= component('empty', [
                'icon'  => '👛',
                'title' => 'کیف پولی یافت نشد',
                'text'  => 'با ثبت اولین شارژ، کیف پول مشتری ساخته می‌شود.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr>
                        <th>مشتری</th>
                        <th>کد</th>
                        <th>موبایل</th>
                        <th>موجودی</th>
                        <th>تعداد تراکنش</th>
                        <th>آخرین تراکنش</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $w): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/wallet/' . (int)$w['customer_id']) ?>">
                                    <?= e(trim((string)$w['first_name'] . ' ' . (string)$w['last_name'])) ?>
                                </a>
                            </td>
                            <td class="mr-num text-xs" dir="ltr"><?= e((string)$w['code']) ?></td>
                            <td class="mr-num text-xs" dir="ltr"><?= fa((string)$w['mobile']) ?></td>
                            <td class="mr-num <?= (float)$w['balance'] > 0 ? 'font-bold' : 'text-muted' ?>">
                                <?= money($w['balance'], false) ?>
                            </td>
                            <td class="mr-num text-xs"><?= fa((int)$w['tx_count']) ?></td>
                            <td class="mr-num text-xs">
                                <?= $w['last_tx_at'] !== null ? jdate((string)$w['last_tx_at'], 'Y/m/d H:i') : '—' ?>
                            </td>
                            <td><?= component('status_badge', ['status' => $w['status'] === 'FROZEN' ? 'INACTIVE' : 'ACTIVE']) ?></td>
                            <td class="mr-table__actions">
                                <a class="mr-btn mr-btn--soft mr-btn--sm" href="<?= url('/admin/wallet/' . (int)$w['customer_id']) ?>">گردش حساب</a>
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

<?php if ($canAdjust): ?>
<div class="mr-modal" id="walletAdjustModal" hidden>
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/wallet/adjust') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">شارژ یا برداشت دستی کیف پول</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="walletAdjustModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field">
                    <label class="mr-label" for="wa_customer">مشتری</label>
                    <select class="mr-select" id="wa_customer" name="customer_id" required>
                        <option value="">انتخاب کنید…</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">
                                <?= e(trim((string)$c['first_name'] . ' ' . (string)$c['last_name'])) ?>
                                — <?= e((string)$c['mobile']) ?> (<?= e(money($c['balance'], false)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="wa_direction">نوع تغییر</label>
                    <select class="mr-select" id="wa_direction" name="direction" required>
                        <option value="CREDIT">شارژ (افزایش موجودی)</option>
                        <option value="DEBIT">برداشت (کاهش موجودی)</option>
                    </select>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="wa_amount">مبلغ (تومان)</label>
                    <input class="mr-input mr-num" id="wa_amount" name="amount" type="number" step="1000" min="1" dir="ltr" required>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="wa_desc">شرح</label>
                    <input class="mr-input" id="wa_desc" name="description" maxlength="200" required
                           placeholder="مثلاً: شارژ نقدی در صندوق، اصلاح مغایرت">
                </div>
                <p class="text-xs text-muted mt-2">
                    ثبت این فرم یک ردیف در گردش کیف پول درج می‌کند و موجودی را در همان تراکنش پایگاه‌داده بروزرسانی می‌کند.
                </p>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="walletAdjustModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ثبت</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

if ($canAdjust):
View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';
document.querySelectorAll('[data-open-adjust]').forEach((btn) => {
    btn.addEventListener('click', () => openModal('walletAdjustModal'));
});
</script>
<?php View::endSection();
endif;
