<?php
use App\Core\View;

View::extend('admin');
View::section('content');
/**
 * پیشخوان — structure, classes and charts are those of the client-approved
 * mockup (rDashboard / renderCharts). Every value comes from DashboardService.
 *
 * @var array $kpis @var array $todayList @var array $activities @var array $popular
 * @var array $newCustomers @var array $notifs @var string $period
 */
$periods = ['today' => 'امروز', 'week' => 'هفته', 'month' => 'ماه', 'year' => 'سال'];

$chg = static function (?float $c): string {
    if ($c === null) {
        return '';
    }
    $cls = $c >= 0 ? 'up' : 'dn';
    return '<span class="kch ' . $cls . '">' . ($c >= 0 ? '+' : '−') . fa(abs($c)) . '٪</span>';
};
$tiles = [
    ['ic' => 'bi-calendar-check', 'l' => 'رزروهای امروز', 'v' => fa($kpis['bookings']['value']), 'ch' => $chg($kpis['bookings']['change']), 'tp' => '', 'href' => '/admin/appointments'],
    ['ic' => 'bi-person-plus', 'l' => 'مشتریان جدید', 'v' => fa($kpis['new_customers']['value']), 'ch' => $chg($kpis['new_customers']['change']), 'tp' => 's', 'href' => '/admin/customers'],
    ['ic' => 'bi-cash-stack', 'l' => 'درآمد امروز', 'v' => money($kpis['revenue']['value'], false), 'sb' => 'تومان', 'ch' => $chg($kpis['revenue']['change']), 'tp' => 'a', 'href' => '/admin/invoices'],
    ['ic' => 'bi-check2-circle', 'l' => 'خدمات انجام‌شده', 'v' => fa($kpis['services_done']['value']), 'ch' => $chg($kpis['services_done']['change']), 'tp' => '', 'href' => '/admin/appointments'],
    ['ic' => 'bi-arrow-repeat', 'l' => 'نرخ بازگشت', 'v' => $kpis['return_rate']['value'] === null ? '—' : fa($kpis['return_rate']['value']) . '٪', 'sb' => '۹۰ روز اخیر', 'ch' => '', 'tp' => 's', 'href' => '/admin/reports'],
    ['ic' => 'bi-star-fill', 'l' => 'رضایت', 'v' => $kpis['satisfaction']['value'] === null ? '—' : fa($kpis['satisfaction']['value']) . '/۵',
        'sb' => $kpis['satisfaction']['count'] > 0 ? fa($kpis['satisfaction']['count']) . ' نظر در ۹۰ روز' : 'هنوز نظری ثبت نشده', 'ch' => '', 'tp' => 'w', 'href' => '/admin/reputation'],
];
$ini = static fn (string $name): string => mb_substr(trim($name), 0, 1);
?>
<div class="ph mr-page-head">
    <div>
        <h1 class="page-heading">داشبورد مدیریت</h1>
        <p class="page-subtitle">نمای کلی عملکرد — <?= jdate(date('Y-m-d'), 'j F Y') ?></p>
    </div>
    <div class="pa">
        <div class="dr" role="tablist" aria-label="بازه نمودارها" id="dashRange">
            <?php foreach ($periods as $key => $label): ?>
                <button type="button" class="db <?= $key === $period ? 'active' : '' ?>" data-period="<?= $key ?>"><?= $label ?></button>
            <?php endforeach; ?>
        </div>
        <a class="btn btn-p mr-btn mr-btn--primary" href="<?= url('/admin/appointments/create') ?>"><i class="bi bi-plus-lg"></i> رزرو جدید</a>
    </div>
</div>

<div class="kg">
    <?php foreach ($tiles as $k): ?>
        <a class="kc <?= $k['tp'] ?>" href="<?= url($k['href']) ?>">
            <div class="kt"><div class="ki"><i class="bi <?= $k['ic'] ?>"></i></div><?= $k['ch'] ?></div>
            <div>
                <div class="kl"><?= e($k['l']) ?></div>
                <div class="kv mr-num"><?= e($k['v']) ?></div>
                <?php if (!empty($k['sb'])): ?><div class="ks"><?= e($k['sb']) ?></div><?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<div class="cg">
    <div class="card sp2">
        <div class="ch"><h3><i class="bi bi-graph-up"></i> روند درآمد</h3><span class="ks mr-num" id="revTotal"></span></div>
        <div class="cc"><canvas id="ch1" aria-label="روند درآمد"></canvas></div>
    </div>
    <div class="card">
        <div class="ch"><h3><i class="bi bi-pie-chart"></i> توزیع خدمات</h3></div>
        <div class="cc"><canvas id="ch2" aria-label="توزیع خدمات"></canvas></div>
    </div>
</div>

<div class="cg">
    <div class="card">
        <div class="ch"><h3><i class="bi bi-bar-chart"></i> رزرو هفته</h3></div>
        <div class="cc"><canvas id="ch3" aria-label="رزرو هفته"></canvas></div>
    </div>
    <div class="card">
        <div class="ch"><h3><i class="bi bi-person-check"></i> عملکرد پرسنل</h3><span class="ks">فروش — تومان</span></div>
        <div class="cc"><canvas id="ch4" aria-label="عملکرد پرسنل"></canvas></div>
    </div>
    <div class="card">
        <div class="ch"><h3><i class="bi bi-building"></i> مقایسه شعب</h3><span class="ks">فروش — تومان</span></div>
        <div class="cc"><canvas id="ch5" aria-label="مقایسه شعب"></canvas></div>
    </div>
</div>

<div class="dg3">
    <div class="card">
        <div class="ch">
            <h3><i class="bi bi-calendar-check"></i> نوبت‌های امروز</h3>
            <a href="<?= url('/admin/appointments') ?>" class="link">همه <i class="bi bi-arrow-left"></i></a>
        </div>
        <?php if ($todayList === []): ?>
            <div class="dash-empty"><i class="bi bi-calendar2-x"></i><span>امروز نوبتی ثبت نشده است</span>
                <a class="link" href="<?= url('/admin/appointments/create') ?>">ثبت نوبت</a></div>
        <?php else: ?>
            <div class="tr"><table class="dt">
                <thead><tr><th>مشتری</th><th>خدمت</th><th>ساعت</th><th>وضعیت</th></tr></thead>
                <tbody>
                <?php foreach ($todayList as $a): ?>
                    <tr onclick="location.href='<?= url('/admin/appointments/' . $a['id']) ?>'" style="cursor:pointer">
                        <td><div class="cc2"><div class="cav"><?= e($ini((string)$a['customer_name'])) ?></div><span class="cn"><?= e($a['customer_name']) ?></span></div></td>
                        <td><?= e($a['services'] ?: '—') ?></td>
                        <td class="mr-num"><?= fa(substr((string)$a['start_time'], 0, 5)) ?></td>
                        <td><?= component('status_badge', ['status' => $a['status']]) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="ch"><h3><i class="bi bi-activity"></i> فعالیت‌ها</h3></div>
        <?php if ($activities === []): ?>
            <div class="dash-empty"><i class="bi bi-activity"></i><span>در دو هفته اخیر فعالیتی ثبت نشده</span></div>
        <?php else: ?>
            <div class="al">
                <?php foreach ($activities as $ev): ?>
                    <a class="ai" href="<?= url($ev['link']) ?>">
                        <div class="aic <?= e($ev['t']) ?>"><i class="bi <?= e($ev['ic']) ?>"></i></div>
                        <div class="aic2"><div class="ait"><?= e($ev['title']) ?></div><div class="atm"><?= e($ev['ago']) ?></div></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="ch"><h3><i class="bi bi-star"></i> خدمات محبوب</h3></div>
        <?php if ($popular === []): ?>
            <div class="dash-empty"><i class="bi bi-stars"></i><span>هنوز رزروی در این بازه نیست</span></div>
        <?php else: ?>
            <div class="pps">
                <?php foreach ($popular as $i => $s): ?>
                    <div class="ppi">
                        <div class="ppr"><?= fa($i + 1) ?></div>
                        <div style="flex:1"><div class="ppn"><?= e($s['name']) ?></div><div class="ppc"><?= fa($s['count']) ?> رزرو</div></div>
                        <div class="ppb"><div class="ppbf" style="width:<?= (int)$s['pct'] ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="dg2">
    <div class="card">
        <div class="ch">
            <h3><i class="bi bi-person-plus"></i> مشتریان جدید</h3>
            <a href="<?= url('/admin/customers') ?>" class="link">همه <i class="bi bi-arrow-left"></i></a>
        </div>
        <?php if ($newCustomers === []): ?>
            <div class="dash-empty"><i class="bi bi-people"></i><span>هنوز مشتری ثبت نشده است</span></div>
        <?php else: ?>
            <div class="ncl">
                <?php foreach ($newCustomers as $c): $name = trim($c['first_name'] . ' ' . $c['last_name']); ?>
                    <a class="nci" href="<?= url('/admin/customers/' . $c['id']) ?>">
                        <div class="cav"><?= e($ini($name)) ?></div>
                        <div style="flex:1">
                            <div style="font-size:11px;font-weight:600"><?= e($name) ?></div>
                            <div style="font-size:9px;color:var(--text-muted)"><?= e($c['ago']) ?> · <?= fa((int)$c['visits_count']) ?> مراجعه</div>
                        </div>
                        <?php if (!empty($c['tier_name'])): ?>
                            <span class="bs <?= in_array(strtolower((string)$c['tier_slug']), ['vip', 'gold', 'platinum', 'diamond'], true) ? 'vip' : 'new' ?>" style="font-size:9px;padding:2px 5px"><?= e($c['tier_name']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="ch">
            <h3><i class="bi bi-bell"></i> اعلان‌ها</h3>
            <a href="<?= url('/admin/notifications') ?>" class="link">همه <i class="bi bi-arrow-left"></i></a>
        </div>
        <?php if ($notifs === []): ?>
            <div class="dash-empty"><i class="bi bi-bell-slash"></i><span>اعلان تازه‌ای ندارید</span></div>
        <?php else: ?>
            <div class="mn">
                <?php foreach ($notifs as $n):
                    $icon = $n['icon'] && str_starts_with((string)$n['icon'], 'bi-') ? $n['icon'] : match ($n['tone']) {
                        'danger' => 'bi-exclamation-octagon', 'warning' => 'bi-exclamation-triangle', 'success' => 'bi-check-circle', default => 'bi-info-circle',
                    }; ?>
                    <a class="mni" href="<?= url($n['link'] ?: '/admin/notifications') ?>">
                        <div class="mnic ni-ic <?= e($n['tone']) ?>"><i class="bi <?= e($icon) ?>"></i></div>
                        <div class="mnic2"><div class="mnit"><?= e($n['title']) ?></div><div class="mnitm"><?= e($n['ago']) ?></div></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
View::endSection();

View::section('scripts');
?>
<script src="<?= asset('vendor/chart/chart.umd.min.js') ?>"></script>
<script type="module">
import { get, toFa } from '<?= asset('js/core.js') ?>';

const FEED = '<?= url('/admin/dashboard/charts') ?>';
const charts = {};

/** Compact Persian amount for axis ticks: ۱٫۲ م / ۸۵۰ هزار */
function compact(v) {
    const n = Number(v) || 0;
    if (Math.abs(n) >= 1e9) return toFa((n / 1e9).toFixed(1).replace(/\.0$/, '')) + ' میلیارد';
    if (Math.abs(n) >= 1e6) return toFa((n / 1e6).toFixed(1).replace(/\.0$/, '')) + ' م';
    if (Math.abs(n) >= 1e3) return toFa(Math.round(n / 1e3)) + ' هزار';
    return toFa(n);
}
const full = (v) => toFa(Math.round(Number(v) || 0).toLocaleString('en-US'));

function cssVar(name, fallback) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
}

function baseOptions(money) {
    const tc = cssVar('--text-muted', '#6b7190');
    const bc = cssVar('--border', '#e7e9f3');
    return {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1f2340', titleFont: { family: 'Vazirmatn' }, bodyFont: { family: 'Vazirmatn' },
                padding: 10, cornerRadius: 8, rtl: true,
                callbacks: { label: (ctx) => money ? ' ' + full(ctx.parsed.y) + ' تومان' : ' ' + toFa(ctx.parsed.y) },
            },
        },
        scales: {
            y: { beginAtZero: true, grid: { color: bc },
                 ticks: { color: tc, font: { family: 'Vazirmatn', size: 10 }, precision: 0, callback: (v) => money ? compact(v) : toFa(v) } },
            x: { grid: { display: false }, ticks: { color: tc, font: { family: 'Vazirmatn', size: 10 }, autoSkip: true, maxRotation: 0 } },
        },
    };
}

function emptyOverlay(canvas, isEmpty, text) {
    if (!canvas) return;
    const host = canvas.parentElement;
    let el = host.querySelector('.cc-empty');
    if (isEmpty && !el) {
        el = document.createElement('div');
        el.className = 'cc-empty';
        host.appendChild(el);
    }
    if (el) { el.textContent = text; el.hidden = !isEmpty; }
}

function draw(id, cfg, isEmpty, emptyText) {
    const canvas = document.getElementById(id);
    if (!canvas || typeof Chart === 'undefined') return;
    charts[id]?.destroy();
    charts[id] = new Chart(canvas.getContext('2d'), cfg);
    emptyOverlay(canvas, isEmpty, emptyText);
}

const allZero = (arr) => !arr || arr.length === 0 || arr.every((v) => Number(v) === 0);

async function load(period) {
    let d;
    try {
        d = await get(FEED, { period });
    } catch (e) {
        document.querySelectorAll('.cc canvas').forEach((c) => emptyOverlay(c, true, 'خطا در دریافت داده نمودار — صفحه را تازه کنید'));
        return;
    }

    // ch1 — روند درآمد
    const c1 = document.getElementById('ch1');
    if (c1) {
        const g = c1.getContext('2d').createLinearGradient(0, 0, 0, 240);
        g.addColorStop(0, 'rgba(70,144,191,0.3)');
        g.addColorStop(1, 'rgba(70,144,191,0)');
        draw('ch1', {
            type: 'line',
            data: { labels: d.revenue.labels, datasets: [{ data: d.revenue.values, borderColor: '#4690BF', backgroundColor: g,
                borderWidth: 3, fill: true, tension: .4, pointRadius: d.revenue.values.length > 31 ? 0 : 4, pointBackgroundColor: '#4690BF' }] },
            options: baseOptions(true),
        }, allZero(d.revenue.values), 'در این بازه فاکتوری صادر نشده است');
        document.getElementById('revTotal').textContent = 'جمع: ' + full(d.revenue.total) + ' تومان';
    }

    // ch2 — توزیع خدمات
    const tc = cssVar('--text-muted', '#6b7190');
    const svcEmpty = allZero(d.services.values);
    draw('ch2', {
        type: 'doughnut',
        data: {
            labels: svcEmpty ? ['بدون داده'] : d.services.labels,
            datasets: [{ data: svcEmpty ? [1] : d.services.values,
                backgroundColor: svcEmpty ? [cssVar('--border', '#e7e9f3')] : ['#384381', '#4690BF', '#C3D2C3', '#E8D0CF', '#b87d7b', '#8a95a5'],
                borderWidth: 0, hoverOffset: 6 }],
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '65%',
            plugins: {
                legend: { display: !svcEmpty, position: 'bottom', labels: { color: tc, font: { family: 'Vazirmatn', size: 11 }, padding: 10, usePointStyle: true } },
                tooltip: { enabled: !svcEmpty, rtl: true, titleFont: { family: 'Vazirmatn' }, bodyFont: { family: 'Vazirmatn' },
                    callbacks: { label: (ctx) => {
                        const sum = ctx.dataset.data.reduce((a, b) => a + Number(b), 0) || 1;
                        return ' ' + ctx.label + ': ' + toFa(ctx.parsed) + ' خدمت (' + toFa(Math.round(ctx.parsed / sum * 100)) + '٪)';
                    } } },
            },
        },
    }, svcEmpty, 'در این بازه خدمتی رزرو نشده است');

    // ch3 — رزرو هفته (today's bar is drawn in the darker brand colour)
    draw('ch3', {
        type: 'bar',
        data: { labels: d.week.labels, datasets: [{ data: d.week.values,
            backgroundColor: d.week.values.map((_, i) => i === d.week.today_index ? '#384381' : '#4690BF'),
            borderRadius: 6, barThickness: 20 }] },
        options: baseOptions(false),
    }, allZero(d.week.values), 'این هفته نوبتی ثبت نشده است');

    // ch4 — عملکرد پرسنل
    draw('ch4', {
        type: 'bar',
        data: { labels: d.staff.labels, datasets: [{ data: d.staff.values,
            backgroundColor: ['#384381', '#4690BF', '#C3D2C3', '#E8D0CF', '#b87d7b'], borderRadius: 6 }] },
        options: baseOptions(true),
    }, allZero(d.staff.values), 'در این بازه فروشی به نام پرسنل ثبت نشده');

    // ch5 — مقایسه شعب
    const br = d.branches && d.branches.labels ? d.branches : { labels: [], values: [] };
    draw('ch5', {
        type: 'bar',
        data: { labels: br.labels, datasets: [{ data: br.values, backgroundColor: '#384381', borderRadius: 6 }] },
        options: baseOptions(true),
    }, allZero(br.values), br.labels.length ? 'در این بازه فروشی ثبت نشده' : 'مقایسه شعب فقط برای مدیر کل نمایش داده می‌شود');
}

const range = document.getElementById('dashRange');
range?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-period]');
    if (!btn) return;
    range.querySelectorAll('.db').forEach((b) => b.classList.toggle('active', b === btn));
    const u = new URL(location.href);
    u.searchParams.set('period', btn.dataset.period);
    history.replaceState(null, '', u);
    load(btn.dataset.period);
});

// Redraw with the right grid/text colours when the theme is switched.
new MutationObserver(() => load(range?.querySelector('.db.active')?.dataset.period || 'week'))
    .observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

load('<?= e($period) ?>');
</script>
<?php
View::endSection();
