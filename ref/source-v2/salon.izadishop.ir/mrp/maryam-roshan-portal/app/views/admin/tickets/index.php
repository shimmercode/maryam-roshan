<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $tickets @var array $filters @var array $statuses @var array $priorities
 * @var array $slaHours @var array $summary @var int $overdue @var array $agents
 * @var int $page @var int $lastPage @var int $total @var array $query
 */

$priorityPill = static fn (string $p): string => match ($p) {
    'URGENT' => 'danger',
    'HIGH'   => 'pending',
    'LOW'    => 'inactive',
    default  => 'new',
};
$statusPill = static fn (string $s): string => match ($s) {
    'OPEN'        => 'open',
    'IN_PROGRESS' => 'pending',
    'WAITING'     => 'low',
    'RESOLVED'    => 'completed',
    default       => 'closed',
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
        <div class="mr-breadcrumb">پنل مدیریت / CRM</div>
        <h1>تیکت و شکایات</h1>
        <p>صف پشتیبانی — مدت انتظار هر تیکت بر اساس آخرین پیام مشتری محاسبه می‌شود</p>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'تیکت‌های باز', 'icon' => '📨', 'tone' => 'primary',
        'value' => fa((int)($summary['active'] ?? 0)),
        'hint' => fa((int)($summary['open_count'] ?? 0)) . ' مورد هنوز بررسی نشده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'فوری', 'icon' => '🔥', 'tone' => 'danger',
        'value' => fa((int)($summary['urgent'] ?? 0)), 'hint' => 'اولویت فوری و باز',
    ]) ?>
    <?= component('kpi', [
        'label' => 'خارج از SLA', 'icon' => '⏰', 'tone' => 'warning',
        'value' => fa($overdue), 'hint' => 'بدون پاسخ فراتر از زمان مجاز',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بدون مسئول', 'icon' => '👤', 'tone' => 'warning',
        'value' => fa((int)($summary['unassigned'] ?? 0)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'حل/بسته شده', 'icon' => '✅', 'tone' => 'success',
        'value' => fa((int)($summary['done'] ?? 0)),
        'hint' => 'از ' . fa((int)($summary['total'] ?? 0)) . ' تیکت',
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">فهرست تیکت‌ها</h2>
        <span class="text-xs text-muted">
            SLA: فوری <?= fa($slaHours['URGENT']) ?>س · زیاد <?= fa($slaHours['HIGH']) ?>س ·
            عادی <?= fa($slaHours['NORMAL']) ?>س · کم <?= fa($slaHours['LOW']) ?>س
        </span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/tickets') ?>">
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
                <label class="mr-label" for="priority">اولویت</label>
                <select class="mr-select" id="priority" name="priority">
                    <option value="">همه</option>
                    <?php foreach ($priorities as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['priority'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="assignee">مسئول</label>
                <select class="mr-select" id="assignee" name="assignee">
                    <option value="">همه</option>
                    <?php foreach ($agents as $a): ?>
                        <option value="<?= (int)$a['id'] ?>" <?= (int)($filters['assignee'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
                            <?= e($a['first_name'] . ' ' . $a['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="search">جستجو</label>
                <input class="mr-input" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="شماره تیکت، موضوع یا مشتری">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($tickets === []): ?>
            <?= component('empty', [
                'icon' => '📨', 'title' => 'تیکتی یافت نشد',
                'text' => 'با این فیلترها تیکتی ثبت نشده است.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>شماره</th>
                        <th>موضوع</th>
                        <th>مشتری</th>
                        <th>اولویت</th>
                        <th>وضعیت</th>
                        <th>مسئول</th>
                        <th>در انتظار</th>
                        <th>پیام</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tickets as $t): $w = $t['waiting']; ?>
                        <tr>
                            <td class="mr-num text-xs">
                                <a href="<?= url('/admin/tickets/' . (int)$t['id']) ?>"><?= fa((string)$t['ticket_number']) ?></a>
                            </td>
                            <td>
                                <a href="<?= url('/admin/tickets/' . (int)$t['id']) ?>"><?= e($t['subject']) ?></a>
                                <div class="text-xs text-muted">
                                    <?= e($t['category'] ?? 'بدون دسته') ?>
                                    <?= $t['branch_name'] !== null ? ' · ' . e($t['branch_name']) : '' ?>
                                    · ثبت <?= jdate((string)$t['created_at'], 'Y/m/d H:i') ?>
                                </div>
                            </td>
                            <td class="text-xs">
                                <?php if ($t['customer_id'] !== null): ?>
                                    <a href="<?= url('/admin/customers/' . (int)$t['customer_id']) ?>"><?= e($t['customer_name']) ?></a>
                                    <div class="text-muted mr-num"><?= fa((string)($t['mobile'] ?? '')) ?></div>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td><span class="bs <?= $priorityPill((string)$t['priority']) ?>"><?= e($priorities[$t['priority']] ?? $t['priority']) ?></span></td>
                            <td><span class="bs <?= $statusPill((string)$t['status']) ?>"><?= e($statuses[$t['status']] ?? $t['status']) ?></span></td>
                            <td class="text-xs"><?= e($t['assignee_name'] ?? 'واگذار نشده') ?></td>
                            <td class="<?= $w['overdue'] ? 'text-danger font-bold' : '' ?>">
                                <?php if (in_array($t['status'], ['RESOLVED', 'CLOSED'], true)): ?>
                                    <span class="text-muted">—</span>
                                <?php else: ?>
                                    <?= $age((int)$w['minutes']) ?>
                                    <div class="text-xs <?= $w['overdue'] ? 'text-danger' : 'text-muted' ?>">
                                        <?= $w['answered'] ? 'پاسخ داده شده' : 'بدون پاسخ · SLA ' . fa($w['sla_hours']) . ' ساعت' ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num"><?= fa((int)$t['message_count']) ?></td>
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
