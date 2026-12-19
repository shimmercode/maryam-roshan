<?php
use App\Core\View;
use App\Services\AppointmentService;

View::extend('portal');

/**
 * پنل کار پرسنل — the source of truth behind تخته وضعیت زنده.
 *
 * @var array      $me @var string $today @var array|null $attendance @var array|null $shift
 * @var array|null $leave @var string|null $leaveLabel @var array $list @var array|null $running
 * @var array      $resources @var array $types @var string $workedLabel
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/live-board.css') ?>">
<?php
View::endSection();

View::section('content');

$checkedIn  = $attendance !== null && !empty($attendance['check_in']);
$checkedOut = $attendance !== null && !empty($attendance['check_out']);
?>
<section class="mr-card mb-4">
    <div class="mr-card__body">
        <div class="lb-work-head">
            <div>
                <div class="text-xs text-muted"><?= jdate($today, 'l j F Y') ?></div>
                <div class="font-bold" style="font-size:var(--mr-fs-lg)">
                    <?php if ($leave !== null): ?>
                        امروز در <?= e((string)$leaveLabel) ?> هستید
                    <?php elseif ($checkedOut): ?>
                        خروج ثبت شد — خسته نباشید
                    <?php elseif ($checkedIn): ?>
                        در سالن حاضر هستید
                    <?php else: ?>
                        هنوز ورود نزده‌اید
                    <?php endif; ?>
                </div>
                <div class="text-sm text-muted">
                    <?php if ($shift !== null): ?>
                        شیفت امروز: <span class="mr-num"><?= fa($shift['start'] . ' — ' . $shift['end']) ?></span>
                    <?php else: ?>
                        برای امروز شیفتی ثبت نشده است
                    <?php endif; ?>
                    <?php if ($checkedIn): ?>
                        · ورود <span class="mr-num"><?= fa(date('H:i', strtotime((string)$attendance['check_in']))) ?></span>
                        <?php if ((int)($attendance['late_minutes'] ?? 0) > 0): ?>
                            · <span class="text-danger">تأخیر <?= fa($attendance['late_minutes']) ?> دقیقه</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($checkedOut): ?>
                        · خروج <span class="mr-num"><?= fa(date('H:i', strtotime((string)$attendance['check_out']))) ?></span>
                        · کارکرد <span class="mr-num"><?= fa($workedLabel) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex gap-2">
                <?php if (!$checkedIn): ?>
                    <form method="post" action="<?= url('/staff/work/check-in') ?>">
                        <?= csrf_field() ?>
                        <button class="mr-btn mr-btn--primary" type="submit">ثبت ورود</button>
                    </form>
                <?php elseif (!$checkedOut): ?>
                    <form method="post" action="<?= url('/staff/work/check-out') ?>">
                        <?= csrf_field() ?>
                        <button class="mr-btn mr-btn--soft" type="submit">ثبت خروج</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($running !== null): ?>
<section class="mr-card mb-4" style="border-color:var(--mr-info)">
    <div class="mr-card__head">
        <h2 class="mr-card__title">در حال انجام</h2>
        <span class="lb-chip <?= (int)$running['overrun_minutes'] > 0 ? 'lb-chip--overrun' : 'lb-chip--busy' ?>">
            <?= fa($running['elapsed_minutes']) ?> دقیقه
        </span>
    </div>
    <div class="mr-card__body">
        <div class="font-bold"><?= e($running['customer_name']) ?></div>
        <div class="text-sm text-muted"><?= e($running['services'] ?? '') ?></div>
        <div class="text-xs text-muted mt-2">
            شروع <span class="mr-num"><?= fa($running['started_label'] ?? substr((string)$running['start_time'], 0, 5)) ?></span>
            · مدت پیش‌بینی‌شده <span class="mr-num"><?= fa($running['duration_minutes']) ?></span> دقیقه
            <?= $running['resource_name'] ? ' · ' . e((string)$running['resource_name']) : '' ?>
        </div>
        <?php if ((int)$running['overrun_minutes'] > 0): ?>
            <div class="mr-alert mr-alert--warning mt-3">
                <?= fa($running['overrun_minutes']) ?> دقیقه بیش از زمان پیش‌بینی — مدیریت این مورد را روی تخته زنده می‌بیند.
            </div>
        <?php endif; ?>
        <form method="post" action="<?= url('/staff/work/' . $running['id'] . '/finish') ?>" class="mt-3">
            <?= csrf_field() ?>
            <button class="mr-btn mr-btn--primary mr-btn--block" type="submit">پایان کار</button>
        </form>
    </div>
</section>
<?php endif; ?>

<section class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">نوبت‌های امروز</h2>
        <a class="text-sm" href="<?= url('/staff/appointments') ?>">همه نوبت‌ها</a>
    </div>
    <div class="mr-card__body">
        <?php if ($list === []): ?>
            <?= component('empty', ['icon' => '☕️', 'title' => 'امروز نوبتی ندارید', 'text' => 'از وقت آزادتان لذت ببرید.']) ?>
        <?php else: ?>
            <?php foreach ($list as $job):
                $isRunning = $job['status'] === 'IN_PROGRESS';
                $isDone    = in_array($job['status'], ['COMPLETED', 'NO_SHOW'], true);
                $canStart  = in_array($job['status'], ['PENDING', 'CONFIRMED', 'CHECKED_IN'], true);
            ?>
                <article class="lb-job <?= $isRunning ? 'is-running' : ($isDone ? 'is-done' : '') ?>">
                    <div class="lb-job__head">
                        <div>
                            <div class="font-bold">
                                <span class="mr-num"><?= fa(substr((string)$job['start_time'], 0, 5)) ?></span>
                                — <?= e($job['customer_name']) ?>
                            </div>
                            <div class="text-sm text-muted"><?= e($job['services'] ?? '') ?></div>
                            <div class="text-xs text-muted">
                                کد <span class="mr-num"><?= fa($job['code']) ?></span>
                                · <span class="mr-num"><?= fa($job['duration_minutes']) ?></span> دقیقه
                                <?= $job['resource_name'] ? ' · ' . e((string)$job['resource_name']) : '' ?>
                                <?php if ($isRunning): ?>
                                    · شروع <span class="mr-num"><?= fa($job['started_label'] ?? '') ?></span>
                                    (<span class="mr-num"><?= fa($job['elapsed_minutes']) ?></span> دقیقه)
                                <?php endif; ?>
                            </div>
                        </div>
                        <?= component('status_badge', ['status' => $job['status']]) ?>
                    </div>

                    <?php if ($canStart || $isRunning): ?>
                        <div class="lb-job__actions">
                            <?php if ($canStart): ?>
                                <?php if ($job['status'] !== 'CHECKED_IN'): ?>
                                    <form method="post" action="<?= url('/staff/work/' . $job['id'] . '/arrive') ?>">
                                        <?= csrf_field() ?>
                                        <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">مشتری رسید</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= url('/staff/work/' . $job['id'] . '/start') ?>" class="flex gap-2 items-center">
                                    <?= csrf_field() ?>
                                    <?php if ($resources !== []): ?>
                                        <select class="mr-select mr-btn--sm" name="resource_id" aria-label="انتخاب صندلی">
                                            <option value="">بدون صندلی</option>
                                            <?php foreach ($resources as $res): ?>
                                                <option value="<?= (int)$res['id'] ?>"
                                                    <?= (int)($job['resource_id'] ?? 0) === (int)$res['id'] ? 'selected' : '' ?>
                                                    <?= (int)$res['busy'] > 0 ? 'disabled' : '' ?>>
                                                    <?= e(($types[$res['type']] ?? $res['type']) . ' ' . $res['name']) ?>
                                                    <?= (int)$res['busy'] > 0 ? ' (مشغول)' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                    <button class="mr-btn mr-btn--primary mr-btn--sm" type="submit"
                                            <?= $checkedIn && !$checkedOut ? '' : 'disabled title="ابتدا ورود خود را ثبت کنید"' ?>>
                                        شروع کار
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= url('/staff/work/' . $job['id'] . '/finish') ?>">
                                    <?= csrf_field() ?>
                                    <button class="mr-btn mr-btn--primary mr-btn--sm" type="submit">پایان کار</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($job['status'] === 'COMPLETED' && !empty($job['completed_at'])): ?>
                        <div class="text-xs text-muted mt-2">
                            پایان یافته در ساعت <span class="mr-num"><?= fa(date('H:i', strtotime((string)$job['completed_at']))) ?></span>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<p class="text-xs text-muted text-center mt-4">
    وضعیت ثبت‌شده در این صفحه بلافاصله روی «تخته وضعیت زنده» مدیریت دیده می‌شود.
</p>
<?php
View::endSection();
