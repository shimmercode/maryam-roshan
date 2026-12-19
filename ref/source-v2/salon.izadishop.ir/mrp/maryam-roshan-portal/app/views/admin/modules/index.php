<?php
use App\Core\View;
View::extend('admin');
View::section('content');

/**
 * فهرست مشترک همه ماژول‌های اختصاصی.
 *
 * ستون‌ها از توصیف ماژول ساخته می‌شوند، پس یک ویو برای همه کافی است و
 * هر بهبودی در این صفحه بلافاصله شامل همه ماژول‌ها می‌شود.
 *
 * @var string $moduleKey @var array $module @var array $rows
 * @var int $total @var int $page @var int $pages @var string $q
 * @var bool $unavailable
 */
$base = '/admin/m/' . $moduleKey;
$profile = $profile ?? ['mode'=>'BUSINESS','label'=>'ماژول تخصصی','risk'=>'MEDIUM','workflow'=>'Create → Process → Review → Report','field_count'=>count($module['fields']),'permission'=>$module['permission'] ?? '', 'group'=>$module['group'] ?? ''];

// در فهرست حداکثر شش ستون نشان بده تا جدول خوانا بماند
$listFields = array_slice($module['fields'], 0, 6);

$render = static function (array $field, array $row): string {
    [$name, , $type, $opts] = $field;
    $v = $row[$name] ?? null;

    if ($v === null || $v === '') {
        return '<span class="text-muted">—</span>';
    }

    return match ($type) {
        'bool'     => $v ? '<span class="mr-badge mr-badge--success">بله</span>'
                         : '<span class="mr-badge mr-badge--muted">خیر</span>',
        'money'    => '<span class="mr-num">' . money((float)$v) . '</span>',
        'number'   => '<span class="mr-num">' . fa(rtrim(rtrim(number_format((float)$v, 2, '.', ','), '0'), '.')) . '</span>',
        'date'     => '<span class="mr-num">' . e(jdate((string)$v)) . '</span>',
        'datetime' => '<span class="mr-num">' . e(jdate((string)$v, true)) . '</span>',
        'select'   => '<span class="mr-badge">' . e((string)(($opts['options'] ?? [])[$v] ?? $v)) . '</span>',
        'textarea' => e(mb_strimwidth((string)$v, 0, 60, '…')),
        default    => e((string)$v),
    };
};
?>
<div class="mr-page-head">
    <div>
        <h2 class="text-xl"><?= e($module['title']) ?></h2>
        <p class="text-sm text-muted mb-0"><?= e($module['description']) ?></p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--primary" href="<?= url($base . '/create') ?>">
            <i class="bi bi-plus-lg"></i> افزودن
        </a>
    </div>
</div>

<section class="module-hero mr-card mb-4">
  <div class="mr-card__body">
    <div class="flex items-start justify-between gap-4 flex-wrap">
      <div class="flex items-start gap-3">
        <div class="module-hero__icon"><i class="bi <?= e($module['icon']) ?>"></i></div>
        <div>
          <div class="text-xs text-muted mb-1"><?= e($profile['label']) ?> · <?= e($profile['mode']) ?></div>
          <h2 class="text-xl mb-1"><?= e($module['title']) ?></h2>
          <p class="text-sm text-muted mb-0"><?= e($module['description']) ?></p>
        </div>
      </div>
      <div class="flex gap-2 flex-wrap">
        <span class="mr-badge">ریسک: <?= e($profile['risk']) ?></span>
        <span class="mr-badge mr-badge--info">مجوز: <?= e($profile['permission']) ?></span>
        <span class="mr-badge mr-badge--muted"><?= fa((int)$profile['field_count']) ?> فیلد تخصصی</span>
      </div>
    </div>
    <div class="module-hero__workflow mt-4">
      <span class="text-xs text-muted">چرخه کاری</span>
      <strong><?= e($profile['workflow']) ?></strong>
    </div>
  </div>
</section>

<?php if (!empty($unavailable)): ?>
    <div class="mr-alert mr-alert--warning">
        جدول این ماژول هنوز ساخته نشده است. صفحه را یک‌بار تازه کنید؛ اگر باز هم این پیام را
        دیدید، اتصال پایگاه داده را بررسی کنید.
    </div>
<?php else: ?>

<section class="mr-card">
    <div class="mr-card__head">
        <form method="get" action="<?= url($base) ?>" class="flex gap-2 items-center w-full">
            <input class="mr-input" type="search" name="q" value="<?= e($q) ?>"
                   placeholder="جستجو…" style="max-width:320px">
            <button class="mr-btn mr-btn--ghost" type="submit">جستجو</button>
            <?php if ($q !== ''): ?>
                <a class="mr-btn mr-btn--ghost" href="<?= url($base) ?>">پاک کردن</a>
            <?php endif; ?>
            <span class="text-sm text-muted" style="margin-inline-start:auto">
                <?= fa($total) ?> رکورد
            </span>
        </form>
    </div>

    <?php if ($rows === []): ?>
        <div class="mr-card__body">
            <div class="mr-state">
                <div class="mr-state__icon"><i class="bi <?= e($module['icon']) ?>"></i></div>
                <p class="mr-state__title">
                    <?= $q !== '' ? 'نتیجه‌ای یافت نشد' : 'هنوز رکوردی ثبت نشده است' ?>
                </p>
                <p class="mr-state__text">
                    <?= $q !== ''
                        ? 'عبارت دیگری را جستجو کنید.'
                        : e($module['description']) ?>
                </p>
                <?php if ($q === ''): ?>
                    <a class="mr-btn mr-btn--primary" href="<?= url($base . '/create') ?>">افزودن نخستین رکورد</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="mr-table-wrap">
            <table class="mr-table">
                <thead>
                    <tr>
                        <?php foreach ($listFields as $f): ?>
                            <th><?= e($f[1]) ?></th>
                        <?php endforeach; ?>
                        <th style="width:110px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($listFields as $f): ?>
                            <td><?= $render($f, $row) ?></td>
                        <?php endforeach; ?>
                        <td>
                            <div class="flex gap-1">
                                <a class="mr-btn mr-btn--ghost mr-btn--sm"
                                   href="<?= url($base . '/' . (int)$row['id'] . '/edit') ?>"
                                   aria-label="ویرایش"><i class="bi bi-pencil"></i></a>
                                <button class="mr-btn mr-btn--ghost mr-btn--sm text-danger"
                                        type="submit" form="del-<?= (int)$row['id'] ?>"
                                        onclick="return confirm('این رکورد حذف شود؟')"
                                        aria-label="حذف"><i class="bi bi-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php /* فرم‌های حذف بیرون از جدول — <form> داخل <tr> معتبر نیست */ ?>
        <?php foreach ($rows as $row): ?>
            <form id="del-<?= (int)$row['id'] ?>" method="post" class="hidden"
                  action="<?= url($base . '/' . (int)$row['id'] . '/delete') ?>">
                <?= csrf_field() ?>
            </form>
        <?php endforeach; ?>

        <?php if ($pages > 1): ?>
            <div class="mr-card__foot flex gap-2 items-center justify-center">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <a class="mr-btn mr-btn--sm <?= $p === $page ? 'mr-btn--primary' : 'mr-btn--ghost' ?>"
                       href="<?= url($base . '?page=' . $p . ($q !== '' ? '&q=' . urlencode($q) : '')) ?>">
                        <?= fa($p) ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php endif; ?>
<?php View::endSection();
