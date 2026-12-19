<?php
use App\Core\View;
View::extend('admin');
View::section('content');

/**
 * فرم مشترک افزودن و ویرایش ماژول‌های اختصاصی.
 *
 * @var string $moduleKey @var array $module @var array|null $row
 */
$base     = '/admin/m/' . $moduleKey;
$isEdit   = $row !== null;
$profile  = $profile ?? ['label'=>'ماژول تخصصی','workflow'=>'Create → Process → Review → Report','risk'=>'MEDIUM'];
$action   = $isEdit ? $base . '/' . (int)$row['id'] : $base;

/** مقدار فعلی فیلد: نخست ورودی قبلی کاربر، سپس مقدار ذخیره‌شده. */
$value = static function (string $name) use ($row) {
    $old = old($name);
    if ($old !== null && $old !== '') {
        return $old;
    }
    return $row[$name] ?? '';
};
?>
<div class="mr-breadcrumb">
    <a href="<?= url($base) ?>"><?= e($module['title']) ?></a>
    <span>/</span>
    <span><?= $isEdit ? 'ویرایش' : 'افزودن' ?></span>
</div>

<div class="mr-page-head">
    <div>
        <h2 class="text-xl"><?= e($title) ?></h2>
        <p class="text-sm text-muted mb-0"><?= e($module['description']) ?></p>
    </div>
</div>

<div class="module-form-guide mr-card mb-4">
  <div class="mr-card__body">
    <div class="flex items-start gap-3">
      <div class="module-hero__icon"><i class="bi bi-diagram-3"></i></div>
      <div>
        <strong>ثبت تخصصی داده</strong>
        <p class="text-sm text-muted mb-2">این فرم تحت مجوز «<?= e($module['permission']) ?>» ثبت و Audit می‌شود.</p>
        <div class="text-xs">چرخه: <strong><?= e($profile['workflow']) ?></strong></div>
      </div>
    </div>
  </div>
</div>

<form method="post" action="<?= url($action) ?>" class="mr-card" novalidate>
    <?= csrf_field() ?>
    <div class="mr-card__body">
        <div class="row g-3">
            <?php foreach ($module['fields'] as [$name, $label, $type, $opts]):
                $required = !empty($opts['required']);
                $val      = $value($name);
                $wide     = $type === 'textarea';
                ?>
                <div class="<?= $wide ? 'col-12' : 'col-12 col-md-6' ?>">
                    <div class="mr-field">
                        <label class="mr-label" for="f-<?= e($name) ?>">
                            <?= e($label) ?><?= $required ? ' <span class="req">*</span>' : '' ?>
                        </label>

                        <?php if ($type === 'textarea'): ?>
                            <textarea class="mr-textarea" id="f-<?= e($name) ?>" name="<?= e($name) ?>"
                                      rows="3" <?= $required ? 'required' : '' ?>><?= e((string)$val) ?></textarea>

                        <?php elseif ($type === 'select'): ?>
                            <select class="mr-select" id="f-<?= e($name) ?>" name="<?= e($name) ?>">
                                <option value="">— انتخاب کنید —</option>
                                <?php foreach ((array)($opts['options'] ?? []) as $k => $lbl): ?>
                                    <option value="<?= e((string)$k) ?>"
                                        <?= (string)$val === (string)$k ? 'selected' : '' ?>>
                                        <?= e((string)$lbl) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($type === 'bool'): ?>
                            <label class="mr-check">
                                <input type="checkbox" name="<?= e($name) ?>" value="1"
                                       <?= !empty($val) ? 'checked' : '' ?>>
                                <span>بله</span>
                            </label>

                        <?php elseif ($type === 'date'): ?>
                            <input class="mr-input" id="f-<?= e($name) ?>" name="<?= e($name) ?>"
                                   type="date" dir="ltr" value="<?= e((string)$val) ?>"
                                   <?= $required ? 'required' : '' ?>>
                            <?php if ($val !== ''): ?>
                                <span class="text-xs text-muted mt-1 d-block">
                                    معادل شمسی: <?= e(jdate((string)$val)) ?>
                                </span>
                            <?php endif; ?>

                        <?php elseif ($type === 'datetime'): ?>
                            <input class="mr-input" id="f-<?= e($name) ?>" name="<?= e($name) ?>"
                                   type="datetime-local" dir="ltr"
                                   value="<?= e(str_replace(' ', 'T', substr((string)$val, 0, 16))) ?>"
                                   <?= $required ? 'required' : '' ?>>

                        <?php elseif ($type === 'number' || $type === 'money'): ?>
                            <input class="mr-input mr-num" id="f-<?= e($name) ?>" name="<?= e($name) ?>"
                                   inputmode="decimal" dir="ltr" value="<?= e((string)$val) ?>"
                                   <?= $required ? 'required' : '' ?>>
                            <?php if ($type === 'money'): ?>
                                <span class="text-xs text-muted mt-1 d-block">مبلغ به تومان</span>
                            <?php endif; ?>

                        <?php else: ?>
                            <input class="mr-input" id="f-<?= e($name) ?>" name="<?= e($name) ?>"
                                   value="<?= e((string)$val) ?>" <?= $required ? 'required' : '' ?>>
                        <?php endif; ?>

                        <div class="mr-error" data-error-for="<?= e($name) ?>"><?= e(error_for($name)) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="mr-card__foot flex gap-2">
        <button class="mr-btn mr-btn--primary" type="submit">
            <?= $isEdit ? 'ذخیره تغییرات' : 'ثبت' ?>
        </button>
        <a class="mr-btn mr-btn--ghost" href="<?= url($base) ?>">انصراف</a>
    </div>
</form>
<?php View::endSection();
