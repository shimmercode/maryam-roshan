<?php
use App\Services\Forms\FormWorkflowService;

/* This view renders a complete standalone document (own <html>), so it
   deliberately extends no layout — the print sheet must carry no app chrome. */

/**
 * نسخه چاپی ترکیبی یک بسته — همه مدارک پشت سر هم در یک سند پیوسته.
 *
 * چرا جدا از print.php: آنجا یک سند چاپ می‌شود، اینجا چند سند که باید
 * مثل یک دفترچه رفتار کنند — برگه پوشش، فهرست مدارک، شماره‌گذاری صفحه، و
 * یک برگه امضای واحد در انتها. هر مدرک با `break-before: page` شروع می‌شود
 * تا وسط یک قرارداد صفحه عوض نشود.
 *
 * تصمیم آگاهانه: اگر مرحله اجباری‌ای سند تأییدشده ندارد، در برگه پوشش
 * صریح فهرست می‌شود. امضاکننده باید بداند بسته ناقص است — پنهان کردنش
 * یعنی کسی سندی را امضا می‌کند که فکر می‌کند کامل است.
 *
 * @var array $instance @var array $documents @var array $missing
 * @var int $progress @var bool $complete @var bool $drafts
 */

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

$salon = setting('salon_name', 'سالن زیبایی مریم روشن');
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e((string)$instance['title']) ?> — بسته مدارک</title>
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

  /* ---- ویژه بسته ترکیبی ---- */

  /* برگه پوشش تمام‌صفحه است تا مدرک اول از صفحه دوم شروع شود. */
  .pk-cover { min-height: 86vh; display: flex; flex-direction: column; justify-content: center; }
  .pk-cover__kicker { font-size: .85rem; color: var(--mr-muted); letter-spacing: .04em; }
  .pk-cover__title { font-size: 2rem; font-weight: 800; margin: .3rem 0 1rem; }
  .pk-facts { display: grid; grid-template-columns: auto 1fr; gap: .45rem 1rem;
              font-size: .9rem; margin: 1.2rem 0 2rem; }
  .pk-facts dt { color: var(--mr-muted); }
  .pk-facts dd { margin: 0; font-weight: 600; }

  .pk-toc { border: 1px solid #ddd; border-radius: 10px; padding: 1rem 1.2rem; }
  .pk-toc__title { font-weight: 700; margin: 0 0 .6rem; font-size: .95rem; }
  .pk-toc ol { margin: 0; padding-inline-start: 1.4rem; font-size: .88rem; line-height: 2; }
  .pk-toc__status { color: var(--mr-muted); font-size: .8rem; }

  .pk-warn { border: 1px solid #c77; background: #fff5f5; border-radius: 10px;
             padding: .9rem 1.1rem; margin-top: 1.2rem; font-size: .85rem; }
  .pk-warn strong { display: block; margin-bottom: .3rem; }

  /* هر مدرک از صفحه تازه شروع می‌شود — قرارداد نباید وسط صفحه بشکند. */
  .pk-doc { break-before: page; padding-top: 8px; }
  .pk-doc__head { display: flex; justify-content: space-between; align-items: baseline;
                  border-bottom: 1px solid #333; padding-bottom: 8px; margin-bottom: 16px; }
  .pk-doc__no { font-size: .78rem; color: var(--mr-muted); }
  .pk-doc__title { font-size: 1.1rem; font-weight: 700; margin: 0; }
  .pk-draft { border: 1px dashed #c90; background: #fffbe6; border-radius: 8px;
              padding: .5rem .8rem; font-size: .8rem; margin-bottom: 12px; }

  .pk-final { break-before: page; }
  .pk-final__note { font-size: .82rem; color: var(--mr-muted); line-height: 2; margin-bottom: 1.5rem; }

  @media print {
    .pr-actions { display: none; }
    body { padding: 0; }
    .pk-doc { break-before: page; }
  }
</style>
</head>
<body>
<div class="pr-wrap">
    <div class="pr-actions">
        <button class="mr-btn mr-btn--primary" type="button" onclick="window.print()">چاپ کل بسته</button>
    </div>

    <?php /* ------------------------------------------------ برگه پوشش -- */ ?>
    <section class="pk-cover">
        <div class="pk-cover__kicker"><?= e($salon) ?></div>
        <h1 class="pk-cover__title"><?= e((string)$instance['title']) ?></h1>

        <?php if (!empty($instance['description'])): ?>
            <p class="pr-meta"><?= e((string)$instance['description']) ?></p>
        <?php endif; ?>

        <dl class="pk-facts">
            <dt>شماره بسته</dt>
            <dd class="mr-num"><?= fa((string)($instance['instance_no'] ?? $instance['id'])) ?></dd>

            <?php if (!empty($instance['staff_name'])): ?>
                <dt>طرف قرارداد</dt>
                <dd><?= e((string)$instance['staff_name']) ?></dd>
            <?php endif; ?>

            <dt>تعداد مدارک این بسته</dt>
            <dd class="mr-num"><?= fa(count($documents)) ?></dd>

            <dt>میزان تکمیل</dt>
            <dd class="mr-num"><?= fa((int)$progress) ?>٪</dd>

            <dt>تاریخ چاپ</dt>
            <dd><?= jdate(date('Y-m-d H:i:s'), 'j F Y — H:i') ?></dd>
        </dl>

        <div class="pk-toc">
            <p class="pk-toc__title">فهرست مدارک</p>
            <?php if ($documents === []): ?>
                <p class="pk-toc__status">هنوز هیچ مدرک قابل چاپی در این بسته ثبت نشده است.</p>
            <?php else: ?>
                <ol>
                    <?php foreach ($documents as $doc): ?>
                        <li>
                            <?= e((string)$doc['submission']['form_title']) ?>
                            <span class="pk-toc__status">
                                — <span class="mr-num"><?= fa((string)$doc['submission']['submission_no']) ?></span>
                                (<?= e(FormWorkflowService::label((string)$doc['submission']['status'])) ?>)
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <?php if ($missing !== []): ?>
            <div class="pk-warn">
                <strong>توجه: این بسته کامل نیست.</strong>
                مدارک اجباری زیر هنوز تأیید نشده‌اند و در این چاپ نیامده‌اند:
                <?= e(implode('، ', $missing)) ?>.
                امضای این بسته به‌معنای تأیید مدارک ناموجود نیست.
            </div>
        <?php endif; ?>

        <?php if ($drafts): ?>
            <div class="pk-warn">
                <strong>این خروجی شامل پیش‌نویس‌هاست.</strong>
                مدارکی که هنوز تأیید نهایی نشده‌اند نیز چاپ شده‌اند و ارزش استنادی ندارند.
            </div>
        <?php endif; ?>
    </section>

    <?php /* --------------------------------------------- متن هر مدرک -- */ ?>
    <?php foreach ($documents as $index => $doc): ?>
        <?php
        $submission = $doc['submission'];
        $status     = (string)$submission['status'];
        $isDraft    = !in_array($status, ['APPROVED', 'ARCHIVED'], true);
        ?>
        <article class="pk-doc">
            <header class="pk-doc__head">
                <div>
                    <div class="pk-doc__no">
                        مدرک <span class="mr-num"><?= fa($index + 1) ?></span>
                        از <span class="mr-num"><?= fa(count($documents)) ?></span>
                    </div>
                    <h2 class="pk-doc__title"><?= e((string)$submission['form_title']) ?></h2>
                </div>
                <div class="pr-meta">
                    شماره: <span class="mr-num"><?= fa((string)$submission['submission_no']) ?></span><br>
                    نسخه فرم: <span class="mr-num"><?= fa((int)$submission['version']) ?></span><br>
                    وضعیت: <?= e(FormWorkflowService::label($status)) ?>
                </div>
            </header>

            <?php if ($isDraft): ?>
                <div class="pk-draft">
                    این مدرک هنوز تأیید نهایی نشده است و صرفاً جهت بررسی چاپ شده.
                </div>
            <?php endif; ?>

            <?php foreach ($doc['sections'] as $sectionName => $fields): ?>
                <section class="pr-section">
                    <?php if ($sectionName !== ''): ?>
                        <div class="pr-section__title"><?= e((string)$sectionName) ?></div>
                    <?php endif; ?>
                    <?php foreach ($fields as $f):
                        if (($f['type'] ?? '') === 'heading') { continue; } ?>
                        <div class="pr-row">
                            <div class="pr-row__label"><?= e((string)$f['label']) ?></div>
                            <div class="pr-row__value">
                                <?= $render($f, $doc['data'][(string)$f['key']] ?? null) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>

            <?php if (!empty($doc['computed']['has_score'])): ?>
                <section class="pr-section">
                    <div class="pr-section__title">نتیجه امتیازدهی</div>
                    <div class="pr-row">
                        <div class="pr-row__label">امتیاز کسب‌شده</div>
                        <div class="pr-row__value mr-num">
                            <?= fa((float)$doc['computed']['weighted_score']) ?>
                            از <?= fa((float)$doc['computed']['total_weight']) ?>
                            (<?= fa((float)$doc['computed']['percent']) ?>٪)
                        </div>
                    </div>
                    <?php if (!empty($doc['computed']['rank'])): ?>
                        <div class="pr-row">
                            <div class="pr-row__label">رتبه</div>
                            <div class="pr-row__value"><?= e((string)$doc['computed']['rank']) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($doc['computed']['action'])): ?>
                        <div class="pr-row">
                            <div class="pr-row__label">اقدام مدیریتی</div>
                            <div class="pr-row__value"><?= e((string)$doc['computed']['action']) ?></div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (!empty($submission['approved_at'])): ?>
                <p class="pr-meta">
                    تأیید نهایی در تاریخ
                    <?= jdate((string)$submission['approved_at'], 'j F Y — H:i') ?>
                    ثبت شده است.
                </p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <?php /* --------------------------------------- برگه امضای واحد -- */ ?>
    <?php if ($documents !== []): ?>
        <section class="pk-final">
            <h2 class="pk-doc__title">تأیید و امضای بسته</h2>
            <p class="pk-final__note">
                امضاکنندگان زیر تأیید می‌کنند که تمام
                <span class="mr-num"><?= fa(count($documents)) ?></span>
                مدرک فهرست‌شده در برگه پوشش این بسته را مطالعه کرده‌اند و مفاد آن را
                به‌طور کامل پذیرفته‌اند. این امضا بر مجموعه مدارک این بسته اعتبار دارد
                و جایگزین امضای جداگانه هر مدرک است.
                <?php if ($missing !== []): ?>
                    این امضا شامل مدارک تأییدنشده‌ای که در برگه پوشش فهرست شده‌اند نمی‌شود.
                <?php endif; ?>
            </p>

            <div class="pr-sign">
                <div class="pr-sign__box">امضای طرف اول</div>
                <div class="pr-sign__box">امضای طرف دوم (پرسنل)</div>
            </div>
            <div class="pr-sign">
                <div class="pr-sign__box">مدیر داخلی</div>
                <div class="pr-sign__box">مدیر بازاریابی</div>
                <div class="pr-sign__box">مهر مجموعه</div>
            </div>
        </section>
    <?php endif; ?>
</div>
</body>
</html>
