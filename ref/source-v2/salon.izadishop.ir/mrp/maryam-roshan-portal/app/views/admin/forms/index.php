<?php
use App\Core\View;

View::extend('admin');

/**
 * فهرست فرم‌ها — گروه‌بندی‌شده بر اساس دسته (بند ۳۳).
 *
 * @var array $forms @var array $grouped @var string $category @var array $categories
 * @var bool  $canDesign @var bool $canApprove @var int $inboxCount
 * @var bool  $canCreate @var array $staff
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');

$totalSubmissions = array_sum(array_map(static fn ($f) => (int)$f['submission_count'], $forms));
$totalPending     = array_sum(array_map(static fn ($f) => (int)$f['pending_count'], $forms));
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت</div>
        <h1>فرم‌ها</h1>
        <p>فرم‌های اداری، ارزیابی، قراردادها و تسویه — همه در یک جا با گردش کار و تاریخچه نسخه.</p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/forms/packages') ?>">
            <i class="bi bi-collection"></i> بسته‌ها و زنجیره‌ها
        </a>
        <?php if (can('forms.design')): ?>
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/forms/ranking') ?>">
                <i class="bi bi-bar-chart-steps"></i> جدول رتبه‌بندی
            </a>
        <?php endif; ?>
        <a class="mr-btn mr-btn--primary" href="<?= url('/admin/forms/inbox') ?>">
            <i class="bi bi-inbox"></i> کارتابل
            <?php if ($inboxCount > 0): ?>
                <span class="mr-badge mr-badge--danger"><?= fa($inboxCount) ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', ['label' => 'تعداد فرم‌های تعریف‌شده', 'icon' => '📋', 'value' => fa(count($forms))]) ?>
    <?= component('kpi', ['label' => 'نمونه‌های ثبت‌شده', 'icon' => '🗂', 'value' => fa($totalSubmissions), 'tone' => 'info']) ?>
    <?= component('kpi', ['label' => 'در انتظار بررسی', 'icon' => '⏳', 'value' => fa($totalPending), 'tone' => 'warning']) ?>
</section>

<!-- فیلتر دسته -->
<div class="mr-chips mb-4">
    <a class="mr-chip <?= $category === '' ? 'is-active' : '' ?>" href="<?= url('/admin/forms') ?>">همه</a>
    <?php foreach ($categories as $key => $label): ?>
        <a class="mr-chip <?= $category === $key ? 'is-active' : '' ?>"
           href="<?= url('/admin/forms?category=' . $key) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($forms === []): ?>
    <?= component('empty', [
        'title' => 'هنوز فرمی تعریف نشده است',
        'text'  => 'فرم‌های پایه سالن هنگام اولین بازدید از این بخش به‌صورت خودکار نصب می‌شوند. اگر این پیام را می‌بینید، اتصال پایگاه داده را بررسی کنید.',
        'icon'  => '📋',
    ]) ?>
<?php else: ?>
    <?php foreach ($grouped as $cat => $items): ?>
        <h2 class="mr-section-title"><?= e($categories[$cat] ?? $cat) ?></h2>
        <div class="form-cards mb-5">
            <?php foreach ($items as $f): ?>
                <?php
                /*
                 * هر کارت دو کار متفاوت انجام می‌دهد و عمداً از هم جدا شده‌اند:
                 *   کلیک روی خود کارت → فهرست نمونه‌های آن فرم (مرور)
                 *   دکمه «تکمیل فرم»   → باز شدن پنل کشویی برای پر کردن (اقدام)
                 *
                 * برای فرم‌های پرسنلی، انتخاب پرسنل پیش از باز شدن پنل اجباری
                 * است — چون «باید مشخص شود این فرم برای کدام پرسنل است».
                 */
                $formId = (int)$f['id'];
                $needsStaff = (string)$f['subject_type'] === 'STAFF';
                ?>
                <article class="form-card">
                    <a class="form-card__link" href="<?= url('/admin/forms/' . $formId) ?>">
                        <span class="form-card__icon">
                            <i class="bi <?= e((string)($f['icon'] ?? 'bi-file-earmark-text')) ?>"></i>
                        </span>
                        <span class="form-card__title"><?= e((string)$f['title']) ?></span>
                        <span class="form-card__desc"><?= e((string)($f['description'] ?? '')) ?></span>
                        <span class="form-card__meta">
                            <span><i class="bi bi-files"></i> <span class="mr-num"><?= fa((int)$f['submission_count']) ?></span> نمونه</span>
                            <?php if ((int)$f['pending_count'] > 0): ?>
                                <span class="mr-badge mr-badge--warning">
                                    <span class="mr-num"><?= fa((int)$f['pending_count']) ?></span> در انتظار
                                </span>
                            <?php endif; ?>
                            <?php if ((int)$f['is_active'] === 0): ?>
                                <span class="mr-badge mr-badge--muted">غیرفعال</span>
                            <?php endif; ?>
                        </span>
                    </a>

                    <?php if ($canCreate && (int)$f['is_active'] === 1): ?>
                        <form class="form-card__start" method="post" data-panel-form
                              action="<?= url('/admin/forms/' . $formId . '/start') ?>">
                            <?= csrf_field() ?>
                            <?php if ($needsStaff): ?>
                                <label class="sr-only" for="staff_<?= $formId ?>">پرسنل مربوط به این فرم</label>
                                <select class="mr-select mr-select--sm" id="staff_<?= $formId ?>"
                                        name="staff_id" required>
                                    <option value="">— این فرم برای کدام پرسنل است؟ —</option>
                                    <?php foreach ($staff as $s): ?>
                                        <option value="<?= (int)$s['id'] ?>"><?= e((string)$s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <button class="mr-btn mr-btn--primary mr-btn--sm mr-btn--block" type="submit">
                                <i class="bi bi-pencil-square"></i> تکمیل فرم
                            </button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php
View::endSection();

View::section('scripts');
?>
<script type="module" src="<?= asset('js/form-panel.js') ?>"></script>
<?php
View::endSection();
