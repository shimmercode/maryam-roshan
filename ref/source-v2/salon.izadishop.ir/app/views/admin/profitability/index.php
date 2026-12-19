<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * صورت سودآوری دوره.
 *
 * @var array $filters @var array $summary @var array $byCategory @var array $byBranch
 * @var array $daily @var array $topServices @var array $stored @var array $branches
 * @var bool  $canChooseBranch
 */
$revenue = (float)$summary['revenue'];
$share   = static fn (float $v): string => $revenue > 0 ? fa(round($v / $revenue * 100, 1)) . '٪' : '—';
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / فروش و مالی</div>
        <h1>سودآوری</h1>
        <p>
            از <?= jdate($filters['from'], 'j F Y') ?> تا <?= jdate($filters['to'], 'j F Y') ?> —
            <span class="mr-num"><?= fa((int)$summary['invoices_count']) ?></span> فاکتور
        </p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/cost') ?>">بهای تمام‌شده</a>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/commission') ?>">پورسانت</a>
    </div>
</div>

<form class="mr-card mb-4" method="get" action="<?= url('/admin/profitability') ?>">
    <div class="mr-card__body grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="mr-field mb-0">
            <label class="mr-label" for="from">از تاریخ</label>
            <input class="mr-input mr-num" id="from" name="from" type="date" dir="ltr" value="<?= e($filters['from']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="to">تا تاریخ</label>
            <input class="mr-input mr-num" id="to" name="to" type="date" dir="ltr" value="<?= e($filters['to']) ?>">
        </div>
        <?php if ($canChooseBranch): ?>
            <div class="mr-field mb-0">
                <label class="mr-label" for="branch">شعبه</label>
                <select class="mr-select" id="branch" name="branch">
                    <option value="">همه شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="flex items-end gap-2">
            <button class="mr-btn mr-btn--primary flex-1" type="submit">اعمال بازه</button>
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/profitability') ?>">۳۰ روز اخیر</a>
        </div>
    </div>
</form>

<section class="kg">
    <?= component('kpi', [
        'label' => 'درآمد دوره', 'icon' => '💰', 'tone' => 'primary',
        'value' => money($revenue, false), 'hint' => 'تومان — جمع فاکتورهای غیرلغو',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بهای مواد', 'icon' => '🧪', 'tone' => 'warning',
        'value' => money($summary['material_cost'], false), 'hint' => $share((float)$summary['material_cost']) . ' از درآمد',
    ]) ?>
    <?= component('kpi', [
        'label' => 'پورسانت پرسنل', 'icon' => '💸', 'tone' => 'info',
        'value' => money($summary['commission_cost'], false), 'hint' => $share((float)$summary['commission_cost']) . ' از درآمد',
    ]) ?>
    <?= component('kpi', [
        'label' => 'سهم مشارکت خالص', 'icon' => '📈', 'tone' => (float)$summary['net'] >= 0 ? 'success' : 'danger',
        'value' => money($summary['net'], false), 'hint' => fa($summary['net_pct']) . '٪ از درآمد',
    ]) ?>
    <?= component('kpi', [
        'label' => 'میانگین فاکتور', 'icon' => '🧾', 'tone' => 'info',
        'value' => money($summary['avg_ticket'], false), 'hint' => fa((int)$summary['invoices_count']) . ' فاکتور',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مانده دریافت‌نشده', 'icon' => '⏳', 'tone' => 'danger',
        'value' => money($summary['outstanding'], false), 'hint' => 'تومان',
    ]) ?>
</section>

<div class="mr-alert mr-alert--info mb-4">
    این صورت، «سهم مشارکت» است: درآمد منهای بهای مواد و پورسانت. هزینه‌های ثابت سالن
    (اجاره، حقوق پایه، انرژی) در این پایگاه‌داده ثبت نمی‌شوند و عمداً در این محاسبه لحاظ نشده‌اند.
</div>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">روند روزانه</h2>
        <span class="text-xs text-muted">درآمد در برابر سهم مشارکت خالص</span>
    </div>
    <div class="mr-card__body" id="profitChartHost" style="min-height:280px">
        <?php if ($daily === []): ?>
            <?= component('empty', [
                'icon'  => '📉',
                'title' => 'در این بازه فاکتوری ثبت نشده است',
                'text'  => 'بازه تاریخ را تغییر دهید یا اولین فروش را از صندوق ثبت کنید.',
                'actionHref' => '/admin/pos', 'actionLabel' => 'صندوق فروش',
            ]) ?>
        <?php else: ?>
            <canvas id="profitChart" height="110" aria-label="نمودار سودآوری روزانه"></canvas>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">تفکیک بر اساس دسته خدمت</h2>
        <span class="text-xs text-muted">سود ناخالص = درآمد ردیف منهای بهای مواد</span>
    </div>
    <div class="mr-card__body">
        <?php if ($byCategory === []): ?>
            <?= component('empty', ['icon' => '🗂', 'title' => 'ردیف فاکتوری در این بازه ثبت نشده است']) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr><th>دسته</th><th>ردیف</th><th>درآمد</th><th>سهم از درآمد</th><th>بهای مواد</th><th>سود ناخالص</th><th>حاشیه</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($byCategory as $c):
                        $rev = (float)$c['revenue'];
                        $pct = $rev > 0 ? round((float)$c['gross'] / $rev * 100, 1) : 0.0;
                    ?>
                        <tr>
                            <td><?= e((string)$c['category_name']) ?></td>
                            <td class="mr-num text-xs"><?= fa((int)$c['lines_count']) ?></td>
                            <td class="mr-num"><?= money($rev, false) ?></td>
                            <td class="mr-num text-xs"><?= $share($rev) ?></td>
                            <td class="mr-num text-xs"><?= money($c['material_cost'], false) ?></td>
                            <td class="mr-num font-bold <?= (float)$c['gross'] < 0 ? 'text-danger' : '' ?>">
                                <?= money($c['gross'], false) ?>
                            </td>
                            <td class="mr-num text-xs <?= $pct <= 0 ? 'text-danger' : '' ?>"><?= fa($pct) ?>٪</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">تفکیک بر اساس شعبه</h2>
        <span class="text-xs text-muted">شامل پورسانت همان شعبه</span>
    </div>
    <div class="mr-card__body">
        <?php if ($byBranch === []): ?>
            <?= component('empty', ['icon' => '🏬', 'title' => 'فاکتوری برای هیچ شعبه‌ای در این بازه ثبت نشده است']) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr><th>شعبه</th><th>فاکتور</th><th>درآمد</th><th>بهای مواد</th><th>پورسانت</th><th>سهم مشارکت</th><th>حاشیه</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($byBranch as $b):
                        $rev = (float)$b['revenue'];
                        $net = $rev - (float)$b['material_cost'] - (float)$b['commission_cost'];
                        $pct = $rev > 0 ? round($net / $rev * 100, 1) : 0.0;
                    ?>
                        <tr>
                            <td><?= e((string)$b['branch_name']) ?></td>
                            <td class="mr-num text-xs"><?= fa((int)$b['invoices_count']) ?></td>
                            <td class="mr-num"><?= money($rev, false) ?></td>
                            <td class="mr-num text-xs"><?= money($b['material_cost'], false) ?></td>
                            <td class="mr-num text-xs"><?= money($b['commission_cost'], false) ?></td>
                            <td class="mr-num font-bold <?= $net < 0 ? 'text-danger' : '' ?>"><?= money($net, false) ?></td>
                            <td class="mr-num text-xs <?= $pct <= 0 ? 'text-danger' : '' ?>"><?= fa($pct) ?>٪</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">پرسودترین خدمات دوره</h2>
        <span class="text-xs text-muted">بر اساس سود ناخالص</span>
    </div>
    <div class="mr-card__body">
        <?php if ($topServices === []): ?>
            <?= component('empty', ['icon' => '💇', 'title' => 'در این بازه خدمتی فروخته نشده است']) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead><tr><th>خدمت</th><th>تعداد</th><th>درآمد</th><th>بهای مواد</th><th>سود ناخالص</th></tr></thead>
                    <tbody>
                    <?php foreach ($topServices as $s): ?>
                        <tr>
                            <td><a href="<?= url('/admin/cost/' . (int)$s['id']) ?>"><?= e((string)$s['name']) ?></a></td>
                            <td class="mr-num text-xs"><?= fa((float)$s['qty']) ?></td>
                            <td class="mr-num"><?= money($s['revenue'], false) ?></td>
                            <td class="mr-num text-xs"><?= money($s['material_cost'], false) ?></td>
                            <td class="mr-num font-bold <?= (float)$s['gross'] < 0 ? 'text-danger' : '' ?>">
                                <?= money($s['gross'], false) ?>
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
        <h2 class="mr-card__title">شاخص‌های روزانه ثبت‌شده</h2>
        <span class="text-xs text-muted">آنچه محاسبه شبانه در جدول شاخص‌های روزانه ذخیره کرده است</span>
    </div>
    <div class="mr-card__body">
        <?php if ((int)$stored['days'] === 0): ?>
            <?= component('empty', [
                'icon'  => '🗓',
                'title' => 'برای این بازه شاخص روزانه‌ای ذخیره نشده است',
                'text'  => 'اعداد بالا مستقیماً از فاکتورها محاسبه شده‌اند و به این جدول وابسته نیستند.',
            ]) ?>
        <?php else: ?>
            <div class="kg" style="margin-bottom:0">
                <?= component('kpi', [
                    'label' => 'روزهای ثبت‌شده', 'icon' => '🗓', 'tone' => 'info',
                    'value' => fa((int)$stored['days']), 'hint' => 'رکورد در بازه',
                ]) ?>
                <?= component('kpi', [
                    'label' => 'درآمد ثبت‌شده', 'icon' => '💰', 'tone' => 'primary',
                    'value' => money($stored['revenue'], false), 'hint' => 'طبق شاخص روزانه',
                ]) ?>
                <?= component('kpi', [
                    'label' => 'فاکتور ثبت‌شده', 'icon' => '🧾', 'tone' => 'info',
                    'value' => fa((int)$stored['invoices_count']), 'hint' => 'طبق شاخص روزانه',
                ]) ?>
                <?= component('kpi', [
                    'label' => 'مشتری جدید', 'icon' => '🌟', 'tone' => 'success',
                    'value' => fa((int)$stored['new_customers']), 'hint' => 'در بازه',
                ]) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();

if ($daily !== []):
View::section('scripts'); ?>
<script src="<?= asset('vendor/chart/chart.umd.min.js') ?>"></script>
<script type="module">
import { toFa, showError } from '<?= asset('js/core.js') ?>';

const host   = document.getElementById('profitChartHost');
const series = <?= json_encode($daily, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

try {
    const ctx = document.getElementById('profitChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: series.map((r) => toFa(r.label)),
                datasets: [
                    { label: 'درآمد (تومان)', data: series.map((r) => Number(r.revenue)),
                      borderColor: '#384381', backgroundColor: 'rgba(56,67,129,.12)',
                      fill: true, tension: .35, borderWidth: 2, pointRadius: 0 },
                    { label: 'سهم مشارکت خالص', data: series.map((r) => Number(r.net)),
                      borderColor: '#2e9e6b', backgroundColor: 'rgba(46,158,107,.12)',
                      fill: true, tension: .35, borderWidth: 2, pointRadius: 0 },
                    { label: 'بهای مواد', data: series.map((r) => Number(r.material_cost)),
                      borderColor: '#e0a43a', borderDash: [5, 4], tension: .35, borderWidth: 2, pointRadius: 0 },
                    { label: 'پورسانت', data: series.map((r) => Number(r.commission_cost)),
                      borderColor: '#4690bf', borderDash: [2, 3], tension: .35, borderWidth: 2, pointRadius: 0 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { labels: { font: { family: 'Vazirmatn' } } } },
                scales: {
                    x: { ticks: { font: { family: 'Vazirmatn' }, maxTicksLimit: 12 }, grid: { display: false } },
                    y: { position: 'right', ticks: { font: { family: 'Vazirmatn' },
                         callback: (v) => toFa(v.toLocaleString('en-US')) } },
                },
            },
        });
    }
} catch (e) {
    showError(host, e.message);
}
</script>
<?php View::endSection();
endif;
