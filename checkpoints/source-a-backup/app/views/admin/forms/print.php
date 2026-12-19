<?php
use App\Services\Forms\FormWorkflowService;

/* This view renders a complete standalone document (own <html>), so it
   deliberately extends no layout — the print sheet must carry no app chrome. */

/**
 * نسخه چاپی فرم — بدون منو، بدون دکمه.
 *
 * برای قرارداد و صورت‌جلسه، خروجی کاغذی باید امضاشدنی باشد؛ بنابراین
 * جای امضا و مهر همیشه در پایان صفحه می‌آید.
 *
 * @var array $submission @var array $schema @var array $sections
 * @var array $data @var array $computed
 */

$status = (string)$submission['status'];

/** مقدار خوانا برای هر فیلد در خروجی چاپی. */
$render = static function (array $field, mixed $value): string {
    $type = (string)$field['type'];
    if ($value === null || $value === '' || (is_array($value) && $value === [])) {
        return '—';
    }
    return match ($type) {
        'checkbox'  => $value ? 'بله' : 'خیر',
        'money'     => fa(number_format((float)$value)) . ' تومان',
        'percent'   => fa((float)$value) . '٪',
        'date'      => jdate((string)$value, 'j F Y'),
        'select', 'radio' => (static function () use ($field, $value) {
            foreach (($field['options'] ?? []) as $o) {
                if ((string)$o['value'] === (string)$value) {
                    return e((string)$o['label']);
                }
            }
            return e((string)$value);
        })(),
        'checklist' => (static function () use ($field, $value) {
            $labels = [];
            foreach ((array)$value as $v) {
                foreach (($field['options'] ?? []) as $o) {
                    if ((string)$o['value'] === (string)$v) {
                        $labels[] = (string)$o['label'];
                    }
                }
            }
            return e(implode('، ', $labels));
        })(),
        'number', 'score', 'computed' => fa((string)$value),
        default => nl2br(e((string)$value)),
    };
};
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e((string)$submission['form_title']) ?> — <?= e((string)$submission['submission_no']) ?></title>
<link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<style>
  body { background: #fff; padding: 24px; }
  .pr-wrap { max-width: 820px; margin: 0 auto; }
  .pr-head { display: flex; justify-content: space-between; align-items: flex-start;
             border-bottom: 2px solid var(--mr-primary); padding-bottom: 12px; margin-bottom: 20px; }
  .pr-title { font-size: 1.4rem; font-weight: 700; margin: 0; }
  .pr-meta  { font-size: .8rem; color: var(--mr-muted); text-align: start; }
  .pr-section { margin-bottom: 18px; break-inside: avoid; }
  .pr-section__title { font-weight: 700; font-size: .95rem; background: var(--mr-surface-2);
                       padding: 6px 10px; border-radius: 6px; margin-bottom: 8px; }
  .pr-row { display: flex; gap: 10px; padding: 6px 10px; border-bottom: 1px dotted #ccc; font-size: .85rem; }
  .pr-row__label { flex: 0 0 38%; color: var(--mr-muted); }
  .pr-row__value { flex: 1; font-weight: 500; }
  .pr-sign { display: flex; gap: 40px; margin-top: 40px; break-inside: avoid; }
  .pr-sign__box { flex: 1; border-top: 1px solid #333; padding-top: 6px; font-size: .8rem; text-align: center; }
  .pr-actions { text-align: center; margin-bottom: 20px; }
  @media print { .pr-actions { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="pr-wrap">
    <div class="pr-actions">
        <button class="mr-btn mr-btn--primary" type="button" onclick="window.print()">چاپ این صفحه</button>
    </div>

    <header class="pr-head">
        <div>
            <h1 class="pr-title"><?= e((string)$submission['form_title']) ?></h1>
            <div class="pr-meta"><?= e(setting('salon_name', 'سالن زیبایی مریم روشن')) ?></div>
        </div>
        <div class="pr-meta">
            شماره: <span class="mr-num"><?= fa((string)$submission['submission_no']) ?></span><br>
            نسخه فرم: <span class="mr-num"><?= fa((int)$submission['version']) ?></span><br>
            وضعیت: <?= e(FormWorkflowService::label($status)) ?><br>
            تاریخ چاپ: <?= jdate(date('Y-m-d H:i:s'), 'j F Y') ?>
        </div>
    </header>

    <?php foreach ($sections as $sectionName => $fields): ?>
        <section class="pr-section">
            <?php if ($sectionName !== ''): ?>
                <div class="pr-section__title"><?= e((string)$sectionName) ?></div>
            <?php endif; ?>
            <?php foreach ($fields as $f):
                if (($f['type'] ?? '') === 'heading') { continue; } ?>
                <div class="pr-row">
                    <div class="pr-row__label"><?= e((string)$f['label']) ?></div>
                    <div class="pr-row__value"><?= $render($f, $data[(string)$f['key']] ?? null) ?></div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>

    <?php if (!empty($computed['has_score'])): ?>
        <section class="pr-section">
            <div class="pr-section__title">نتیجه امتیازدهی</div>
            <div class="pr-row">
                <div class="pr-row__label">امتیاز کسب‌شده</div>
                <div class="pr-row__value mr-num">
                    <?= fa((float)$computed['weighted_score']) ?> از <?= fa((float)$computed['total_weight']) ?>
                    (<?= fa((float)$computed['percent']) ?>٪)
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($submission['approved_at'])): ?>
        <p class="pr-meta">
            تأیید نهایی در تاریخ <?= jdate((string)$submission['approved_at'], 'j F Y — H:i') ?> ثبت شده است.
        </p>
    <?php endif; ?>

    <div class="pr-sign">
        <div class="pr-sign__box">امضای پرسنل</div>
        <div class="pr-sign__box">امضای مدیر</div>
        <div class="pr-sign__box">مهر مجموعه</div>
    </div>
</div>
</body>
</html>
