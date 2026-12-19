<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * بهای تمام‌شده هر خدمت.
 *
 * @var array $rows @var array $totals @var array $categories @var array $filters
 * @var array $sorts
 */
$query = [
    'search'   => $filters['search'],
    'category' => $filters['category_id'],
    'sort'     => $filters['sort'],
    'dir'      => $filters['dir'],
    'below'    => $filters['below'] ? 1 : null,
];
/** Column header that toggles sort direction on the active column. */
$sortLink = static function (string $key, string $label) use ($query, $filters): string {
    $q        = $query;
    $isActive = $filters['sort'] === $key;
    $q['sort'] = $key;
    $q['dir']  = $isActive && $filters['dir'] === 'DESC' ? 'ASC' : 'DESC';
    $href = url('/admin/cost') . '?' . http_build_query(array_filter($q, static fn ($v) => $v !== null && $v !== ''));
    $mark = $isActive ? ($filters['dir'] === 'DESC' ? ' ▼' : ' ▲') : '';
    return '<a href="' . e($href) . '">' . e($label) . e($mark) . '</a>';
};
$exportUrl = url('/admin/cost/export') . '?' . http_build_query(array_filter($query, static fn ($v) => $v !== null && $v !== ''));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / فروش و مالی</div>
        <h1>بهای تمام‌شده</h1>
        <p>قیمت فروش در برابر بهای مواد مصرفی هر خدمت</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a class="mr-btn mr-btn--ghost" href="<?= e($exportUrl) ?>">خروجی CSV</a>
        <a class="mr-btn mr-btn--primary" href="<?= url('/admin/services') ?>">مدیریت خدمات</a>
    </div>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'خدمات بررسی‌شده', 'icon' => '💇', 'tone' => 'info',
        'value' => fa((int)$totals['services']), 'hint' => fa((int)$totals['no_recipe']) . ' مورد بدون رسپی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مجموع قیمت فروش', 'icon' => '🏷', 'tone' => 'primary',
        'value' => money($totals['price'], false), 'hint' => 'تومان — جمع لیست قیمت',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مجموع بهای مؤثر', 'icon' => '🧪', 'tone' => 'warning',
        'value' => money($totals['cost'], false), 'hint' => 'تومان — مواد مصرفی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'حاشیه سود ناخالص', 'icon' => '📈', 'tone' => 'success',
        'value' => fa($totals['margin_pct']) . '٪', 'hint' => money($totals['margin'], false) . ' تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'زیر بهای تمام‌شده', 'icon' => '🚨', 'tone' => 'danger',
        'value' => fa((int)$totals['below_cost']), 'hint' => 'خدمت با حاشیه صفر یا منفی',
    ]) ?>
</section>

<form class="mr-card mb-4" method="get" action="<?= url('/admin/cost') ?>">
    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
    <input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
    <div class="mr-card__body grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="mr-field mb-0 col-span-2">
            <label class="mr-label" for="search">جستجوی خدمت</label>
            <input class="mr-input" id="search" name="search" maxlength="80"
                   placeholder="نام خدمت" value="<?= e($filters['search']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="category">دسته خدمت</label>
            <select class="mr-select" id="category" name="category">
                <option value="">همه دسته‌ها</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($filters['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <label class="flex items-center gap-2 mb-2">
                <input type="checkbox" name="below" value="1" <?= $filters['below'] ? 'checked' : '' ?>>
                <span class="text-sm">فقط زیر بهای تمام‌شده</span>
            </label>
        </div>
        <div class="flex items-end gap-2">
            <button class="mr-btn mr-btn--primary flex-1" type="submit">اعمال فیلتر</button>
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/cost') ?>">حذف</a>
        </div>
    </div>
</form>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">تفکیک بهای هر خدمت</h2>
        <span class="text-xs text-muted">
            بهای مواد از رسپی خدمت (مقدار × قیمت خرید کالا) محاسبه می‌شود؛ در نبود رسپی، بهای ثبت‌شده خدمت ملاک است.
        </span>
    </div>
    <div class="mr-card__body">
        <?php if ($rows === []): ?>
            <?= component('empty', [
                'icon'  => '🧪',
                'title' => 'خدمتی با این فیلترها یافت نشد',
                'text'  => 'فیلترها را تغییر دهید یا ابتدا خدمات سالن را تعریف کنید.',
                'actionHref' => '/admin/services', 'actionLabel' => 'مدیریت خدمات',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr>
                        <th><?= $sortLink('name', 'خدمت') ?></th>
                        <th><?= $sortLink('category', 'دسته') ?></th>
                        <th><?= $sortLink('price', 'قیمت فروش') ?></th>
                        <th>بهای مواد (رسپی)</th>
                        <th>بهای ثبت‌شده</th>
                        <th><?= $sortLink('cost', 'بهای مؤثر') ?></th>
                        <th><?= $sortLink('margin', 'حاشیه سود') ?></th>
                        <th><?= $sortLink('margin_pct', 'حاشیه (٪)') ?></th>
                        <th>میانگین واقعی</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r):
                        $belowCost = (float)$r['margin'] <= 0;
                        $noRecipe  = (int)$r['recipe_count'] === 0;
                    ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/cost/' . (int)$r['id']) ?>"><?= e((string)$r['name']) ?></a>
                                <?php if ($belowCost): ?>
                                    <span class="bs danger">زیر بها</span>
                                <?php endif; ?>
                                <?php if ($noRecipe): ?>
                                    <span class="bs inactive">بدون رسپی</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs"><?= e((string)$r['category_name']) ?></td>
                            <td class="mr-num"><?= money($r['price'], false) ?></td>
                            <td class="mr-num text-xs">
                                <?= $noRecipe ? '<span class="text-muted">—</span>' : money($r['material_cost'], false) ?>
                            </td>
                            <td class="mr-num text-xs"><?= money($r['listed_cost'], false) ?></td>
                            <td class="mr-num"><?= money($r['effective_cost'], false) ?></td>
                            <td class="mr-num <?= $belowCost ? 'text-danger font-bold' : '' ?>">
                                <?= money($r['margin'], false) ?>
                            </td>
                            <td class="mr-num <?= $belowCost ? 'text-danger font-bold' : '' ?>">
                                <?= fa((float)$r['margin_pct']) ?>٪
                            </td>
                            <td class="mr-num text-xs">
                                <?php if ((int)$r['observed_samples'] > 0): ?>
                                    <?= money($r['observed_cost'], false) ?>
                                    <div class="text-muted"><?= fa((int)$r['observed_samples']) ?> نمونه</div>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="mr-table__actions">
                                <a class="mr-btn mr-btn--ghost mr-btn--sm" href="<?= url('/admin/cost/' . (int)$r['id']) ?>">رسپی</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
