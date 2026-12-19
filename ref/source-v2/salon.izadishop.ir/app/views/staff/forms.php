<?php
use App\Core\View;
use App\Services\Forms\FormWorkflowService;

View::extend('portal');

/**
 * «فرم‌های من» — پرتال پرسنل، موبایل‌محور.
 *
 * @var array $rows @var array $available @var array $counts @var array $statuses
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<style>
  /* Card list instead of a table: a table on a 360px screen is unusable. */
  .sf-list { display: flex; flex-direction: column; gap: var(--mr-s3); }
  .sf-item {
    display: flex; align-items: center; gap: var(--mr-s3);
    padding: var(--mr-s4);
    background: var(--mr-surface);
    border: 1px solid var(--mr-line);
    border-radius: var(--mr-radius);
    text-decoration: none; color: inherit;
    min-height: 68px;
  }
  .sf-item__icon {
    flex: 0 0 40px; width: 40px; height: 40px;
    display: grid; place-items: center;
    border-radius: var(--mr-radius-sm);
    background: var(--mr-primary-soft); color: var(--mr-primary);
  }
  /* The three lines must stack; without this the flex parent lays the spans
     out inline and the title runs into its own meta line. */
  .sf-item__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
  .sf-item__title { font-weight: 600; font-size: var(--mr-fs-sm); }
  .sf-item__meta  { font-size: var(--mr-fs-xs); color: var(--mr-muted); }
  .sf-item__note {
    margin-top: 4px; padding: 4px 8px;
    font-size: var(--mr-fs-xs);
    background: var(--mr-warning-soft); color: var(--mr-warning);
    border-radius: var(--mr-radius-sm);
  }
  .sf-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--mr-s2); margin-bottom: var(--mr-s4); }
  .sf-stat {
    text-align: center; padding: var(--mr-s3);
    background: var(--mr-surface); border: 1px solid var(--mr-line);
    border-radius: var(--mr-radius);
  }
  .sf-stat b { display: block; font-size: var(--mr-fs-xl); font-weight: 700; }
  .sf-stat span { font-size: var(--mr-fs-xs); color: var(--mr-muted); }
  .sf-new { margin-top: var(--mr-s5); }
  /* Clear the fixed bottom tab bar so the final card is fully reachable,
     plus the iOS home indicator. */
  .sf-scope { padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px)); }
</style>
<?php
View::endSection();

View::section('content');
?>
<div class="sf-scope">
<div class="sf-stats">
    <div class="sf-stat">
        <b class="mr-num" style="color:var(--mr-warning)"><?= fa($counts['open']) ?></b>
        <span>در دست اقدام</span>
    </div>
    <div class="sf-stat">
        <b class="mr-num" style="color:var(--mr-info)"><?= fa($counts['waiting']) ?></b>
        <span>در انتظار بررسی</span>
    </div>
    <div class="sf-stat">
        <b class="mr-num" style="color:var(--mr-success)"><?= fa($counts['done']) ?></b>
        <span>تکمیل‌شده</span>
    </div>
</div>

<?php if ($rows === []): ?>
    <?= component('empty', [
        'title' => 'هنوز فرمی برای شما ثبت نشده است',
        'text'  => 'از بخش پایین می‌توانید فرم موردنیاز را ایجاد کنید.',
        'icon'  => '📋',
    ]) ?>
<?php else: ?>
    <div class="sf-list">
        <?php foreach ($rows as $r): ?>
            <a class="sf-item" href="<?= url('/admin/forms/submissions/' . (int)$r['id']) ?>"
               data-form-panel="<?= url('/admin/forms/submissions/' . (int)$r['id'] . '/panel') ?>">
                <span class="sf-item__icon">
                    <i class="bi <?= e((string)($r['icon'] ?? 'bi-file-earmark-text')) ?>"></i>
                </span>
                <span class="sf-item__body">
                    <span class="sf-item__title"><?= e((string)$r['form_title']) ?></span>
                    <span class="sf-item__meta">
                        <span class="mr-num"><?= fa((string)$r['submission_no']) ?></span>
                        · <?= jdate((string)$r['updated_at'], 'j F Y') ?>
                    </span>
                    <?php if ((string)$r['status'] === 'NEEDS_REVISION' && !empty($r['review_comment'])): ?>
                        <span class="sf-item__note">
                            نیازمند اصلاح: <?= e((string)$r['review_comment']) ?>
                        </span>
                    <?php endif; ?>
                </span>
                <span class="mr-badge mr-badge--<?= e(FormWorkflowService::tone((string)$r['status'])) ?>">
                    <?= e(FormWorkflowService::label((string)$r['status'])) ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($available !== []): ?>
    <section class="sf-new">
        <h2 class="mr-section-title">ایجاد فرم جدید</h2>
        <div class="sf-list">
            <?php foreach ($available as $f): ?>
                <form method="post" data-panel-form action="<?= url('/staff/forms/' . (int)$f['id'] . '/start') ?>">
                    <?= csrf_field() ?>
                    <button class="sf-item" type="submit" style="width:100%;text-align:start;cursor:pointer">
                        <span class="sf-item__icon">
                            <i class="bi <?= e((string)($f['icon'] ?? 'bi-file-earmark-plus')) ?>"></i>
                        </span>
                        <span class="sf-item__body">
                            <span class="sf-item__title"><?= e((string)$f['title']) ?></span>
                            <span class="sf-item__meta">برای شروع ضربه بزنید</span>
                        </span>
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
</div>
<?php
View::endSection();

View::section('scripts');
?>
<script type="module" src="<?= asset('js/form-panel.js') ?>"></script>
<?php
View::endSection();
