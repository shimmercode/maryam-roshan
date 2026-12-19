<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $ticket @var array $messages @var array $waiting
 * @var array $statuses @var array $priorities @var array $agents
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
$closed = in_array($ticket['status'], ['RESOLVED', 'CLOSED'], true);
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            پنل مدیریت / <a href="<?= url('/admin/tickets') ?>">تیکت و شکایات</a>
        </div>
        <h1><?= e($ticket['subject']) ?></h1>
        <p>
            شماره <span class="mr-num"><?= fa((string)$ticket['ticket_number']) ?></span>
            · ثبت <?= jdate((string)$ticket['created_at'], 'Y/m/d H:i') ?>
            <?= $ticket['branch_name'] !== null ? ' · ' . e($ticket['branch_name']) : '' ?>
        </p>
    </div>
    <div class="flex gap-2 items-center flex-wrap">
        <span class="bs <?= $priorityPill((string)$ticket['priority']) ?>"><?= e($priorities[$ticket['priority']] ?? $ticket['priority']) ?></span>
        <span class="bs <?= $statusPill((string)$ticket['status']) ?>"><?= e($statuses[$ticket['status']] ?? $ticket['status']) ?></span>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/tickets') ?>">بازگشت</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'مدت انتظار', 'icon' => '⏱', 'tone' => $waiting['overdue'] ? 'danger' : 'info',
        'value' => $closed ? '—' : fa($waiting['hours']) . ' ساعت',
        'hint' => $closed
            ? 'تیکت بسته شده است'
            : ($waiting['answered'] ? 'پاسخ داده شده' : 'SLA ' . fa($waiting['sla_hours']) . ' ساعت'),
    ]) ?>
    <?= component('kpi', [
        'label' => 'تعداد پیام', 'icon' => '💬', 'tone' => 'primary', 'value' => fa(count($messages)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'مسئول', 'icon' => '👤', 'tone' => 'info',
        'value' => $ticket['assignee_name'] !== null ? $ticket['assignee_name'] : 'واگذار نشده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'مشتری', 'icon' => '🙋', 'tone' => 'primary',
        'value' => $ticket['customer_name'] !== null ? $ticket['customer_name'] : 'ثبت نشده',
        'hint' => $ticket['mobile'] !== null ? fa((string)$ticket['mobile']) : null,
        'href'  => $ticket['customer_id'] !== null ? '/admin/customers/' . (int)$ticket['customer_id'] : null,
    ]) ?>
</section>

<div class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <div class="mr-card col-span-2">
        <div class="mr-card__head"><h2 class="mr-card__title">گفتگو</h2></div>
        <div class="mr-card__body">
            <?php if ($messages === []): ?>
                <?= component('empty', [
                    'icon' => '💬', 'title' => 'هنوز پیامی روی این تیکت ثبت نشده است',
                    'text' => 'اولین پاسخ را از فرم پایین ثبت کنید.',
                ]) ?>
            <?php else: ?>
                <?php foreach ($messages as $m):
                    $fromStaff = $m['user_id'] !== null;
                    $author = $fromStaff ? ($m['user_name'] ?? 'کارشناس') : ($m['customer_name'] ?? 'مشتری');
                ?>
                    <article class="border rounded-lg p-3 mb-2 <?= $fromStaff ? 'bg-surface' : 'bg-canvas' ?>">
                        <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                            <strong><?= $fromStaff ? '🧑‍💼' : '🙋' ?> <?= e($author) ?></strong>
                            <span class="flex gap-2 items-center">
                                <?php if ((int)$m['is_internal'] === 1): ?>
                                    <span class="bs pending">یادداشت داخلی</span>
                                <?php endif; ?>
                                <span class="text-xs text-muted"><?= jdate((string)$m['created_at'], 'Y/m/d H:i') ?></span>
                            </span>
                        </div>
                        <div class="text-sm" style="white-space:pre-wrap"><?= e((string)$m['message']) ?></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (can('customers.edit')): ?>
                <form method="post" action="<?= url('/admin/tickets/' . (int)$ticket['id'] . '/reply') ?>" class="mt-4">
                    <?= csrf_field() ?>
                    <div class="mr-field">
                        <label class="mr-label" for="message">پاسخ</label>
                        <textarea class="mr-input" id="message" name="message" rows="4" maxlength="4000" required
                                  placeholder="پاسخ خود را بنویسید..."></textarea>
                    </div>
                    <div class="flex gap-3 items-center justify-between flex-wrap">
                        <label class="flex gap-1 items-center text-sm cursor-pointer">
                            <input type="checkbox" name="is_internal" value="1"> یادداشت داخلی (برای مشتری نمایش داده نمی‌شود)
                        </label>
                        <button class="mr-btn mr-btn--primary" type="submit">ثبت پاسخ</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="mr-card">
        <div class="mr-card__head"><h2 class="mr-card__title">اقدامات</h2></div>
        <div class="mr-card__body">
            <?php if (!can('customers.edit')): ?>
                <p class="text-sm text-muted">برای تغییر این تیکت دسترسی لازم را ندارید.</p>
            <?php else: ?>
                <form method="post" action="<?= url('/admin/tickets/' . (int)$ticket['id'] . '/assign') ?>" class="mb-4">
                    <?= csrf_field() ?>
                    <div class="mr-field">
                        <label class="mr-label" for="assigned_to">واگذاری به</label>
                        <select class="mr-select" id="assigned_to" name="assigned_to">
                            <option value="">بدون مسئول</option>
                            <?php foreach ($agents as $a): ?>
                                <option value="<?= (int)$a['id'] ?>" <?= (int)($ticket['assigned_to'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
                                    <?= e($a['first_name'] . ' ' . $a['last_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="mr-btn mr-btn--soft w-full" type="submit">ذخیره مسئول</button>
                </form>

                <form method="post" action="<?= url('/admin/tickets/' . (int)$ticket['id'] . '/priority') ?>" class="mb-4">
                    <?= csrf_field() ?>
                    <div class="mr-field">
                        <label class="mr-label" for="priority">اولویت</label>
                        <select class="mr-select" id="priority" name="priority">
                            <?php foreach ($priorities as $k => $label): ?>
                                <option value="<?= e($k) ?>" <?= $ticket['priority'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="mr-btn mr-btn--soft w-full" type="submit">ذخیره اولویت</button>
                </form>

                <form method="post" action="<?= url('/admin/tickets/' . (int)$ticket['id'] . '/status') ?>">
                    <?= csrf_field() ?>
                    <div class="mr-field">
                        <label class="mr-label" for="statusSelect">وضعیت</label>
                        <select class="mr-select" id="statusSelect" name="status">
                            <?php foreach ($statuses as $k => $label): ?>
                                <option value="<?= e($k) ?>" <?= $ticket['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="mr-btn mr-btn--primary w-full" type="submit">
                        <?= $closed ? 'بازگشایی / تغییر وضعیت' : 'تغییر وضعیت' ?>
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($ticket['resolved_at'] !== null): ?>
                <p class="text-xs text-muted mt-4">زمان حل: <?= jdate((string)$ticket['resolved_at'], 'Y/m/d H:i') ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php View::endSection();
