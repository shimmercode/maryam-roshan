<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $orders @var array $statuses @var array $filters @var array $suppliers
 * @var array $summary @var int $page @var int $lastPage @var int $total @var array $query
 */

$statusPill = static fn (string $s): string => match ($s) {
    'DRAFT'     => 'pending',
    'ORDERED'   => 'open',
    'PARTIAL'   => 'low',
    'RECEIVED'  => 'completed',
    default     => 'inactive',
};
$age = static function (int $days): string {
    return $days < 1 ? 'امروز' : fa($days) . ' روز پیش';
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / انبار و تأمین</div>
        <h1>درخواست خرید</h1>
        <p>چرخهٔ خرید: ثبت سفارش، ارسال به تأمین‌کننده و رسید کالا در انبار</p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/suppliers') ?>">تأمین‌کنندگان</a>
        <?php if (can('inventory.manage')): ?>
            <a class="mr-btn mr-btn--primary" href="<?= url('/admin/procurement/create') ?>">سفارش خرید جدید</a>
        <?php endif; ?>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'سفارش‌های باز', 'icon' => '🛒', 'tone' => 'primary',
        'value' => fa((int)($summary['draft_count'] ?? 0) + (int)($summary['ordered_count'] ?? 0) + (int)($summary['partial_count'] ?? 0)),
        'hint'  => fa((int)($summary['draft_count'] ?? 0)) . ' پیش‌نویس · ' . fa((int)($summary['ordered_count'] ?? 0)) . ' ارسال‌شده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'دریافت جزئی', 'icon' => '📦', 'tone' => 'warning',
        'value' => fa((int)($summary['partial_count'] ?? 0)), 'hint' => 'در انتظار تکمیل رسید',
    ]) ?>
    <?= component('kpi', [
        'label' => 'دریافت شده', 'icon' => '✅', 'tone' => 'success',
        'value' => fa((int)($summary['received_count'] ?? 0)),
        'hint'  => 'از ' . fa((int)($summary['total'] ?? 0)) . ' سفارش',
    ]) ?>
    <?= component('kpi', [
        'label' => 'ارزش سفارش‌های باز', 'icon' => '💰', 'tone' => 'info',
        'value' => money($summary['open_value'] ?? 0, false),
        'hint'  => 'کل خرید: ' . money($summary['total_value'] ?? 0, false),
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">سفارش‌های خرید</h2>
        <span class="text-xs text-muted"><?= fa($total) ?> مورد</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/procurement') ?>">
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
                <label class="mr-label" for="supplier">تأمین‌کننده</label>
                <select class="mr-select" id="supplier" name="supplier">
                    <option value="">همه</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (int)($filters['supplier'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="search">جستجو</label>
                <input class="mr-input" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="شمارهٔ سفارش یا تأمین‌کننده">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($orders === []): ?>
            <?= component('empty', [
                'icon' => '🛒', 'title' => 'سفارش خریدی یافت نشد',
                'text' => 'هنوز سفارش خریدی ثبت نشده است.',
                'actionHref' => can('inventory.manage') ? '/admin/procurement/create' : null,
                'actionLabel' => 'ثبت سفارش خرید',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>شماره</th>
                        <th>تأمین‌کننده</th>
                        <th>شعبه</th>
                        <th>تاریخ</th>
                        <th>اقلام</th>
                        <th>دریافت‌شده</th>
                        <th>مبلغ</th>
                        <th>وضعیت</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $o):
                        $ordered  = (float)$o['ordered_qty'];
                        $received = (float)$o['received_qty'];
                        $percent  = $ordered > 0 ? min(100, round($received / $ordered * 100)) : 0;
                    ?>
                        <tr>
                            <td class="mr-num text-xs">
                                <a href="<?= url('/admin/procurement/' . (int)$o['id']) ?>"><?= fa((string)$o['po_number']) ?></a>
                                <div class="text-muted"><?= $age((int)$o['age_days']) ?></div>
                            </td>
                            <td>
                                <?= e($o['supplier_name']) ?>
                                <div class="text-xs text-muted mr-num"><?= fa((string)($o['supplier_phone'] ?? '')) ?></div>
                            </td>
                            <td class="text-xs"><?= e($o['branch_name'] ?? '—') ?></td>
                            <td class="text-xs">
                                <?= jdate((string)$o['order_date']) ?>
                                <?php if ($o['expected_date'] !== null): ?>
                                    <div class="text-muted">تحویل: <?= jdate((string)$o['expected_date']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num"><?= fa((int)$o['line_count']) ?></td>
                            <td class="mr-num text-xs">
                                <?= fa($received) ?> / <?= fa($ordered) ?>
                                <div class="text-muted"><?= fa($percent) ?>٪ · <?= fa((int)$o['receipt_count']) ?> رسید</div>
                            </td>
                            <td class="mr-num"><?= money($o['total'], false) ?></td>
                            <td><span class="bs <?= $statusPill((string)$o['status']) ?>"><?= e($statuses[$o['status']] ?? $o['status']) ?></span></td>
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
