<?php
use App\Core\View;
use App\Services\Forms\FormWorkflowService;

View::extend('admin');

/**
 * نمای یک بسته — مراحل پشت سر هم با پیشرفت.
 *
 * هدف طراحی: مدیر باید در یک نگاه بفهمد «چه چیزی هنوز مانده». پس مراحل
 * ناتمام باز و برجسته‌اند، و هر مرحله دکمه ساخت مستقیم دارد؛ رفتن به فهرست
 * فرم‌ها و پیدا کردن دوباره پرسنل، همان اصطکاکی است که باعث می‌شود بسته‌ها
 * نیمه‌کاره بمانند.
 *
 * @var array $instance @var array $steps @var int $progress @var bool $complete
 * @var bool  $canCreate
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');
$iid = (int)$instance['id'];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/forms') ?>">فرم‌ها</a> /
            <a href="<?= url('/admin/forms/packages') ?>">بسته‌ها</a>
        </div>
        <h1><?= e((string)($instance['title'] ?? $instance['chain_title'])) ?></h1>
        <p><?= e((string)($instance['description'] ?? '')) ?></p>
    </div>
    <div class="flex items-center gap-2">
        <span class="mr-badge mr-badge--<?= $complete ? 'success' : 'warning' ?>">
            <?= $complete ? 'تکمیل‌شده' : 'در جریان' ?>
        </span>
        <?php
        /*
         * چاپ ترکیبی: همه مدارک بسته در یک سند پیوسته با برگه پوشش و یک
         * برگه امضای واحد. «قرارداد + الحاقیات + آیین‌نامه» یک بسته واحد
         * است و باید یک‌جا امضا شود، نه سه فایل جدا.
         */
        ?>
        <a class="mr-btn mr-btn--ghost mr-btn--sm" target="_blank" rel="noopener"
           href="<?= url('/admin/forms/packages/' . $iid . '/print') ?>">
            <i class="bi bi-printer"></i> چاپ کل بسته
        </a>
        <?php if (!$complete): ?>
            <a class="mr-btn mr-btn--ghost mr-btn--sm" target="_blank" rel="noopener"
               href="<?= url('/admin/forms/packages/' . $iid . '/print?drafts=1') ?>">
                چاپ با پیش‌نویس‌ها
            </a>
        <?php endif; ?>
    </div>
</div>

<section class="mr-card mb-4">
    <div class="mr-card__body">
        <div class="flex items-center justify-between mb-2">
            <span class="text-sm">پیشرفت مراحل الزامی</span>
            <strong class="mr-num"><?= fa($progress) ?>٪</strong>
        </div>
        <div class="fw-score-bar"><div class="fw-score-bar__fill" style="width: <?= (int)$progress ?>%"></div></div>
    </div>
</section>

<div class="fw-steps">
    <?php foreach ($steps as $step): ?>
        <?php
        $subs   = $step['submissions'] ?? [];
        $done   = !empty($step['done']);
        $canAdd = $canCreate && !empty($step['form_id'])
            && ((int)$step['allow_many'] === 1 || $subs === []);
        ?>
        <section class="fw-step <?= $done ? 'is-done' : '' ?>">
            <div class="fw-step__no mr-num"><?= fa((int)$step['step_no']) ?></div>
            <div class="fw-step__body">
                <div class="fw-step__head">
                    <h2 class="fw-step__title">
                        <?= e((string)($step['title'] ?? $step['form_title'] ?? $step['form_code'])) ?>
                        <?php if ((int)$step['is_required'] === 0): ?>
                            <span class="mr-badge mr-badge--muted">اختیاری</span>
                        <?php endif; ?>
                    </h2>
                    <?php if ($done): ?>
                        <span class="mr-badge mr-badge--success"><i class="bi bi-check2"></i> تأییدشده</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($step['hint'])): ?>
                    <p class="fw-step__hint"><?= e((string)$step['hint']) ?></p>
                <?php endif; ?>

                <?php if (empty($step['form_id'])): ?>
                    <div class="mr-alert mr-alert--warning">
                        فرم «<?= e((string)$step['form_code']) ?>» در سامانه یافت نشد یا حذف شده است.
                    </div>
                <?php elseif ($subs === []): ?>
                    <p class="text-sm text-muted">هنوز فرمی برای این مرحله ثبت نشده است.</p>
                <?php else: ?>
                    <ul class="fw-step__list">
                        <?php foreach ($subs as $s): ?>
                            <li>
                                <a href="<?= url('/admin/forms/submissions/' . (int)$s['id']) ?>">
                                    <span class="mr-num"><?= fa((string)$s['submission_no']) ?></span>
                                    — <?= e((string)$s['form_title']) ?>
                                </a>
                                <span class="mr-badge mr-badge--<?= e(FormWorkflowService::tone((string)$s['status'])) ?>">
                                    <?= e(FormWorkflowService::label((string)$s['status'])) ?>
                                </span>
                                <button type="button" class="mr-btn mr-btn--ghost mr-btn--sm"
                                        data-form-panel="<?= url('/admin/forms/submissions/' . (int)$s['id'] . '/panel') ?>">
                                    <i class="bi bi-window-sidebar"></i> پنل
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($canAdd): ?>
                    <form method="post" action="<?= url('/admin/forms/packages/' . $iid . '/steps') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_code" value="<?= e((string)$step['form_code']) ?>">
                        <button class="mr-btn mr-btn--primary mr-btn--sm" type="submit">
                            <i class="bi bi-plus-lg"></i>
                            <?= $subs === [] ? 'ایجاد و تکمیل این مرحله' : 'افزودن مورد دیگر' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?php
View::endSection();

View::section('scripts');
?>
<script type="module" src="<?= asset('js/form-panel.js') ?>"></script>
<?php
View::endSection();
