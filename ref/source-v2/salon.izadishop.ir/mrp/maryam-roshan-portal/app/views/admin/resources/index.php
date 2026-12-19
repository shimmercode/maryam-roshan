<?php
use App\Core\View;

View::extend('admin');

/**
 * منابع و ظرفیت — list + create.
 *
 * @var array $resources @var array $branches @var int|null $branchId
 * @var array $types @var array $statuses @var float $occupancy @var bool $canChooseBranch
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/live-board.css') ?>">
<?php
View::endSection();

View::section('content');

$busy = 0;
$free = 0;
foreach ($resources as $r) {
    if ($r['status'] !== 'ACTIVE') {
        continue;
    }
    ((int)$r['busy_now'] > 0) ? $busy++ : $free++;
}
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / عملیات</div>
        <h1>منابع و ظرفیت</h1>
        <p>صندلی‌ها، اتاق‌ها و دستگاه‌های سالن — همان‌هایی که تخته وضعیت زنده نمایش می‌دهد</p>
    </div>
    <div class="flex gap-2 flex-wrap items-center">
        <?php if ($canChooseBranch && $branches !== []): ?>
            <form method="get" action="<?= url('/admin/resources') ?>">
                <select class="mr-select" name="branch" onchange="this.form.submit()">
                    <option value="">همه شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
        <a class="mr-btn mr-btn--primary" href="<?= url('/admin/live') ?>">تخته وضعیت زنده</a>
    </div>
</div>

<section class="kg">
    <?= component('kpi', ['label' => 'کل منابع', 'icon' => '🧩', 'value' => fa(count($resources))]) ?>
    <?= component('kpi', ['label' => 'آزاد در این لحظه', 'icon' => '🪑', 'tone' => 'success', 'value' => fa($free)]) ?>
    <?= component('kpi', ['label' => 'مشغول در این لحظه', 'icon' => '💈', 'tone' => 'info', 'value' => fa($busy)]) ?>
    <?= component('kpi', ['label' => 'ضریب اشغال امروز', 'icon' => '📊', 'tone' => 'primary', 'value' => fa($occupancy) . '٪']) ?>
</section>

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="mr-card col-span-2">
        <div class="mr-card__head"><h2 class="mr-card__title">فهرست منابع</h2></div>
        <?php if ($resources === []): ?>
            <?= component('empty', [
                'icon' => '🪑', 'title' => 'هنوز منبعی ثبت نشده است',
                'text' => 'با فرم کنار همین صفحه اولین صندلی یا اتاق را اضافه کنید.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead><tr>
                        <th>نام</th><th>نوع</th><th>شعبه</th><th>ظرفیت</th>
                        <th>وضعیت</th><th>اکنون</th><th>امروز</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($resources as $r): ?>
                        <tr>
                            <td class="font-medium"><?= e($r['name']) ?></td>
                            <td class="text-sm text-muted"><?= e($types[$r['type']] ?? $r['type']) ?></td>
                            <td class="text-sm text-muted"><?= e($r['branch_name']) ?></td>
                            <td class="mr-num"><?= fa($r['capacity']) ?></td>
                            <td>
                                <span class="bs <?= $r['status'] === 'ACTIVE' ? 'active' : 'inactive' ?>">
                                    <?= e($statuses[$r['status']] ?? $r['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($r['status'] !== 'ACTIVE'): ?>
                                    <span class="lb-chip lb-chip--offline">خارج از سرویس</span>
                                <?php elseif ((int)$r['busy_now'] > 0): ?>
                                    <span class="lb-chip lb-chip--busy">مشغول</span>
                                <?php else: ?>
                                    <span class="lb-chip lb-chip--free">آزاد</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-sm text-muted mr-num">
                                <?= fa($r['today_count']) ?> نوبت · <?= fa($r['today_minutes']) ?> دقیقه
                            </td>
                            <td><a class="mr-btn mr-btn--ghost mr-btn--sm" href="<?= url('/admin/resources/' . $r['id']) ?>">جزئیات</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if (can('settings.manage')): ?>
    <form class="mr-card" method="post" action="<?= url('/admin/resources') ?>">
        <?= csrf_field() ?>
        <div class="mr-card__head"><h2 class="mr-card__title">افزودن منبع</h2></div>
        <div class="mr-card__body">
            <div class="mr-field">
                <label class="mr-label" for="name">نام</label>
                <input class="mr-input" id="name" name="name" required placeholder="مثلاً صندلی ۱">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="type">نوع</label>
                <select class="mr-select" id="type" name="type">
                    <?php foreach ($types as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($canChooseBranch): ?>
                <div class="mr-field">
                    <label class="mr-label" for="branch_id">شعبه</label>
                    <select class="mr-select" id="branch_id" name="branch_id" required>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>>
                                <?= e($b['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="mr-field">
                <label class="mr-label" for="capacity">ظرفیت هم‌زمان</label>
                <input class="mr-input mr-num" id="capacity" name="capacity" type="number" min="1" max="255" value="1" dir="ltr">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="status">وضعیت</label>
                <select class="mr-select" id="status" name="status">
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="mr-btn mr-btn--primary mr-btn--block" type="submit">ثبت منبع</button>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php
View::endSection();
