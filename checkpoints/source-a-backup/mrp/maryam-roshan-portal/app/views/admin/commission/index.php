<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * پورسانت پرسنل در یک دوره (YYYY-MM).
 *
 * @var string $period @var array $periods @var array $rows @var array $totals
 * @var array $rules @var array $branches @var int|null $branchId
 * @var bool  $canSettle @var bool $canChooseBranch
 */
$scopes = ['GLOBAL' => 'سراسری', 'SERVICE' => 'خدمت', 'STAFF' => 'پرسنل', 'BRANCH' => 'شعبه', 'CATEGORY' => 'دسته خدمت'];
$calcs  = ['PERCENT' => 'درصدی', 'FIXED' => 'مبلغ ثابت', 'TIERED' => 'پلکانی'];
$exportUrl = url('/admin/commission/export') . '?' . http_build_query(array_filter([
    'period' => $period, 'branch' => $branchId,
], static fn ($v) => $v !== null && $v !== ''));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / فروش و مالی</div>
        <h1>پورسانت</h1>
        <p>
            دوره <span class="mr-num" dir="ltr"><?= fa($period) ?></span>
            (<?= jdate($period . '-01', 'F Y') ?>) —
            <span class="mr-num"><?= fa((int)$totals['staff_count']) ?></span> پرسنل دارای پورسانت
        </p>
    </div>
    <a class="mr-btn mr-btn--ghost" href="<?= e($exportUrl) ?>">خروجی CSV</a>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'پورسانت دوره', 'icon' => '💸', 'tone' => 'primary',
        'value' => money($totals['commission'], false), 'hint' => 'تومان — بدون ردیف‌های لغوشده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'فروش مبنای پورسانت', 'icon' => '🧾', 'tone' => 'info',
        'value' => money($totals['sales'], false), 'hint' => fa((int)$totals['items']) . ' ردیف',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تسویه‌شده', 'icon' => '✅', 'tone' => 'success',
        'value' => money($totals['paid'], false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تسویه‌نشده', 'icon' => '⏳', 'tone' => 'warning',
        'value' => money($totals['unsettled'], false), 'hint' => 'در انتظار پرداخت',
    ]) ?>
    <?= component('kpi', [
        'label' => 'نرخ مؤثر', 'icon' => '📊', 'tone' => 'info',
        'value' => fa((float)$totals['sales'] > 0 ? round((float)$totals['commission'] / (float)$totals['sales'] * 100, 2) : 0) . '٪',
        'hint'  => 'پورسانت به فروش',
    ]) ?>
</section>

<form class="mr-card mb-4" method="get" action="<?= url('/admin/commission') ?>">
    <div class="mr-card__body grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="mr-field mb-0">
            <label class="mr-label" for="period">دوره (سال-ماه میلادی)</label>
            <input class="mr-input mr-num" id="period" name="period" type="month" dir="ltr" value="<?= e($period) ?>">
        </div>
        <?php if ($periods !== []): ?>
            <div class="mr-field mb-0">
                <label class="mr-label" for="period_pick">دوره‌های دارای داده</label>
                <select class="mr-select mr-num" id="period_pick" dir="ltr"
                        onchange="document.getElementById('period').value = this.value; this.form.submit();">
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= e($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= fa($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <?php if ($canChooseBranch): ?>
            <div class="mr-field mb-0">
                <label class="mr-label" for="branch">شعبه</label>
                <select class="mr-select" id="branch" name="branch">
                    <option value="">همه شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="flex items-end gap-2">
            <button class="mr-btn mr-btn--primary flex-1" type="submit">نمایش دوره</button>
        </div>
    </div>
</form>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">پورسانت به تفکیک پرسنل</h2>
        <span class="text-xs text-muted">مبالغ همان‌طور که هنگام صدور فاکتور محاسبه و ذخیره شده‌اند</span>
    </div>
    <div class="mr-card__body">
        <?php
        $withData = array_filter($rows, static fn (array $r): bool => (int)$r['items'] > 0);
        ?>
        <?php if ($withData === []): ?>
            <?= component('empty', [
                'icon'  => '💸',
                'title' => 'در این دوره پورسانتی ثبت نشده است',
                'text'  => 'پورسانت هنگام صدور فاکتور محاسبه و ذخیره می‌شود؛ دوره دیگری را انتخاب کنید.',
                'actionHref' => '/admin/invoices', 'actionLabel' => 'فاکتورها',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr>
                        <th>پرسنل</th>
                        <th>کد</th>
                        <th>شعبه</th>
                        <th>ردیف</th>
                        <th>فروش مبنا</th>
                        <th>پورسانت</th>
                        <th>نرخ مؤثر</th>
                        <th>تسویه‌شده</th>
                        <th>تسویه‌نشده</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($withData as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/commission/' . (int)$r['id'] . '?period=' . urlencode($period)) ?>">
                                    <?= e(trim((string)$r['first_name'] . ' ' . (string)$r['last_name'])) ?>
                                </a>
                            </td>
                            <td class="mr-num text-xs" dir="ltr"><?= e((string)$r['code']) ?></td>
                            <td class="text-xs"><?= e((string)($r['branch_name'] ?? '—')) ?></td>
                            <td class="mr-num text-xs"><?= fa((int)$r['items']) ?></td>
                            <td class="mr-num"><?= money($r['sales'], false) ?></td>
                            <td class="mr-num font-bold"><?= money($r['commission'], false) ?></td>
                            <td class="mr-num text-xs"><?= fa($r['rate']) ?>٪</td>
                            <td class="mr-num"><?= money($r['paid'], false) ?></td>
                            <td class="mr-num <?= $r['unsettled'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                <?= money($r['unsettled'], false) ?>
                            </td>
                            <td>
                                <span class="bs <?= $r['settled'] ? 'paid' : 'pending' ?>">
                                    <?= $r['settled'] ? 'تسویه شده' : 'در انتظار تسویه' ?>
                                </span>
                            </td>
                            <td class="mr-table__actions">
                                <?php if ($canSettle && $r['unsettled'] > 0): ?>
                                    <form method="post" action="<?= url('/admin/commission/settle') ?>"
                                          onsubmit="return confirm('پورسانت این دوره برای این پرسنل تسویه شود؟');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="staff_id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="period" value="<?= e($period) ?>">
                                        <button class="mr-btn mr-btn--soft mr-btn--sm" type="submit">تسویه دوره</button>
                                    </form>
                                <?php else: ?>
                                    <a class="mr-btn mr-btn--ghost mr-btn--sm"
                                       href="<?= url('/admin/commission/' . (int)$r['id'] . '?period=' . urlencode($period)) ?>">جزئیات</a>
                                <?php endif; ?>
                            </td>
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
        <h2 class="mr-card__title">قواعد فعال پورسانت</h2>
        <span class="text-xs text-muted">اولویت کمتر = زودتر اعمال می‌شود</span>
    </div>
    <div class="mr-card__body">
        <?php if ($rules === []): ?>
            <?= component('empty', [
                'icon'  => '📐',
                'title' => 'قاعده پورسانتی تعریف نشده است',
                'text'  => 'در نبود قاعده، درصد پیش‌فرض خدمت و سپس درصد پیش‌فرض پرسنل ملاک است.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr><th>نام قاعده</th><th>دامنه</th><th>نوع محاسبه</th><th>مقدار</th><th>اولویت</th><th>اعتبار</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rules as $rule): ?>
                        <tr>
                            <td><?= e((string)$rule['name']) ?></td>
                            <td class="text-xs"><?= e($scopes[$rule['scope']] ?? (string)$rule['scope']) ?></td>
                            <td class="text-xs"><?= e($calcs[$rule['calc_type']] ?? (string)$rule['calc_type']) ?></td>
                            <td class="mr-num">
                                <?= $rule['calc_type'] === 'FIXED'
                                    ? money($rule['value'], false)
                                    : fa((float)$rule['value']) . '٪' ?>
                            </td>
                            <td class="mr-num text-xs"><?= fa((int)$rule['priority']) ?></td>
                            <td class="text-xs mr-num">
                                <?= $rule['valid_from'] !== null ? jdate((string)$rule['valid_from']) : '—' ?>
                                تا
                                <?= $rule['valid_to'] !== null ? jdate((string)$rule['valid_to']) : '—' ?>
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
