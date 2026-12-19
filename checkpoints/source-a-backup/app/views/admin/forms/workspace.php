<?php
use App\Core\View;
use App\Services\Forms\FormWorkflowService;

View::extend('admin');

/**
 * Form Workspace — بند ۳۴.
 *
 * A dedicated full-page surface for filling one form: grouped sections, live
 * computed fields, autosave, the workflow action bar, and the immutable
 * history trail. Deliberately NOT a modal — these forms are long (a contract
 * has 16 fields) and a modal on a phone is where data goes to die.
 *
 * @var array $submission @var array $schema @var array $sections @var array $data
 * @var array $computed @var array $history @var array $transitions
 * @var array|null $ranking
 * @var bool  $canEdit @var bool $isOwner @var int $autosave
 */

$status  = (string)$submission['status'];
$tone    = FormWorkflowService::tone($status);
$sid     = (int)$submission['id'];
$hasScore = !empty($computed['has_score']);
$ranking  = $ranking ?? null;

/** Human labels for the non-transition history actions. */
$actionLabels = [
    'CREATED'     => 'ایجاد فرم',
    'SAVED'       => 'ذخیره اطلاعات',
    'SAVED_DRAFT' => 'ذخیره پیش‌نویس',
    'TRANSITION'  => 'تغییر وضعیت',
];

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/forms') ?>">فرم‌ها</a> /
            <a href="<?= url('/admin/forms/' . (int)$submission['form_id']) ?>"><?= e((string)$submission['form_title']) ?></a>
        </div>
        <h1><?= e((string)$submission['form_title']) ?></h1>
        <p>
            شماره <span class="mr-num"><?= fa((string)$submission['submission_no']) ?></span>
            · نسخه <span class="mr-num"><?= fa((int)$submission['version']) ?></span>
            <?php if (!empty($submission['staff_id'])): ?>
                · پرسنل:
                <a href="<?= url('/admin/staff/' . (int)$submission['staff_id']) ?>">
                    <?= e(trim((string)($submission['staff_name'] ?? 'پرسنل #' . (int)$submission['staff_id']))) ?>
                </a>
            <?php endif; ?>
        </p>
    </div>
    <div class="flex gap-2 items-center">
        <span class="mr-badge mr-badge--<?= e($tone) ?>"><?= e(FormWorkflowService::label($status)) ?></span>
        <a class="mr-btn mr-btn--ghost mr-btn--sm" href="<?= url('/admin/forms/submissions/' . $sid . '/print') ?>" target="_blank">
            <i class="bi bi-printer"></i> چاپ
        </a>
    </div>
</div>

<?php if ((int)$submission['locked'] === 1): ?>
    <div class="mr-alert mr-alert--success mb-4">
        <i class="bi bi-lock-fill"></i>
        این فرم تأیید و قفل شده است. محتوای آن دیگر قابل تغییر نیست؛ برای اصلاح باید نمونه تازه‌ای ایجاد شود.
    </div>
<?php elseif ($status === 'NEEDS_REVISION'): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        <i class="bi bi-exclamation-triangle"></i>
        این فرم برای اصلاح بازگردانده شده است.
        <?php if (!empty($submission['review_comment'])): ?>
            <strong>نظر بررسی‌کننده:</strong> <?= e((string)$submission['review_comment']) ?>
        <?php endif; ?>
    </div>
<?php elseif (!$canEdit): ?>
    <div class="mr-alert mr-alert--info mb-4">
        <i class="bi bi-eye"></i>
        این فرم در وضعیت «<?= e(FormWorkflowService::label($status)) ?>» است و شما فقط می‌توانید آن را مشاهده کنید.
    </div>
<?php endif; ?>

<div class="fw-layout">
    <!-- ------------------------------------------------ فرم اصلی -->
    <form class="fw-form" method="post" id="formWorkspace"
          action="<?= url('/admin/forms/submissions/' . $sid . '/save') ?>"
          data-autosave="<?= $canEdit ? (int)$autosave : 0 ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="draft" value="1" id="draftFlag">

        <?= partial('form_fields', [
            'sections' => $sections,
            'data'     => $data,
            'canEdit'  => $canEdit,
            'bare'     => false,
        ]) ?>

        <?php if ($canEdit): ?>
            <div class="fw-actionbar mr-no-print">
                <span class="fw-saved" id="autosaveStatus" aria-live="polite"></span>
                <button class="mr-btn mr-btn--ghost" type="submit" name="draft" value="1">
                    <i class="bi bi-save"></i> ذخیره پیش‌نویس
                </button>
                <button class="mr-btn mr-btn--primary" type="submit" name="draft" value="0">
                    <i class="bi bi-check2"></i> ذخیره کامل
                </button>
            </div>
        <?php endif; ?>
    </form>

    <!-- ------------------------------------------------ ستون کناری -->
    <aside class="fw-side">
        <?php if ($hasScore): ?>
            <section class="mr-card mb-4">
                <div class="mr-card__head"><h2 class="mr-card__title">امتیاز محاسبه‌شده</h2></div>
                <div class="mr-card__body">
                    <div class="fw-score-total">
                        <span class="fw-score-total__value mr-num" id="scorePercent">
                            <?= fa((float)($computed['percent'] ?? 0)) ?>٪
                        </span>
                        <span class="fw-score-total__label">
                            <span class="mr-num" id="scoreEarned"><?= fa((float)($computed['weighted_score'] ?? 0)) ?></span>
                            از
                            <span class="mr-num"><?= fa((float)($computed['total_weight'] ?? 0)) ?></span>
                            امتیاز
                        </span>
                    </div>
                    <div class="fw-score-bar"><div class="fw-score-bar__fill" id="scoreBar"
                         style="width: <?= (float)($computed['percent'] ?? 0) ?>%"></div></div>
                    <p class="text-xs text-muted mt-3">
                        این عدد به‌صورت خودکار از وزن شاخص‌ها محاسبه می‌شود و مبنای امتیازبندی و رتبه‌بندی دوره است.
                    </p>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($ranking !== null): ?>
            <?php
            /*
             * رتبه و اقدام مدیریتی — جدول آیین‌نامه، آذر ۱۴۰۴.
             *
             * اقدام به «چندمین بار متوالی» بستگی دارد، پس شماره مرتبه صریح
             * نشان داده می‌شود؛ بدون آن، «جریمه پانزده درصد» بی‌دلیل به نظر
             * می‌رسد. هشدار حق فسخ جدا و پررنگ است چون پیامد حقوقی دارد و
             * نباید با جریمه مالی یکی دیده شود.
             */
            ?>
            <section class="mr-card mb-4">
                <div class="mr-card__head">
                    <h2 class="mr-card__title">رتبه و اقدام مدیریتی</h2>
                </div>
                <div class="mr-card__body">
                    <div class="fw-rank">
                        <span class="mr-badge mr-badge--<?= e((string)$ranking['tone']) ?> fw-rank__badge">
                            <?= e((string)$ranking['rank']) ?>
                        </span>
                        <span class="fw-rank__outcome"><?= e((string)$ranking['outcome']) ?></span>
                    </div>

                    <dl class="fw-rank__meta">
                        <dt>مرتبه</dt>
                        <dd>
                            <span class="mr-num"><?= fa((int)$ranking['occurrence']) ?></span>
                            <?= (int)$ranking['occurrence'] > 1 ? 'بار متوالی' : 'بار (نخست)' ?>
                        </dd>
                        <dt>اقدام</dt>
                        <dd><?= e((string)$ranking['action']) ?></dd>
                    </dl>

                    <?php if (!empty($ranking['termination_right'])): ?>
                        <div class="mr-alert mr-alert--warning mt-3">
                            <strong>هشدار حق فسخ</strong>
                            <p class="mb-0"><?= e((string)$ranking['notes']) ?></p>
                        </div>
                    <?php elseif (($ranking['notes'] ?? '') !== ''): ?>
                        <p class="text-xs text-muted mt-3"><?= e((string)$ranking['notes']) ?></p>
                    <?php endif; ?>

                    <p class="text-xs text-muted mt-3">
                        مبنا: جدول امتیازبندی و رتبه‌بندی آیین‌نامه داخلی (آذر ۱۴۰۴)، مواد ۳۸ و ۳۹.
                        اقدام نهایی پس از تأیید فرم و در صورتجلسه ابلاغ می‌شود.
                    </p>
                </div>
            </section>
        <?php endif; ?>

        <?php
        /*
         * زنجیره فرم‌ها — «فرم‌ها به همدیگر پیوسته هستند».
         *
         * سه چیز اینجا نشان داده می‌شود و هر سه لازم‌اند:
         *   ۱. این فرم از کجا آمده (مرحله قبل) — برای راستی‌آزمایی اعداد پیش‌خوان‌شده
         *   ۲. از این فرم چه ساخته شده (مراحل بعد) — تا کسی دوباره نسازد
         *   ۳. دکمه ساخت مرحله بعد، فقط وقتی وضعیت فرم اجازه می‌دهد
         */
        $chainSource = $chainSource ?? null;
        $chainNext   = $chainNext ?? [];
        $chainDone   = $chainDone ?? [];
        $chainPacks  = $chainPacks ?? [];
        ?>
        <?php if ($chainSource !== null || $chainNext !== [] || $chainDone !== [] || $chainPacks !== []): ?>
            <section class="mr-card mb-4 mr-no-print">
                <div class="mr-card__head"><h2 class="mr-card__title">زنجیره فرم‌ها</h2></div>
                <div class="mr-card__body">
                    <?php if ($chainSource !== null): ?>
                        <div class="fw-chain__from">
                            <span class="fw-chain__label">برگرفته از</span>
                            <a href="<?= url('/admin/forms/submissions/' . (int)$chainSource['id']) ?>">
                                <?= e((string)$chainSource['form_title']) ?>
                                <span class="mr-num">(<?= fa((string)$chainSource['submission_no']) ?>)</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if ($chainPacks !== []): ?>
                        <div class="fw-chain__packs">
                            <?php foreach ($chainPacks as $pack): ?>
                                <a class="mr-badge mr-badge--info"
                                   href="<?= url('/admin/forms/packages/' . (int)$pack['id']) ?>">
                                    <i class="bi bi-collection"></i> <?= e((string)$pack['title']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($chainDone !== []): ?>
                        <div class="fw-chain__done">
                            <span class="fw-chain__label">مراحل ساخته‌شده از این فرم</span>
                            <ul>
                                <?php foreach ($chainDone as $d): ?>
                                    <li>
                                        <a href="<?= url('/admin/forms/submissions/' . (int)$d['id']) ?>">
                                            <?= e((string)$d['form_title']) ?>
                                        </a>
                                        <span class="mr-badge mr-badge--<?= e(FormWorkflowService::tone((string)$d['status'])) ?>">
                                            <?= e(FormWorkflowService::label((string)$d['status'])) ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($chainNext === []): ?>
                        <p class="text-xs text-muted mb-0">
                            مرحله بعدی در وضعیت فعلی این فرم در دسترس نیست. معمولاً پس از تأیید نهایی فعال می‌شود.
                        </p>
                    <?php else: ?>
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
                        <p class="text-xs text-muted mb-0 mt-2">
                            مقادیر مشترک به‌صورت خودکار در فرم بعدی پیش‌خوان می‌شوند؛ نسخه امضاشده این فرم دست‌نخورده می‌ماند.
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- اقدامات گردش کار -->
        <section class="mr-card mb-4 mr-no-print">
            <div class="mr-card__head"><h2 class="mr-card__title">اقدامات</h2></div>
            <div class="mr-card__body">
                <?php if ($transitions === []): ?>
                    <p class="text-sm text-muted mb-0">
                        در وضعیت فعلی اقدامی برای شما تعریف نشده است.
                    </p>
                <?php else: ?>
                    <?php foreach ($transitions as $t): ?>
                        <form method="post" action="<?= url('/admin/forms/submissions/' . $sid . '/transition') ?>"
                              class="fw-action">
                            <?= csrf_field() ?>
                            <input type="hidden" name="to_status" value="<?= e((string)$t['to_status']) ?>">
                            <?php if (!empty($t['requires_comment'])): ?>
                                <label class="mr-label" for="c_<?= e((string)$t['to_status']) ?>">توضیح (الزامی)</label>
                                <textarea class="mr-textarea mb-2" rows="2" required
                                          id="c_<?= e((string)$t['to_status']) ?>" name="comment"
                                          placeholder="دلیل این اقدام را بنویسید…"></textarea>
                            <?php endif; ?>
                            <button class="mr-btn mr-btn--block mr-btn--<?= FormWorkflowService::tone((string)$t['to_status']) === 'danger' ? 'danger' : 'primary' ?>"
                                    type="submit">
                                <?= e((string)$t['action_label']) ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- تاریخچه نسخه و وضعیت -->
        <section class="mr-card mr-no-print">
            <div class="mr-card__head"><h2 class="mr-card__title">تاریخچه</h2></div>
            <div class="mr-card__body fw-history">
                <?php if ($history === []): ?>
                    <p class="text-sm text-muted mb-0">هنوز رویدادی ثبت نشده است.</p>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <div class="fw-history__item">
                            <div class="fw-history__dot" data-tone="<?= e(FormWorkflowService::tone((string)($h['to_status'] ?? ''))) ?>"></div>
                            <div>
                                <div class="fw-history__title">
                                    <?php if (!empty($h['to_status'])): ?>
                                        <?= e(FormWorkflowService::label((string)($h['from_status'] ?? ''))) ?>
                                        ← <?= e(FormWorkflowService::label((string)$h['to_status'])) ?>
                                    <?php else: ?>
                                        <?= e($actionLabels[(string)$h['action']] ?? (string)$h['action']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-history__meta">
                                    <?= e((string)($h['actor_name'] ?? 'سیستم')) ?>
                                    · <?= jdate((string)$h['created_at'], 'j F Y — H:i') ?>
                                </div>
                                <?php if (!empty($h['comment'])): ?>
                                    <div class="fw-history__comment"><?= e((string)$h['comment']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
<?php
View::endSection();

View::section('scripts');
?>
<script type="module" src="<?= asset('js/form-workspace.js') ?>"></script>
<?php
View::endSection();
