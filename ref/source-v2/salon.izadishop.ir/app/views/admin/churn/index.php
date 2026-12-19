<?php
use App\Core\View;
use App\Services\ChurnScoringService;

View::extend('admin');
View::section('content');

/**
 * مدیریت ریزش — the at-risk worklist.
 *
 * @var array $rows @var array $filters @var array $buckets @var array $levels
 * @var array $summary @var array $branches @var bool $canChooseBranch
 * @var string|null $computedAt @var int $page @var int $lastPage @var int $total @var array $query
 */

$levelPill = static function (string $level): string {
    return match ($level) {
        ChurnScoringService::LEVEL_CRITICAL => 'danger',
        ChurnScoringService::LEVEL_HIGH     => 'low',
        ChurnScoringService::LEVEL_MEDIUM   => 'pending',
        default                             => 'active',
    };
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / CRM</div>
        <h1>مدیریت ریزش</h1>
        <p>
            مشتریانی که بر اساس رفتار واقعی خودشان در خطر از دست رفتن هستند
            <?php if ($computedAt !== null): ?>
                — آخرین محاسبه <?= jdate($computedAt, 'Y/m/d H:i') ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="flex gap-2 flex-wrap items-center">
        <?php if ($canChooseBranch && $branches !== []): ?>
            <form method="get" action="<?= url('/admin/churn') ?>" class="flex gap-2 items-center">
                <input type="hidden" name="bucket" value="<?= e($filters['bucket']) ?>">
                <select class="mr-select" name="branch_id" onchange="this.form.submit()">
                    <option value="">همه شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
        <?php if (can('customers.edit')): ?>
            <form method="post" action="<?= url('/admin/churn/recompute') ?>">
                <?= csrf_field() ?>
                <button class="mr-btn mr-btn--primary" type="submit">بازمحاسبه امتیازها</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'مشتریان امتیازدهی‌شده', 'icon' => '👥', 'tone' => 'primary',
        'value' => fa((int)$summary['total']), 'hint' => 'بر اساس آخرین محاسبه',
    ]) ?>
    <?= component('kpi', [
        'label' => 'سالم', 'icon' => '💚', 'tone' => 'success',
        'value' => fa((int)$summary['LOW']), 'hint' => 'ریسک کمتر از ۲۲',
    ]) ?>
    <?= component('kpi', [
        'label' => 'در معرض خطر', 'icon' => '⚠️', 'tone' => 'warning',
        'value' => fa((int)$summary['MEDIUM'] + (int)$summary['HIGH']),
        'hint' => fa((int)$summary['HIGH']) . ' مورد پرخطر',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بحرانی', 'icon' => '🚨', 'tone' => 'danger',
        'value' => fa((int)$summary['CRITICAL']), 'hint' => 'ریسک ۷۰ به بالا',
    ]) ?>
    <?= component('kpi', [
        'label' => 'میانگین ریسک', 'icon' => '📉', 'tone' => 'info',
        'value' => fa((float)$summary['avg_risk']), 'hint' => 'از ۱۰۰',
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <div class="mr-tabs tabs">
            <?php foreach ($buckets as $key => $label):
                $q = array_filter(['bucket' => $key, 'search' => $filters['search'], 'branch_id' => $filters['branch_id']],
                    static fn ($v) => $v !== null && $v !== '');
            ?>
                <a class="mr-tab tab <?= $filters['bucket'] === $key ? 'is-active' : '' ?>"
                   href="<?= url('/admin/churn') . ($q === [] ? '' : '?' . http_build_query($q)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <span class="text-xs text-muted"><?= fa($total) ?> مشتری</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/churn') ?>">
            <input type="hidden" name="bucket" value="<?= e($filters['bucket']) ?>">
            <?php if (!empty($filters['branch_id'])): ?>
                <input type="hidden" name="branch_id" value="<?= (int)$filters['branch_id'] ?>">
            <?php endif; ?>
            <div class="mr-field">
                <label class="mr-label" for="search">جستجو</label>
                <input class="mr-input" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="نام، موبایل یا کد مشتری">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($rows === []): ?>
            <?= component('empty', [
                'icon' => '📉', 'title' => 'موردی در این دسته نیست',
                'text' => 'یا هنوز محاسبه‌ای انجام نشده یا با این فیلترها مشتری‌ای پیدا نشد.',
                'actionHref' => '/admin/customers', 'actionLabel' => 'مشاهده مشتریان',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>مشتری</th>
                        <th>وضعیت</th>
                        <th>ریسک</th>
                        <th>سلامت</th>
                        <th>آخرین مراجعه</th>
                        <th>دلیل</th>
                        <th>مجموع خرید</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/customers/' . (int)$r['id']) ?>">
                                    <?= e($r['first_name'] . ' ' . $r['last_name']) ?>
                                </a>
                                <div class="text-xs text-muted mr-num"><?= fa((string)$r['mobile']) ?></div>
                            </td>
                            <td>
                                <span class="bs <?= $levelPill((string)$r['risk_level']) ?>">
                                    <?= e($levels[(string)$r['risk_level']] ?? (string)$r['risk_level']) ?>
                                </span>
                                <?php if ((int)$r['upcoming'] > 0): ?>
                                    <div class="text-xs text-muted">نوبت آینده دارد</div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num"><?= fa((float)$r['risk_score']) ?></td>
                            <td class="mr-num"><?= $r['health_score'] !== null ? fa((int)$r['health_score']) : '—' ?></td>
                            <td>
                                <?php if ($r['days_since_visit'] !== null): ?>
                                    <span class="mr-num"><?= fa((int)$r['days_since_visit']) ?></span> روز پیش
                                <?php else: ?>
                                    <span class="text-muted">بدون مراجعه</span>
                                <?php endif; ?>
                                <?php if ($r['last_visit_at'] !== null): ?>
                                    <div class="text-xs text-muted"><?= jdate((string)$r['last_visit_at']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs" style="max-width:320px"><?= e((string)($r['reasons'] ?? '—')) ?></td>
                            <td class="mr-num"><?= money($r['rfm_monetary'] ?? $r['total_spent'], false) ?></td>
                            <td class="mr-table__actions">
                                <?php if (can('customers.edit')): ?>
                                    <button class="mr-btn mr-btn--soft mr-btn--sm" type="button"
                                            data-action-customer="<?= (int)$r['id'] ?>"
                                            data-name="<?= e($r['first_name'] . ' ' . $r['last_name']) ?>"
                                            data-optin="<?= (int)$r['marketing_opt_in'] ?>">اقدام</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= component('pagination', ['page' => $page, 'lastPage' => $lastPage, 'query' => $query]) ?>
        <?php endif; ?>
    </div>
</div>

<?php if (can('customers.edit')): ?>
<div class="mr-modal" id="churnActionModal">
    <div class="mr-modal__panel">
        <div class="mr-card__head">
            <h2 class="mr-card__title">اقدام پیگیری — <span id="churnName"></span></h2>
            <button class="mr-iconbtn" type="button" data-modal-close="churnActionModal">✕</button>
        </div>
        <div class="mr-card__body">
            <form method="post" id="churnNoteForm" action="<?= url('/admin/churn/0/note') ?>">
                <?= csrf_field() ?>
                <div class="mr-field">
                    <label class="mr-label" for="churnNote">یادداشت پیگیری</label>
                    <textarea class="mr-input" id="churnNote" name="note" rows="2" maxlength="500"
                              placeholder="مثلاً: تماس گرفته شد، برای هفته آینده نوبت می‌گیرد."></textarea>
                </div>
                <button class="mr-btn mr-btn--soft w-full" type="submit">ثبت یادداشت</button>
            </form>

            <hr class="my-4">

            <form method="post" id="churnWinbackForm" action="<?= url('/admin/churn/0/winback') ?>">
                <?= csrf_field() ?>
                <div class="mr-field">
                    <label class="mr-label" for="churnMessage">پیام بازگشت (پیامک)</label>
                    <textarea class="mr-input" id="churnMessage" name="message" rows="3" maxlength="400"><?= e(setting('salon_name', 'سالن زیبایی مریم روشن')) ?> — دلمان برایتان تنگ شده! برای نوبت بعدی با ما تماس بگیرید.</textarea>
                    <span class="mr-help">ارسال در «ارتباطات» ثبت می‌شود. فقط برای مشتریانی که دریافت پیام را پذیرفته‌اند.</span>
                </div>
                <button class="mr-btn mr-btn--primary w-full" type="submit" id="churnWinbackBtn">ارسال پیام بازگشت</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';
const base = '<?= url('/admin/churn') ?>';
document.querySelectorAll('[data-action-customer]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.actionCustomer;
        document.getElementById('churnName').textContent = btn.dataset.name;
        document.getElementById('churnNoteForm').action = base + '/' + id + '/note';
        document.getElementById('churnWinbackForm').action = base + '/' + id + '/winback';
        const optIn = btn.dataset.optin === '1';
        const send = document.getElementById('churnWinbackBtn');
        send.disabled = !optIn;
        send.textContent = optIn ? 'ارسال پیام بازگشت' : 'مشتری پیام تبلیغاتی نمی‌پذیرد';
        openModal('churnActionModal');
    });
});
</script>
<?php View::endSection();
