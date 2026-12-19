<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * رسپی و بهای تمام‌شده یک خدمت.
 *
 * @var array $service @var array $items @var array $observed
 * @var float $material @var float $effective @var float $margin @var float $marginPct
 */
$price    = (float)$service['price'];
$noRecipe = $items === [];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            پنل مدیریت / <a href="<?= url('/admin/cost') ?>">بهای تمام‌شده</a>
        </div>
        <h1><?= e((string)$service['name']) ?></h1>
        <p>
            <?= e((string)$service['category_name']) ?> ·
            <span class="mr-num"><?= fa((int)$service['duration_minutes']) ?></span> دقیقه
        </p>
    </div>
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/services/' . (int)$service['id']) ?>">ویرایش خدمت</a>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'قیمت فروش', 'icon' => '🏷', 'tone' => 'primary',
        'value' => money($price, false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بهای مواد (رسپی)', 'icon' => '🧪', 'tone' => 'info',
        'value' => $noRecipe ? '—' : money($material, false),
        'hint'  => $noRecipe ? 'رسپی ثبت نشده است' : fa(count($items)) . ' قلم مصرفی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بهای مؤثر', 'icon' => '⚖️', 'tone' => 'warning',
        'value' => money($effective, false),
        'hint'  => $noRecipe ? 'از بهای ثبت‌شده خدمت' : 'از رسپی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'حاشیه سود', 'icon' => '📈', 'tone' => $margin > 0 ? 'success' : 'danger',
        'value' => money($margin, false), 'hint' => fa($marginPct) . '٪ از قیمت فروش',
    ]) ?>
</section>

<?php if ($margin <= 0): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        <strong>هشدار:</strong> قیمت فروش این خدمت برابر یا کمتر از بهای تمام‌شده آن است.
    </div>
<?php endif; ?>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">اقلام رسپی</h2>
        <span class="text-xs text-muted">مقدار مصرفی × قیمت خرید کالا</span>
    </div>
    <div class="mr-card__body">
        <?php if ($noRecipe): ?>
            <?= component('empty', [
                'icon'  => '📋',
                'title' => 'برای این خدمت رسپی ثبت نشده است',
                'text'  => 'بدون رسپی، بهای تمام‌شده از عدد دستی ثبت‌شده روی خدمت خوانده می‌شود.',
                'actionHref' => '/admin/services/' . (int)$service['id'], 'actionLabel' => 'ویرایش خدمت',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr><th>رسپی</th><th>کالا</th><th>کد کالا</th><th>مقدار</th><th>قیمت خرید</th><th>بهای ردیف</th><th>وضعیت</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="text-xs"><?= e((string)$it['recipe_name']) ?></td>
                            <td><?= e((string)$it['product_name']) ?></td>
                            <td class="mr-num text-xs" dir="ltr"><?= e((string)$it['sku']) ?></td>
                            <td class="mr-num"><?= fa((float)$it['quantity']) ?> <?= e((string)$it['unit']) ?></td>
                            <td class="mr-num text-xs"><?= money($it['purchase_price'], false) ?></td>
                            <td class="mr-num font-bold"><?= money($it['line_cost'], false) ?></td>
                            <td><?= component('status_badge', ['status' => $it['recipe_status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <th colspan="5">مجموع بهای مواد</th>
                        <th class="mr-num"><?= money($material, false) ?></th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">بهای واقعی محاسبه‌شده</h2>
        <span class="text-xs text-muted">ردیف‌های ثبت‌شده در جدول بهای خدمات</span>
    </div>
    <div class="mr-card__body">
        <?php if ($observed === []): ?>
            <?= component('empty', [
                'icon'  => '📊',
                'title' => 'هنوز بهای واقعی برای این خدمت محاسبه نشده است',
                'text'  => 'با صدور فاکتور و اجرای محاسبه بها، ردیف‌های واقعی اینجا نمایش داده می‌شوند.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr><th>زمان محاسبه</th><th>فاکتور</th><th>مواد</th><th>دستمزد</th><th>سربار</th><th>جمع</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($observed as $o): ?>
                        <tr>
                            <td class="mr-num text-xs"><?= jdate((string)$o['computed_at'], 'Y/m/d H:i') ?></td>
                            <td class="mr-num text-xs" dir="ltr"><?= e((string)($o['invoice_number'] ?? '—')) ?></td>
                            <td class="mr-num text-xs"><?= money($o['material_cost'], false) ?></td>
                            <td class="mr-num text-xs"><?= money($o['labor_cost'], false) ?></td>
                            <td class="mr-num text-xs"><?= money($o['overhead_cost'], false) ?></td>
                            <td class="mr-num font-bold"><?= money($o['total_cost'], false) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
