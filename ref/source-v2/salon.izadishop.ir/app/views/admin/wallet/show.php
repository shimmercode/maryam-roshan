<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * گردش کیف پول یک مشتری.
 *
 * @var array $customer @var array $history @var bool $canAdjust
 */
$name    = trim((string)$customer['first_name'] . ' ' . (string)$customer['last_name']);
$balance = (float)($customer['balance'] ?? 0);
$frozen  = ($customer['wallet_status'] ?? 'ACTIVE') === 'FROZEN';

$credited = 0.0;
$debited  = 0.0;
foreach ($history as $t) {
    if ($t['type'] === 'CREDIT') {
        $credited += (float)$t['amount'];
    } else {
        $debited += (float)$t['amount'];
    }
}
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            پنل مدیریت / <a href="<?= url('/admin/wallet') ?>">کیف پول</a>
        </div>
        <h1><?= e($name) ?></h1>
        <p>
            کد مشتری <span class="mr-num" dir="ltr"><?= e((string)$customer['code']) ?></span> ·
            <span class="mr-num" dir="ltr"><?= fa((string)$customer['mobile']) ?></span>
        </p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/customers/' . (int)$customer['id']) ?>">پرونده مشتری</a>
        <?php if ($canAdjust): ?>
            <button class="mr-btn mr-btn--primary" type="button" data-open-adjust>شارژ یا برداشت</button>
        <?php endif; ?>
    </div>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'موجودی فعلی', 'icon' => '👛', 'tone' => $frozen ? 'danger' : 'primary',
        'value' => money($balance, false), 'hint' => $frozen ? 'کیف پول مسدود است' : 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مجموع شارژ', 'icon' => '⬆️', 'tone' => 'success',
        'value' => money($credited, false), 'hint' => 'در تراکنش‌های نمایش‌داده‌شده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مجموع برداشت', 'icon' => '⬇️', 'tone' => 'warning',
        'value' => money($debited, false), 'hint' => 'در تراکنش‌های نمایش‌داده‌شده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تعداد تراکنش', 'icon' => '🧾', 'tone' => 'info',
        'value' => fa(count($history)), 'hint' => 'آخرین ۱۰۰ ردیف',
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">گردش حساب</h2>
        <span class="text-xs text-muted">جدیدترین تراکنش در بالا</span>
    </div>
    <div class="mr-card__body">
        <?php if ($customer['wallet_id'] === null): ?>
            <?= component('empty', [
                'icon'  => '👛',
                'title' => 'برای این مشتری هنوز کیف پولی ساخته نشده است',
                'text'  => 'با اولین شارژ، کیف پول به‌صورت خودکار ایجاد می‌شود.',
            ]) ?>
        <?php elseif ($history === []): ?>
            <?= component('empty', [
                'icon'  => '🧾',
                'title' => 'تراکنشی ثبت نشده است',
                'text'  => 'کیف پول ساخته شده اما هنوز شارژ یا برداشتی روی آن انجام نشده است.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr>
                        <th>زمان</th>
                        <th>نوع</th>
                        <th>مبلغ</th>
                        <th>موجودی پس از تراکنش</th>
                        <th>شرح</th>
                        <th>مرجع</th>
                        <th>ثبت‌کننده</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($history as $t): $credit = $t['type'] === 'CREDIT'; ?>
                        <tr>
                            <td class="mr-num text-xs"><?= jdate((string)$t['created_at'], 'Y/m/d H:i') ?></td>
                            <td>
                                <span class="bs <?= $credit ? 'success' : 'pending' ?>">
                                    <?= $credit ? 'شارژ' : 'برداشت' ?>
                                </span>
                            </td>
                            <td class="mr-num <?= $credit ? '' : 'text-danger' ?>">
                                <?= $credit ? '+' : '−' ?><?= money($t['amount'], false) ?>
                            </td>
                            <td class="mr-num"><?= money($t['balance_after'], false) ?></td>
                            <td class="text-xs"><?= e((string)($t['description'] ?? '—')) ?></td>
                            <td class="text-xs text-muted">
                                <?php if ($t['reference_type'] === null): ?>
                                    —
                                <?php else: ?>
                                    <?= e((string)$t['reference_type']) ?><?= $t['reference_id'] !== null ? ' #' . fa((int)$t['reference_id']) : '' ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs"><?= e(trim((string)($t['created_by_name'] ?? '')) ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canAdjust): ?>
<div class="mr-modal" id="walletAdjustModal" hidden>
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/wallet/adjust') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>">
            <div class="mr-card__head">
                <h2 class="mr-card__title">شارژ یا برداشت — <?= e($name) ?></h2>
                <button class="mr-iconbtn" type="button" data-modal-close="walletAdjustModal">✕</button>
            </div>
            <div class="mr-card__body">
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
