<?php
use App\Core\View;
use App\Services\WorkflowService;

View::extend('admin');
View::section('content');

/**
 * @var array $requests @var array $types @var array $statuses @var array $filters
 * @var array $summary @var int $waiting @var int $oldest
 * @var int $page @var int $lastPage @var int $total @var array $query
 */

$statusPill = static fn (string $s): string => match ($s) {
    'PENDING'   => 'pending',
    'APPROVED'  => 'completed',
    'REJECTED'  => 'danger',
    'CANCELLED' => 'inactive',
    default     => 'new',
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
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise</div>
        <h1>گردش کار</h1>
        <p>درخواست‌های نیازمند تأیید — تخفیف ویژه، بازپرداخت، تغییر قیمت، مرخصی و خرید</p>
    </div>
    <a class="mr-btn mr-btn--primary" href="<?= url('/admin/workflow/create') ?>">درخواست جدید</a>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'در انتظار تأیید', 'icon' => '⏳', 'tone' => 'warning',
        'value' => fa((int)($summary['pending_count'] ?? 0)),
        'hint'  => (int)($summary['pending_count'] ?? 0) > 0 ? 'قدیمی‌ترین: ' . $age($oldest) : 'صف تأیید خالی است',
    ]) ?>
    <?= component('kpi', [
        'label' => 'منتظر تصمیم شما', 'icon' => '✍️', 'tone' => $waiting > 0 ? 'danger' : 'primary',
        'value' => fa($waiting), 'hint' => 'گام فعال با نقش شما',
    ]) ?>
    <?= component('kpi', [
        'label' => 'تأیید شده', 'icon' => '✅', 'tone' => 'success',
        'value' => fa((int)($summary['approved_count'] ?? 0)),
        'hint'  => 'از ' . fa((int)($summary['total'] ?? 0)) . ' درخواست',
    ]) ?>
    <?= component('kpi', [
        'label' => 'رد شده', 'icon' => '⛔', 'tone' => 'danger',
        'value' => fa((int)($summary['rejected_count'] ?? 0)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'مبلغ در انتظار', 'icon' => '💰', 'tone' => 'info',
        'value' => money($summary['pending_amount'] ?? 0, false),
        'hint'  => 'سقف ارجاع به مدیر: ' . money(WorkflowService::ESCALATION_AMOUNT, false),
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">فهرست درخواست‌ها</h2>
        <span class="text-xs text-muted"><?= fa($total) ?> مورد</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/workflow') ?>">
            <div class="mr-field">
                <label class="mr-label" for="status">وضعیت</label>
                <select class="mr-select" id="status" name="status">
                    <option value="">همه</option>
                    <?php foreach ($statuses as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="type">نوع</label>
                <select class="mr-select" id="type" name="type">
                    <option value="">همه</option>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="mine">دامنه</label>
                <select class="mr-select" id="mine" name="mine">
                    <option value="">همهٔ درخواست‌ها</option>
                    <option value="1" <?= $filters['mine'] ? 'selected' : '' ?>>فقط درخواست‌های من</option>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="search">جستجو</label>
                <input class="mr-input" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="عنوان یا شمارهٔ درخواست">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($requests === []): ?>
            <?= component('empty', [
                'icon' => '🗂', 'title' => 'درخواستی یافت نشد',
                'text' => 'با این فیلترها درخواستی ثبت نشده است.',
                'actionHref' => '/admin/workflow/create', 'actionLabel' => 'ثبت درخواست',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>شماره</th>
                        <th>عنوان</th>
                        <th>نوع</th>
                        <th>درخواست‌کننده</th>
                        <th>مبلغ</th>
                        <th>گام</th>
                        <th>سن درخواست</th>
                        <th>وضعیت</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td class="mr-num text-xs">
                                <a href="<?= url('/admin/workflow/' . (int)$r['id']) ?>"><?= fa((string)$r['request_number']) ?></a>
                            </td>
                            <td>
                                <a href="<?= url('/admin/workflow/' . (int)$r['id']) ?>"><?= e($r['title']) ?></a>
                                <div class="text-xs text-muted">
                                    <?= e($r['branch_name'] ?? 'همهٔ شعب') ?> ·
                                    ثبت <?= jdate((string)($r['submitted_at'] ?? $r['created_at']), 'Y/m/d H:i') ?>
                                </div>
                            </td>
                            <td class="text-xs"><?= e($types[$r['type']] ?? $r['type']) ?></td>
                            <td class="text-xs"><?= e($r['requester_name'] ?? '—') ?></td>
                            <td class="mr-num"><?= $r['amount'] !== null ? money($r['amount'], false) : '—' ?></td>
                            <td class="text-xs">
                                <?= fa((int)$r['approved_steps']) ?> / <?= fa((int)$r['step_count']) ?>
                                <?php if ($r['pending_role'] !== null): ?>
                                    <div class="text-muted">در انتظار <?= e(WorkflowService::roleLabel((string)$r['pending_role'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="<?= $r['status'] === 'PENDING' && (int)$r['age_minutes'] > 2880 ? 'text-danger font-bold' : '' ?>">
                                <?= $age((int)$r['age_minutes']) ?>
                            </td>
                            <td><span class="bs <?= $statusPill((string)$r['status']) ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= component('pagination', ['page' => $page, 'lastPage' => $lastPage, 'query' => $query]) ?>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
