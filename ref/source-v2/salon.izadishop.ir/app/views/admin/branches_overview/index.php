<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $rows @var array $totals @var int $days @var array $ranges
 * @var string $from @var string $to
 */
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise</div>
        <h1>نمای چندشعبه</h1>
        <p>
            مقایسهٔ شعب در بازهٔ <?= jdate($from) ?> تا <?= jdate($to) ?> —
            اشغال از نسبت دقایق رزروشده به ظرفیت واقعی هر شعبه محاسبه می‌شود
        </p>
    </div>
    <form method="get" action="<?= url('/admin/branches-overview') ?>" class="flex gap-2 items-center">
        <select class="mr-select" name="days" onchange="this.form.submit()">
            <?php foreach ($ranges as $k => $label): ?>
                <option value="<?= (int)$k ?>" <?= $days === (int)$k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></noscript>
    </form>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'شعب', 'icon' => '🏢', 'tone' => 'primary',
        'value' => fa((int)$totals['branches']),
        'hint'  => fa((int)$totals['staff']) . ' پرسنل در مجموع',
    ]) ?>
    <?= component('kpi', [
        'label' => 'نوبت‌های بازه', 'icon' => '📅', 'tone' => 'primary',
        'value' => fa((int)$totals['appointments']),
    ]) ?>
    <?= component('kpi', [
        'label' => 'درآمد بازه', 'icon' => '💰', 'tone' => 'success',
        'value' => money($totals['revenue'], false),
        'hint'  => fa((int)$totals['customers']) . ' مشتری فاکتوردار',
    ]) ?>
    <?= component('kpi', [
        'label' => 'میانگین اشغال', 'icon' => '📊', 'tone' => 'warning',
        'value' => fa($totals['occupancy']) . '٪',
    ]) ?>
    <?= component('kpi', [
        'label' => 'ارزش انبار', 'icon' => '📦', 'tone' => 'info',
        'value' => money($totals['inventory'], false),
    ]) ?>
</section>

<?php if ($rows === []): ?>
    <?= component('empty', ['icon' => '🏢', 'title' => 'شعبه‌ای ثبت نشده', 'actionHref' => '/admin/settings/branches', 'actionLabel' => 'مدیریت شعب']) ?>
<?php else: ?>
    <div class="mr-card mb-4">
        <div class="mr-card__head">
            <h2 class="mr-card__title">نمودار مقایسهٔ شعب</h2>
            <span class="text-xs text-muted">درآمد، نوبت و اشغال در همین بازه</span>
        </div>
        <div class="mr-card__body" id="branchChartHost" style="min-height:300px">
            <canvas id="branchChart" height="120" aria-label="نمودار مقایسهٔ شعب"></canvas>
        </div>
    </div>

    <div class="mr-card">
        <div class="mr-card__head">
            <h2 class="mr-card__title">جدول مقایسه</h2>
            <span class="text-xs text-muted"><?= fa(count($rows)) ?> شعبه</span>
        </div>
        <div class="mr-card__body">
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>شعبه</th>
                        <th>پرسنل</th>
                        <th>نوبت‌ها</th>
                        <th>لغو</th>
                        <th>درآمد</th>
                        <th>میانگین فاکتور</th>
                        <th>اشغال</th>
                        <th>ارزش انبار</th>
                        <th>وضعیت</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $b): ?>
                        <tr>
                            <td>
                                <strong><?= e($b['name']) ?></strong>
                                <div class="text-xs text-muted">
                                    <?= e($b['city'] ?? '') ?>
                                    <?= $b['manager_name'] !== null ? ' · مدیر: ' . e($b['manager_name']) : '' ?>
                                </div>
                                <div class="text-xs text-muted mr-num">
                                    <?= fa(substr((string)$b['opening_time'], 0, 5)) ?>–<?= fa(substr((string)$b['closing_time'], 0, 5)) ?>
                                    · <?= fa((int)$b['open_minutes']) ?> دقیقه در روز
                                </div>
                            </td>
                            <td class="mr-num">
                                <?= fa((int)$b['staff_count']) ?>
                                <div class="text-xs text-muted"><?= fa((int)$b['active_staff']) ?> فعال</div>
                            </td>
                            <td class="mr-num"><?= fa((int)$b['appointment_count']) ?></td>
                            <td class="mr-num text-xs"><?= fa((int)$b['cancelled_count']) ?></td>
                            <td class="mr-num"><?= money($b['revenue'], false) ?></td>
                            <td class="mr-num text-xs"><?= money($b['avg_ticket'], false) ?></td>
                            <td class="mr-num">
                                <?= fa((float)$b['occupancy']) ?>٪
                                <div class="text-xs text-muted"><?= fa((int)$b['booked_minutes']) ?> دقیقه رزرو</div>
                            </td>
                            <td class="mr-num">
                                <?= money($b['inventory_value'], false) ?>
                                <div class="text-xs text-muted"><?= fa((float)$b['inventory_units']) ?> واحد</div>
                            </td>
                            <td><?= component('status_badge', ['status' => (string)$b['status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php View::endSection();

if ($rows !== []):
View::section('scripts'); ?>
<script src="<?= asset('vendor/chart/chart.umd.min.js') ?>"></script>
<script type="module">
import { get, toFa, showError } from '<?= asset('js/core.js') ?>';

const host = document.getElementById('branchChartHost');
let chart = null;

async function load(days) {
    try {
        const data = await get('<?= url('/admin/branches-overview/chart') ?>', { days });
        const ctx = document.getElementById('branchChart');
        if (!ctx || typeof Chart === 'undefined') return;
        if (chart) chart.destroy();

        chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'درآمد (تومان)', data: data.revenue, backgroundColor: 'rgba(56,67,129,.75)',
                      borderRadius: 6, yAxisID: 'y' },
                    { label: 'تعداد نوبت', data: data.appointments, backgroundColor: 'rgba(70,144,191,.75)',
                      borderRadius: 6, yAxisID: 'y1' },
                    { label: 'اشغال (٪)', data: data.occupancy, type: 'line', borderColor: '#e0a43a',
                      borderWidth: 2, tension: .3, pointRadius: 3, yAxisID: 'y1' },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { labels: { font: { family: 'Vazirmatn' } } } },
                scales: {
                    x: { ticks: { font: { family: 'Vazirmatn' } }, grid: { display: false } },
                    y:  { position: 'right', ticks: { font: { family: 'Vazirmatn' }, callback: (v) => toFa(v.toLocaleString('en-US')) } },
                    y1: { position: 'left', grid: { display: false }, ticks: { font: { family: 'Vazirmatn' }, precision: 0 } },
                },
            },
        });
    } catch (e) {
        showError(host, e.message, () => load(days));
    }
}

load(<?= (int)$days ?>);
</script>
<?php View::endSection();
endif;
