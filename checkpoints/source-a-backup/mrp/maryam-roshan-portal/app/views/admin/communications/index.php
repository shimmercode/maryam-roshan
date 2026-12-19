<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $rows @var array $filters @var array $channels @var array $statuses
 * @var array $directions @var array $perChannel @var array $totals @var array $templates
 * @var int $page @var int $lastPage @var int $total @var array $query
 */

$statusPill = static fn (string $s): string => match ($s) {
    'DELIVERED', 'SENT' => 'sent',
    'FAILED'            => 'danger',
    default             => 'pending',
};
$channelIcon = static fn (string $c): string => match ($c) {
    'SMS'   => '💬',
    'EMAIL' => '✉️',
    'INAPP' => '🔔',
    'CALL'  => '📞',
    default => '📨',
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / بازاریابی</div>
        <h1>ارتباطات</h1>
        <p>گزارش یکپارچه پیام‌های ارسالی و دریافتی در همه کانال‌ها</p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/marketing/campaigns') ?>">کمپین‌ها</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'کل پیام‌ها', 'icon' => '📨', 'tone' => 'primary',
        'value' => fa((int)$totals['total']),
        'hint' => fa((int)$totals['campaign']) . ' مورد از کمپین‌ها',
    ]) ?>
    <?php foreach ($channels as $key => $label): $c = $perChannel[$key]; ?>
        <?= component('kpi', [
            'label' => $label, 'icon' => $channelIcon($key),
            'tone'  => $c['failed'] > 0 ? 'warning' : 'info',
            'value' => fa((int)$c['total']),
            'hint'  => fa((int)$c['sent']) . ' موفق · ' . fa((int)$c['failed']) . ' ناموفق'
                . ($c['inbound'] > 0 ? ' · ' . fa((int)$c['inbound']) . ' ورودی' : ''),
        ]) ?>
    <?php endforeach; ?>
    <?= component('kpi', [
        'label' => 'نرخ خطا', 'icon' => '⚠️', 'tone' => $totals['fail_rate'] > 0 ? 'danger' : 'success',
        'value' => fa($totals['fail_rate']) . '٪',
        'hint' => fa((int)$totals['failed']) . ' پیام ناموفق',
    ]) ?>
</section>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">گزارش ارتباطات</h2>
        <span class="text-xs text-muted"><?= fa($total) ?> رکورد</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/communications') ?>">
            <div class="mr-field">
                <label class="mr-label" for="channel">کانال</label>
                <select class="mr-select" id="channel" name="channel">
                    <option value="">همه</option>
                    <?php foreach ($channels as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['channel'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="direction">جهت</label>
                <select class="mr-select" id="direction" name="direction">
                    <option value="">همه</option>
                    <?php foreach ($directions as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['direction'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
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
                <label class="mr-label" for="from">از تاریخ</label>
                <input class="mr-input mr-num" id="from" name="from" value="<?= e($filters['from']) ?>" placeholder="۱۴۰۴/۰۶/۰۱">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="to">تا تاریخ</label>
                <input class="mr-input mr-num" id="to" name="to" value="<?= e($filters['to']) ?>" placeholder="۱۴۰۴/۰۶/۳۰">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="customer">مشتری</label>
                <input class="mr-input" id="customer" name="customer" value="<?= e($filters['customer']) ?>" placeholder="نام، موبایل یا گیرنده">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($rows === []): ?>
            <?= component('empty', [
                'icon' => '📨', 'title' => 'پیامی یافت نشد',
                'text' => 'هنوز پیامی ارسال یا دریافت نشده، یا فیلترها نتیجه‌ای ندارند.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>زمان</th>
                        <th>کانال</th>
                        <th>جهت</th>
                        <th>مشتری / گیرنده</th>
                        <th>پیام</th>
                        <th>منبع</th>
                        <th>وضعیت</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="text-xs"><?= jdate((string)$r['occurred_at'], 'Y/m/d H:i') ?></td>
                            <td class="text-xs">
                                <?= $channelIcon((string)$r['channel']) ?>
                                <?= e($channels[$r['channel']] ?? $r['channel']) ?>
                            </td>
                            <td class="text-xs"><?= e($directions[$r['direction']] ?? $r['direction']) ?></td>
                            <td class="text-xs">
                                <?php if ($r['customer_id'] !== null && $r['customer_name'] !== null): ?>
                                    <a href="<?= url('/admin/customers/' . (int)$r['customer_id']) ?>"><?= e($r['customer_name']) ?></a>
                                <?php endif; ?>
                                <div class="text-muted mr-num"><?= fa((string)($r['recipient'] ?? '—')) ?></div>
                            </td>
                            <td style="max-width:360px">
                                <?php if (!empty($r['subject'])): ?>
                                    <strong class="text-xs"><?= e((string)$r['subject']) ?></strong><br>
                                <?php endif; ?>
                                <span class="text-xs"><?= e(mb_substr((string)($r['body'] ?? ''), 0, 160)) ?></span>
                                <?php if (!empty($r['error'])): ?>
                                    <div class="text-xs text-danger"><?= e((string)$r['error']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs">
                                <?php if ($r['source'] === 'CAMPAIGN'): ?>
                                    <span class="bs vip">کمپین</span>
                                    <div class="text-muted"><?= e((string)($r['campaign_name'] ?? '')) ?></div>
                                <?php else: ?>
                                    <span class="text-muted"><?= e((string)($r['ref_type'] ?? 'تراکنشی')) ?></span>
                                    <?php if (!empty($r['provider'])): ?>
                                        <div class="text-muted"><?= e((string)$r['provider']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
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

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">قالب‌های پیام</h2>
        <span class="text-xs text-muted">فقط برای مشاهده — مدیریت قالب‌ها در بخش بازاریابی انجام می‌شود</span>
    </div>
    <div class="mr-card__body">
        <?php if ($templates === []): ?>
            <?= component('empty', ['icon' => '🧾', 'title' => 'قالب پیامی تعریف نشده است']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>کد</th><th>نام</th><th>کانال</th><th>موضوع</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    <?php foreach ($templates as $t): ?>
                        <tr>
                            <td class="text-xs mr-num"><?= e($t['code']) ?></td>
                            <td><?= e($t['name']) ?></td>
                            <td class="text-xs"><?= $channelIcon((string)$t['channel']) ?> <?= e($channels[$t['channel']] ?? $t['channel']) ?></td>
                            <td class="text-xs"><?= e($t['subject'] ?? '—') ?></td>
                            <td><?= component('status_badge', ['status' => $t['status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
