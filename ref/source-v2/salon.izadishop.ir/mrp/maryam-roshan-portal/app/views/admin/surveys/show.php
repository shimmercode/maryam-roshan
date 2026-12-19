<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $survey @var array $questions @var array $responses @var array $summary @var array $types */

$maxOf = static function (array $breakdown): int {
    $max = 0;
    foreach ($breakdown as $b) {
        $max = max($max, (int)$b['n']);
    }
    return max(1, $max);
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            پنل مدیریت / <a href="<?= url('/admin/surveys') ?>">نظرسنجی‌ها</a>
        </div>
        <h1><?= e($survey['title']) ?></h1>
        <p>
            <?= e($survey['description'] ?? 'نتایج پاسخ‌های ثبت‌شده') ?>
            <?php if (!empty($survey['trigger_event'])): ?>
                — رویداد: <?= e($survey['trigger_event']) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="flex gap-2 items-center">
        <?= component('status_badge', ['status' => $survey['status']]) ?>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/surveys') ?>">بازگشت</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'پاسخ‌ها', 'icon' => '✅', 'tone' => 'primary',
        'value' => fa((int)($summary['responses'] ?? 0)),
        'hint' => fa((int)($summary['customers'] ?? 0)) . ' مشتری',
    ]) ?>
    <?= component('kpi', [
        'label' => 'میانگین امتیاز', 'icon' => '⭐', 'tone' => 'success',
        'value' => ($summary['avg_score'] ?? null) !== null ? fa(round((float)$summary['avg_score'], 2)) : '—',
        'hint' => 'امتیاز کلی پاسخ‌ها',
    ]) ?>
    <?= component('kpi', [
        'label' => 'متصل به نوبت', 'icon' => '📅', 'tone' => 'info',
        'value' => fa((int)($summary['linked_appointments'] ?? 0)), 'hint' => 'پاسخ دارای نوبت مرجع',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تعداد سؤال', 'icon' => '❓', 'tone' => 'info',
        'value' => fa(count($questions)),
    ]) ?>
</section>

<div class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">تفکیک پاسخ هر سؤال</h2></div>
    <div class="mr-card__body">
        <?php if ($questions === []): ?>
            <?= component('empty', ['icon' => '❓', 'title' => 'این نظرسنجی سؤالی ندارد']) ?>
        <?php else: ?>
            <?php foreach ($questions as $n => $q): $answered = (int)($q['stats']['answered'] ?? 0); ?>
                <div class="mb-5">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <strong><?= fa($n + 1) ?>. <?= e($q['question']) ?></strong>
                        <span class="bs new"><?= e($types[$q['type']] ?? $q['type']) ?></span>
                    </div>
                    <div class="text-xs text-muted mb-2">
                        <?= fa($answered) ?> پاسخ
                        <?php if (($q['stats']['avg_value'] ?? null) !== null): ?>
                            · میانگین <span class="mr-num"><?= fa(round((float)$q['stats']['avg_value'], 2)) ?></span>
                            · کمترین <span class="mr-num"><?= fa((float)$q['stats']['min_value']) ?></span>
                            · بیشترین <span class="mr-num"><?= fa((float)$q['stats']['max_value']) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($answered === 0): ?>
                        <?= component('empty', ['icon' => '💬', 'title' => 'هنوز پاسخی برای این سؤال ثبت نشده است']) ?>
                    <?php elseif ($q['breakdown'] !== []): $max = $maxOf($q['breakdown']); ?>
                        <div class="mr-table__wrap tr">
                            <table class="mr-table dt">
                                <thead><tr><th>گزینه</th><th>تعداد</th><th>سهم</th></tr></thead>
                                <tbody>
                                <?php foreach ($q['breakdown'] as $b): $share = $answered > 0 ? (int)$b['n'] / $answered * 100 : 0; ?>
                                    <tr>
                                        <td class="mr-num">
                                            <?php $bucket = $b['bucket']; ?>
                                            <?= $bucket === null
                                                ? '—'
                                                : (is_numeric($bucket) ? fa(0 + (float)$bucket) : e((string)$bucket)) ?>
                                        </td>
                                        <td class="mr-num"><?= fa((int)$b['n']) ?></td>
                                        <td>
                                            <span class="mr-num"><?= fa(round($share, 1)) ?>٪</span>
                                            <span class="bs <?= $share >= 50 ? 'completed' : 'new' ?>" style="min-width:<?= (int)max(6, round((int)$b['n'] / $max * 60)) ?>px">&nbsp;</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($q['texts'] !== []): ?>
                        <div class="mr-table__wrap tr">
                            <table class="mr-table dt">
                                <thead><tr><th>پاسخ</th><th>مشتری</th><th>تاریخ</th></tr></thead>
                                <tbody>
                                <?php foreach ($q['texts'] as $t): ?>
                                    <tr>
                                        <td><?= e((string)$t['answer_text']) ?></td>
                                        <td class="text-xs"><?= e($t['customer_name'] ?? 'ناشناس') ?></td>
                                        <td class="text-xs"><?= jdate((string)$t['submitted_at'], 'Y/m/d H:i') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if ($q['choices'] !== [] && $q['type'] === 'CHOICE'): ?>
                        <div class="text-xs text-muted mt-2">
                            گزینه‌های تعریف‌شده: <?= e(implode('، ', $q['choices'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">پاسخ‌های اخیر</h2>
        <span class="text-xs text-muted">حداکثر ۵۰ پاسخ آخر</span>
    </div>
    <div class="mr-card__body">
        <?php if ($responses === []): ?>
            <?= component('empty', [
                'icon' => '💬', 'title' => 'هنوز پاسخی ثبت نشده است',
                'text' => 'به‌محض اینکه مشتری این نظرسنجی را پر کند، اینجا نمایش داده می‌شود.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr><th>مشتری</th><th>نوبت</th><th>متخصص</th><th>امتیاز</th><th>تاریخ ثبت</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($responses as $r): ?>
                        <tr>
                            <td>
                                <?php if ($r['customer_id'] !== null): ?>
                                    <a href="<?= url('/admin/customers/' . (int)$r['customer_id']) ?>"><?= e($r['customer_name']) ?></a>
                                    <div class="text-xs text-muted mr-num"><?= fa((string)($r['mobile'] ?? '')) ?></div>
                                <?php else: ?>
                                    <span class="text-muted">ناشناس</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['appointment_id'] !== null): ?>
                                    <a class="mr-num" href="<?= url('/admin/appointments/' . (int)$r['appointment_id']) ?>"><?= fa((string)$r['appointment_code']) ?></a>
                                    <div class="text-xs text-muted"><?= jdate((string)$r['appointment_date']) ?></div>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs"><?= e($r['staff_name'] ?? '—') ?></td>
                            <td class="mr-num"><?= $r['score'] !== null ? fa(round((float)$r['score'], 2)) : '—' ?></td>
                            <td class="text-xs"><?= jdate((string)$r['submitted_at'], 'Y/m/d H:i') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
