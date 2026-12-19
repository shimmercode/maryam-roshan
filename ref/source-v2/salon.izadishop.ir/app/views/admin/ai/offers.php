<?php
use App\Core\View;

View::extend('admin');

/**
 * پیشنهادهای هوشمند یک مشتری.
 *
 * منبع هر فهرست (قاعده یا هوش مصنوعی) صریح نشان داده می‌شود تا کاربر بداند
 * متن را چه چیزی نوشته است. تخفیف‌ها در هر دو حالت از موتور قاعده می‌آیند.
 *
 * @var array $result
 */

$offers   = $result['offers'] ?? [];
$isAi     = ($result['source'] ?? 'RULES') === 'AI';
$customer = $result['customer'] ?? null;

View::section('head');
?>
<style>
  .ofr { display:grid; gap:var(--mr-s4); grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); }
  .ofr__card { background:var(--mr-surface); border:1px solid var(--mr-line);
    border-radius:var(--mr-radius); padding:var(--mr-s4); display:flex; flex-direction:column;
    gap:var(--mr-s2); position:relative; overflow:hidden; }
  .ofr__card::before { content:''; position:absolute; inset-inline-start:0; inset-block:0;
    width:4px; background:var(--mr-primary); }
  .ofr__code { font-size:var(--mr-fs-xs); color:var(--mr-muted);
    font-family:var(--mr-font-mono,monospace); direction:ltr; }
  .ofr__title { font-size:var(--mr-fs-lg); font-weight:700; margin:0; }
  .ofr__disc { font-size:var(--mr-fs-2xl); font-weight:700; color:var(--mr-primary); }
  .ofr__msg { background:var(--mr-surface-2); border-radius:var(--mr-radius-sm);
    padding:var(--mr-s3); font-size:var(--mr-fs-sm); line-height:1.9; }
</style>
<?php
View::endSection();

View::section('content');
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="mr-page__title mb-1">پیشنهادهای هوشمند</h1>
        <p class="text-muted text-sm mb-0">
            <?php if ($customer): ?>
                برای <?= e((string)($customer['full_name'] ?? '')) ?> ·
            <?php endif; ?>
            ساخته‌شده در <?= jdate((string)($result['generated_at'] ?? 'now'), 'j F — H:i') ?>
        </p>
    </div>
    <span class="mr-badge <?= $isAi ? 'mr-badge--info' : 'mr-badge--muted' ?>">
        <?= $isAi ? 'متن با هوش مصنوعی بازنویسی شده' : 'بر پایه قواعد' ?>
    </span>
</div>

<?php if (!$isAi && !empty($result['ai_error'])): ?>
    <div class="mr-alert mr-alert--info mb-4">
        <?= e((string)$result['ai_error']) ?>
        پیشنهادها با موتور قاعده ساخته شد، بنابراین فهرست همچنان معتبر است.
    </div>
<?php endif; ?>

<?php if ($offers === []): ?>
    <?= component('empty', [
        'title' => 'پیشنهادی برای این مشتری ساخته نشد',
        'icon'  => '🎁',
    ]) ?>
<?php else: ?>
    <div class="ofr">
        <?php foreach ($offers as $o): ?>
            <article class="ofr__card">
                <span class="ofr__code"><?= e((string)($o['code'] ?? '')) ?></span>
                <h2 class="ofr__title"><?= e((string)($o['title'] ?? '')) ?></h2>

                <?php if (!empty($o['discount'])): ?>
                    <div class="ofr__disc mr-num"><?= fa((int)$o['discount']) ?>٪ تخفیف</div>
                <?php endif; ?>

                <?php if (!empty($o['service'])): ?>
                    <div class="text-sm">خدمت: <strong><?= e((string)$o['service']) ?></strong></div>
                <?php endif; ?>

                <p class="text-sm text-muted mb-0"><?= e((string)($o['reason'] ?? '')) ?></p>

                <?php if (!empty($o['message'])): ?>
                    <div class="ofr__msg"><?= e((string)$o['message']) ?></div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p class="text-xs text-muted mt-4">
    درصد تخفیف همیشه از موتور قاعده می‌آید و هوش مصنوعی اجازه تغییر آن را ندارد.
    آستانه‌ها در تنظیمات قابل ویرایش‌اند.
</p>
<?php
View::endSection();
