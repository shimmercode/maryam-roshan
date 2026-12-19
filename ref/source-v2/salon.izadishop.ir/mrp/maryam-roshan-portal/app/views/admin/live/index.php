<?php
use App\Core\View;

View::extend('admin');

/**
 * تخته وضعیت زنده — mockup vocabulary (.kg/.kc KPI tiles, .card/.ch, .rg/.rc
 * resource cards with .bs state pills, .csg/.pc staff cards, .al/.ai alerts).
 *
 * One renderer only: the snapshot is embedded as JSON and drawn by
 * public/assets/js/live-board.js, which then re-draws it from /admin/live/feed
 * every few seconds. Server markup below is the no-JS fallback summary.
 *
 * @var array $board @var array $branches @var int|null $branchId
 * @var bool  $canChooseBranch @var array $thresholds
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/live-board.css') ?>">
<?php
View::endSection();

View::section('content');
$k = $board['kpis'];
?>
<div class="ph mr-page-head">
    <div>
        <h1 class="page-heading">تخته وضعیت زنده</h1>
        <p class="page-subtitle"><?= e($board['date_fa']) ?> — صندلی‌ها، اتاق‌ها و پرسنل به‌صورت لحظه‌ای</p>
    </div>
    <div class="pa">
        <?php if ($canChooseBranch && $branches !== []): ?>
            <form method="get" action="<?= url('/admin/live') ?>">
                <select class="fc mr-select" name="branch" onchange="this.form.submit()" aria-label="شعبه">
                    <option value="">همه شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
        <a class="btn btn-o mr-btn mr-btn--ghost" href="<?= url('/admin/resources') ?>"><i class="bi bi-diagram-3"></i> منابع و ظرفیت</a>
        <a class="btn btn-p mr-btn mr-btn--primary" href="<?= url('/admin/appointments/create') ?>"><i class="bi bi-plus-lg"></i> رزرو جدید</a>
    </div>
</div>

<div id="liveBoard"
     data-feed="<?= e(url('/admin/live/feed' . ($branchId !== null ? '?branch=' . $branchId : ''))) ?>"
     data-interval="<?= (int)$board['poll_seconds'] ?>">

    <div class="lb-bar">
        <span class="lb-live" id="lbIndicator">
            <span class="lb-dot" aria-hidden="true"></span>
            <span>زنده · آخرین بروزرسانی <span class="mr-num" id="lbStamp"><?= e($board['generated_at_fa']) ?></span></span>
        </span>
        <span class="lb-note" id="lbNote"></span>
        <span class="lb-legend">
            <span><i class="lg free"></i>آزاد</span><span><i class="lg busy"></i>اشغال</span>
            <span><i class="lg over"></i>فراتر از زمان</span><span><i class="lg off"></i>خارج از سرویس</span>
            <span class="text-muted">· هر <span class="mr-num"><?= fa($board['poll_seconds']) ?></span> ثانیه از پنل پرسنل</span>
        </span>
    </div>

    <div class="kg" id="lbKpis">
        <div class="kc s"><div class="kt"><div class="ki"><i class="bi bi-check-circle"></i></div></div>
            <div><div class="kl">صندلی آزاد</div><div class="kv mr-num"><?= fa($k['chairs_free']) ?></div></div></div>
        <div class="kc"><div class="kt"><div class="ki"><i class="bi bi-people-fill"></i></div></div>
            <div><div class="kl">اشغال</div><div class="kv mr-num"><?= fa($k['chairs_busy']) ?></div></div></div>
        <div class="kc a"><div class="kt"><div class="ki"><i class="bi bi-percent"></i></div></div>
            <div><div class="kl">نرخ اشغال</div><div class="kv mr-num"><?= fa($k['occupancy']) ?>٪</div></div></div>
    </div>

    <div class="lb-cols">
        <div class="card" id="lbResourcesCard">
            <div class="ch">
                <h3><i class="bi bi-diagram-3"></i> وضعیت منابع</h3>
                <a class="link" href="<?= url('/admin/resources') ?>">مدیریت منابع <i class="bi bi-arrow-left"></i></a>
            </div>
            <div class="rg" id="lbResources"></div>
        </div>

        <div class="card" id="lbAlertsCard">
            <div class="ch">
                <h3><i class="bi bi-bell"></i> نیازمند رسیدگی <span class="nb dg mr-num" id="lbAlertCount"><?= fa(count($board['alerts'])) ?></span></h3>
                <a class="link" href="<?= url('/admin/booking-rules') ?>" title="آستانه‌ها: تأخیر <?= fa($thresholds['overrun_minutes']) ?> · بیکاری <?= fa($thresholds['idle_minutes']) ?> · انتظار <?= fa($thresholds['waiting_minutes']) ?> دقیقه">آستانه‌ها <i class="bi bi-sliders"></i></a>
            </div>
            <div class="al" id="lbAlerts"></div>
        </div>
    </div>

    <div class="card">
        <div class="ch">
            <h3><i class="bi bi-person-badge"></i> پرسنل امروز</h3>
            <a class="link" href="<?= url('/admin/attendance') ?>">حضور و غیاب <i class="bi bi-arrow-left"></i></a>
        </div>
        <div class="csg" id="lbStaff"></div>
    </div>
</div>

<script type="application/json" id="lbInitial"><?= json_encode($board, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<noscript><div class="card">برای مشاهده تخته زنده، جاوااسکریپت مرورگر را فعال کنید.</div></noscript>
<?php
View::endSection();

View::section('scripts');
?>
<script src="<?= asset('js/live-board.js') ?>" defer></script>
<?php
View::endSection();
