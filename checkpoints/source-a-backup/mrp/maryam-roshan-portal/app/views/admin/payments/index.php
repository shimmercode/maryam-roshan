<?php
use App\Core\View;
View::extend('admin');
View::section('content');
/**
 * دفتر پرداخت‌ها.
 *
 * @var array $rows @var array $filters @var array $totals @var array $byMethod
 * @var array $methods @var array $branches @var array $types @var array $statuses
 * @var float $todayNet @var int $page @var int $lastPage @var int $total
 * @var bool  $canChooseBranch
 */
$query = [
    'from'   => $filters['from'],
    'to'     => $filters['to'],
    'branch' => $filters['branch_id'],
    'method' => $filters['method'],
    'status' => $filters['status'],
    'type'   => $filters['type'],
    'search' => $filters['search'],
];
$exportUrl = url('/admin/payments/export') . '?' . http_build_query(array_filter($query, static fn ($v) => $v !== null && $v !== ''));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / فروش و مالی</div>
        <h1>پرداخت‌ها</h1>
        <p>
            از <?= jdate($filters['from'], 'j F Y') ?> تا <?= jdate($filters['to'], 'j F Y') ?> —
            <span class="mr-num"><?= fa($total) ?></span> تراکنش ثبت شده است
        </p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <a class="mr-btn mr-btn--ghost" href="<?= e($exportUrl) ?>">خروجی CSV</a>
        <a class="mr-btn mr-btn--primary" href="<?= url('/admin/pos') ?>">صندوق فروش</a>
    </div>
</div>

<section class="kg">
    <?= component('kpi', [
        'label' => 'خالص دوره', 'icon' => '💰', 'tone' => 'primary',
        'value' => money($totals['net'] ?? 0, false), 'hint' => 'تومان — پس از کسر بازپرداخت‌ها',
    ]) ?>
    <?= component('kpi', [
        'label' => 'دریافتی موفق', 'icon' => '✅', 'tone' => 'success',
        'value' => money($totals['inflow'] ?? 0, false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بازپرداخت', 'icon' => '↩️', 'tone' => 'danger',
        'value' => money($totals['refunds'] ?? 0, false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'در انتظار تسویه', 'icon' => '⏳', 'tone' => 'warning',
        'value' => money($totals['pending'] ?? 0, false), 'hint' => 'تومان',
    ]) ?>
    <?= component('kpi', [
        'label' => 'خالص امروز', 'icon' => '📅', 'tone' => 'info',
        'value' => money($todayNet, false), 'hint' => jdate(date('Y-m-d'), 'j F Y'),
    ]) ?>
</section>

<?php if ($byMethod !== []): ?>
    <div class="mr-card mb-4">
        <div class="mr-card__head">
            <h2 class="mr-card__title">تفکیک روش پرداخت در این دوره</h2>
            <span class="text-xs text-muted">فقط تراکنش‌های موفق</span>
        </div>
        <div class="mr-card__body">
            <div class="kg" style="margin-bottom:0">
                <?php foreach ($byMethod as $m): ?>
                    <?= component('kpi', [
                        'label' => (string)$m['method_name'],
                        'icon'  => '💳',
                        'tone'  => 'info',
                        'value' => money($m['amount'], false),
                        'hint'  => fa((int)$m['payments_count']) . ' تراکنش',
                    ]) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<form class="mr-card mb-4" method="get" action="<?= url('/admin/payments') ?>">
    <div class="mr-card__body grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="mr-field mb-0 col-span-2">
            <label class="mr-label" for="search">جستجو</label>
            <input class="mr-input" id="search" name="search" maxlength="80"
                   placeholder="شماره پرداخت، شماره فاکتور، نام یا موبایل مشتری"
                   value="<?= e($filters['search']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="from">از تاریخ</label>
            <input class="mr-input mr-num" id="from" name="from" type="date" dir="ltr" value="<?= e($filters['from']) ?>">
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="to">تا تاریخ</label>
            <input class="mr-input mr-num" id="to" name="to" type="date" dir="ltr" value="<?= e($filters['to']) ?>">
        </div>

        <?php if ($canChooseBranch): ?>
            <div class="mr-field mb-0">
                <label class="mr-label" for="branch">شعبه</label>
                <select class="mr-select" id="branch" name="branch">
                    <option value="">همه شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="mr-field mb-0">
            <label class="mr-label" for="method">روش پرداخت</label>
            <select class="mr-select" id="method" name="method">
                <option value="">همه</option>
                <?php foreach ($methods as $m): ?>
                    <option value="<?= e($m['slug']) ?>" <?= ($filters['method'] ?? '') === $m['slug'] ? 'selected' : '' ?>>
                        <?= e($m['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="status">وضعیت</label>
            <select class="mr-select" id="status" name="status">
                <option value="">همه</option>
                <?php foreach ($statuses as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mr-field mb-0">
            <label class="mr-label" for="type">نوع تراکنش</label>
            <select class="mr-select" id="type" name="type">
                <option value="">همه</option>
                <?php foreach ($types as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= ($filters['type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button class="mr-btn mr-btn--primary flex-1" type="submit">اعمال فیلتر</button>
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/payments') ?>">حذف</a>
        </div>
    </div>
</form>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">دفتر پرداخت‌ها</h2>
        <span class="text-xs text-muted">مرتب‌شده بر اساس زمان پرداخت</span>
    </div>
    <div class="mr-card__body">
        <?php if ($rows === []): ?>
            <?= component('empty', [
                'icon'  => '💳',
                'title' => 'پرداختی در این بازه ثبت نشده است',
                'text'  => 'بازه تاریخ یا فیلترها را تغییر دهید، یا اولین پرداخت را از صندوق فروش ثبت کنید.',
                'actionHref' => '/admin/pos', 'actionLabel' => 'صندوق فروش',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                    <tr>
                        <th>شماره پرداخت</th>
                        <th>فاکتور</th>
                        <th>مشتری</th>
                        <th>مبلغ</th>
                        <th>روش</th>
                        <th>نوع</th>
                        <th>زمان پرداخت</th>
                        <th>شعبه</th>
                        <th>ثبت‌کننده</th>
                        <th>وضعیت</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $p): ?>
                        <tr>
                            <td class="mr-num text-xs" dir="ltr"><?= e($p['payment_number']) ?></td>
                            <td>
                                <?php if (!empty($p['invoice_id'])): ?>
                                    <a class="mr-num" dir="ltr" href="<?= url('/admin/invoices/' . (int)$p['invoice_id']) ?>">
                                        <?= e($p['invoice_number']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= url('/admin/customers/' . (int)$p['customer_id']) ?>">
                                    <?= e(trim((string)$p['first_name'] . ' ' . (string)$p['last_name'])) ?>
                                </a>
                                <div class="text-xs text-muted mr-num" dir="ltr"><?= fa((string)$p['mobile']) ?></div>
                            </td>
                            <td class="mr-num <?= $p['type'] === 'REFUND' ? 'text-danger' : '' ?>">
                                <?= $p['type'] === 'REFUND' ? '−' : '' ?><?= money($p['amount'], false) ?>
                            </td>
                            <td><?= e((string)($p['method_name'] ?? $p['method_slug'])) ?></td>
                            <td class="text-xs"><?= e($types[$p['type']] ?? (string)$p['type']) ?></td>
                            <td class="mr-num text-xs"><?= jdate((string)$p['paid_at'], 'Y/m/d H:i') ?></td>
                            <td class="text-xs"><?= e((string)($p['branch_name'] ?? '—')) ?></td>
                            <td class="text-xs"><?= e(trim((string)($p['recorded_by'] ?? '')) ?: '—') ?></td>
                            <td><?= component('status_badge', ['status' => $p['status']]) ?></td>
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
