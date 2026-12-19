<?php
use App\Core\View;
use App\Services\WorkflowService;

View::extend('admin');
View::section('content');

/**
 * @var array $request @var array $payload @var array $steps @var array $history
 * @var array|null $pending @var bool $canDecide @var bool $canCancel
 * @var array $types @var array $statuses
 */

$statusPill = static fn (string $s): string => match ($s) {
    'PENDING'   => 'pending',
    'APPROVED'  => 'completed',
    'REJECTED'  => 'danger',
    'CANCELLED' => 'inactive',
    default     => 'new',
};
$decisionPill = static fn (string $d): string => match ($d) {
    'APPROVED' => 'completed',
    'REJECTED' => 'danger',
    'SKIPPED'  => 'inactive',
    default    => 'pending',
};
$decisionLabel = static fn (string $d): string => match ($d) {
    'APPROVED' => 'تأیید شد',
    'REJECTED' => 'رد شد',
    'SKIPPED'  => 'اجرا نشد',
    default    => 'در انتظار',
};
$actionLabel = static fn (string $a): string => match ($a) {
    'CREATED'   => 'ثبت درخواست',
    'APPROVED'  => 'تأیید گام',
    'REJECTED'  => 'رد درخواست',
    'CANCELLED' => 'لغو درخواست',
    default     => $a,
};
$age = static function (int $minutes): string {
    if ($minutes < 60) {
        return fa($minutes) . ' دقیقه';
    }
    if ($minutes < 1440) {
        return fa(round($minutes / 60, 1)) . ' ساعت';
    }
    return fa(round($minutes / 1440, 1)) . ' روز';
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise / گردش کار</div>
        <h1><?= e($request['title']) ?></h1>
        <p class="mr-num">
            <?= fa((string)$request['request_number']) ?> ·
            <?= e($types[$request['type']] ?? $request['type']) ?> ·
            درخواست‌کننده <?= e($request['requester_name'] ?? '—') ?> ·
            سن درخواست <?= $age((int)$request['age_minutes']) ?>
        </p>
    </div>
    <div class="flex gap-2 items-center">
        <span class="bs <?= $statusPill((string)$request['status']) ?>"><?= e($statuses[$request['status']] ?? $request['status']) ?></span>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/workflow') ?>">بازگشت</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'مبلغ درخواست', 'icon' => '💰', 'tone' => 'primary',
        'value' => $request['amount'] !== null ? money($request['amount'], false) : '—',
        'hint'  => $request['amount'] !== null && (float)$request['amount'] >= WorkflowService::ESCALATION_AMOUNT
            ? 'بالاتر از سقف — ارجاع به مدیر' : 'زیر سقف ارجاع',
    ]) ?>
    <?= component('kpi', [
        'label' => 'گام فعال', 'icon' => '🪜', 'tone' => 'warning',
        'value' => $pending !== null ? fa((int)$pending['step_order']) . ' از ' . fa(count($steps)) : 'پایان‌یافته',
        'hint'  => $pending !== null ? 'در انتظار ' . WorkflowService::roleLabel((string)$pending['role_slug']) : '—',
    ]) ?>
    <?= component('kpi', [
        'label' => 'شعبه', 'icon' => '🏢', 'tone' => 'info',
        'value' => $request['branch_name'] ?? 'همهٔ شعب',
    ]) ?>
    <?= component('kpi', [
        'label' => 'رویدادهای ثبت‌شده', 'icon' => '📜', 'tone' => 'success',
        'value' => fa(count($history)), 'hint' => 'تاریخچهٔ کامل',
    ]) ?>
</section>

<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
    <div class="mr-card md:col-span-2">
        <div class="mr-card__head"><h2 class="mr-card__title">زنجیرهٔ تأیید</h2></div>
        <div class="mr-card__body">
            <div class="mr-table__wrap tr">
                <table class="mr-table dt" style="min-width:560px">
                    <thead><tr><th>گام</th><th>مسئول</th><th>تصمیم</th><th>تصمیم‌گیرنده</th><th>زمان</th><th>توضیح</th></tr></thead>
                    <tbody>
                    <?php foreach ($steps as $s): ?>
                        <tr>
                            <td class="mr-num"><?= fa((int)$s['step_order']) ?></td>
                            <td class="text-xs"><?= e($s['title'] ?? WorkflowService::roleLabel((string)$s['role_slug'])) ?></td>
                            <td><span class="bs <?= $decisionPill((string)$s['decision']) ?>"><?= e($decisionLabel((string)$s['decision'])) ?></span></td>
                            <td class="text-xs"><?= e($s['approver_name'] ?? '—') ?></td>
                            <td class="text-xs"><?= $s['decided_at'] !== null ? jdate((string)$s['decided_at'], 'Y/m/d H:i') : '—' ?></td>
                            <td class="text-xs text-muted"><?= e($s['comment'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mr-card">
        <div class="mr-card__head"><h2 class="mr-card__title">شرح درخواست</h2></div>
        <div class="mr-card__body">
            <p class="text-sm"><?= nl2br(e($request['description'] ?? 'بدون شرح')) ?></p>
            <?php if ($payload !== []): ?>
                <div class="mr-table__wrap tr mt-3">
                    <table class="mr-table dt">
                        <tbody>
                        <?php foreach ($payload as $k => $v): ?>
                            <tr>
                                <th class="text-xs"><?= e((string)$k) ?></th>
                                <td class="text-xs"><?= e(is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($canDecide || $canCancel): ?>
<div class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">تصمیم‌گیری</h2></div>
    <div class="mr-card__body">
        <?php if ($canDecide): ?>
            <form method="post" action="<?= url('/admin/workflow/' . (int)$request['id'] . '/decide') ?>">
                <?= csrf_field() ?>
                <div class="mr-field">
                    <label class="mr-label" for="comment">توضیح تصمیم (برای رد الزامی است)</label>
                    <textarea class="mr-input" id="comment" name="comment" rows="2" maxlength="500"></textarea>
                </div>
                <div class="flex gap-2">
                    <button class="mr-btn mr-btn--primary" type="submit" name="decision" value="APPROVED">تأیید</button>
                    <button class="mr-btn mr-btn--danger" type="submit" name="decision" value="REJECTED">رد</button>
                </div>
            </form>
        <?php else: ?>
            <p class="text-xs text-muted mb-3">تصمیم‌گیری در گام فعال بر عهدهٔ شما نیست.</p>
        <?php endif; ?>

        <?php if ($canCancel): ?>
            <form class="mt-3" method="post" action="<?= url('/admin/workflow/' . (int)$request['id'] . '/cancel') ?>">
                <?= csrf_field() ?>
                <div class="mr-field">
                    <label class="mr-label" for="cancelComment">دلیل لغو</label>
                    <input class="mr-input" id="cancelComment" name="comment" maxlength="500">
                </div>
                <button class="mr-btn mr-btn--ghost" type="submit">لغو درخواست</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="mr-card">
    <div class="mr-card__head"><h2 class="mr-card__title">تاریخچه</h2></div>
    <div class="mr-card__body">
        <?php if ($history === []): ?>
            <?= component('empty', ['icon' => '📜', 'title' => 'رویدادی ثبت نشده']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>رویداد</th><th>کاربر</th><th>از</th><th>به</th><th>توضیح</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td class="text-xs"><?= e($actionLabel((string)$h['action'])) ?></td>
                            <td class="text-xs"><?= e($h['user_name'] ?? 'سامانه') ?></td>
                            <td class="text-xs text-muted"><?= e($statuses[$h['from_status'] ?? ''] ?? '—') ?></td>
                            <td class="text-xs"><?= e($statuses[$h['to_status'] ?? ''] ?? '—') ?></td>
                            <td class="text-xs text-muted"><?= e($h['comment'] ?? '—') ?></td>
                            <td class="text-xs"><?= jdate((string)$h['created_at'], 'Y/m/d H:i') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
