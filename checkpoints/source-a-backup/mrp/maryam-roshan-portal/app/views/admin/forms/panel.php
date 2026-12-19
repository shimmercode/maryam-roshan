<?php
use App\Services\Forms\FormWorkflowService;

/**
 * محتوای فرم برای پنل کشویی — یک fragment، نه یک صفحه.
 *
 * عمداً هیچ layout ای extend نمی‌کند: این خروجی با fetch داخل کشو تزریق
 * می‌شود. اگر کسی مستقیم به آدرس آن برود هم یک قطعه HTML معتبر می‌بیند، نه
 * خطا — که برای دیباگ و برای مرورگرهای بدون JS مفید است.
 *
 * @var array $submission @var array $sections @var array $data @var array $computed
 * @var array $transitions @var array $chainNext @var bool $canEdit @var int $autosave
 */

$sid    = (int)$submission['id'];
$status = (string)$submission['status'];
?>
<div class="fw-panel" data-panel-root>
    <header class="fw-panel__head">
        <div>
            <h2 class="fw-panel__title"><?= e((string)$submission['form_title']) ?></h2>
            <p class="fw-panel__meta">
                شماره <span class="mr-num"><?= fa((string)$submission['submission_no']) ?></span>
                · نسخه <span class="mr-num"><?= fa((int)$submission['version']) ?></span>
                <?php if (!empty($submission['staff_id'])): ?>
                    · پرسنل: <?= e(trim((string)($submission['staff_name'] ?? 'شماره ' . (int)$submission['staff_id']))) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="flex gap-2 items-center">
            <span class="mr-badge mr-badge--<?= e(FormWorkflowService::tone($status)) ?>">
                <?= e(FormWorkflowService::label($status)) ?>
            </span>
            <a class="mr-btn mr-btn--ghost mr-btn--sm"
               href="<?= url('/admin/forms/submissions/' . $sid) ?>" title="باز کردن در صفحه کامل">
                <i class="bi bi-arrows-fullscreen"></i>
            </a>
            <button type="button" class="mr-btn mr-btn--ghost mr-btn--sm" data-panel-close aria-label="بستن پنل">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </header>

    <?php if (!$canEdit): ?>
        <div class="mr-alert mr-alert--info">
            <i class="bi bi-eye"></i>
            این فرم در وضعیت «<?= e(FormWorkflowService::label($status)) ?>» است و فقط قابل مشاهده است.
        </div>
    <?php endif; ?>

    <form class="fw-form" method="post" id="panelForm_<?= $sid ?>"
          action="<?= url('/admin/forms/submissions/' . $sid . '/save') ?>"
          data-autosave="<?= $canEdit ? (int)$autosave : 0 ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="draft" value="1">

        <?= partial('form_fields', [
            'sections' => $sections,
            'data'     => $data,
            'canEdit'  => $canEdit,
            'bare'     => true,
        ]) ?>

        <?php if (!empty($computed['has_score'])): ?>
            <div class="fw-panel__score">
                <span class="fw-score-total__value mr-num"><?= fa((float)($computed['percent'] ?? 0)) ?>٪</span>
                <span class="fw-score-total__label">
                    <span class="mr-num"><?= fa((float)($computed['weighted_score'] ?? 0)) ?></span>
                    از <span class="mr-num"><?= fa((float)($computed['total_weight'] ?? 0)) ?></span> امتیاز
                </span>
            </div>
        <?php endif; ?>

        <?php if ($canEdit): ?>
            <div class="fw-panel__actions">
                <span class="fw-saved" aria-live="polite"></span>
                <button class="mr-btn mr-btn--ghost" type="submit" name="draft" value="1">
                    <i class="bi bi-save"></i> ذخیره پیش‌نویس
                </button>
                <button class="mr-btn mr-btn--primary" type="submit" name="draft" value="0">
                    <i class="bi bi-check2"></i> ذخیره کامل
                </button>
            </div>
        <?php endif; ?>
    </form>

    <?php if ($transitions !== []): ?>
        <section class="fw-panel__section">
            <h3 class="fw-panel__subtitle">اقدامات</h3>
            <?php foreach ($transitions as $t): ?>
                <form method="post" class="fw-action"
                      action="<?= url('/admin/forms/submissions/' . $sid . '/transition') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="to_status" value="<?= e((string)$t['to_status']) ?>">
                    <?php if (!empty($t['requires_comment'])): ?>
                        <textarea class="mr-textarea mb-2" rows="2" required name="comment"
                                  placeholder="دلیل این اقدام را بنویسید…"></textarea>
                    <?php endif; ?>
                    <button class="mr-btn mr-btn--block mr-btn--<?= FormWorkflowService::tone((string)$t['to_status']) === 'danger' ? 'danger' : 'primary' ?>"
                            type="submit"><?= e((string)$t['action_label']) ?></button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($chainNext !== []): ?>
        <section class="fw-panel__section">
            <h3 class="fw-panel__subtitle">مرحله بعد زنجیره</h3>
            <?php foreach ($chainNext as $n): ?>
                <form method="post" class="fw-action"
                      action="<?= url('/admin/forms/submissions/' . $sid . '/advance') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="target_form" value="<?= e((string)$n['target_form']) ?>">
                    <button class="mr-btn mr-btn--block mr-btn--ghost" type="submit">
                        <i class="bi <?= e((string)($n['target_icon'] ?? 'bi-arrow-left-circle')) ?>"></i>
                        <?= e((string)$n['label']) ?>
                    </button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
