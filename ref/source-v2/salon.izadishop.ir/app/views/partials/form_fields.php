<?php
/**
 * رندر فیلدهای یک نسخه فرم — تنها رندرکننده فرم در کل سامانه.
 *
 * چرا partial: فرم‌ها اکنون در سه جا ظاهر می‌شوند — Form Workspace (صفحه
 * کامل)، پنل کشویی (پر کردن سریع از فهرست فرم‌ها یا پرونده پرسنل) و پرتال
 * پرسنل. اگر هر کدام رندر خودش را داشت، schema یکسان در سه جا متفاوت رفتار
 * می‌کرد و اعتبارسنجی سمت سرور با آنچه کاربر دیده جور درنمی‌آمد.
 *
 * @var array $sections  خروجی FormSchema::sections()
 * @var array $data      پاسخ‌های ذخیره‌شده
 * @var bool  $canEdit
 * @var bool  $bare      true = بدون کارت (داخل پنل کشویی)
 */
$bare = $bare ?? false;
?>
        <?php foreach ($sections as $sectionName => $fields): ?>
            <section class="<?= $bare ? 'fw-panel-section' : 'mr-card mb-4' ?>">
                <?php if ($sectionName !== ''): ?>
                    <div class="<?= $bare ? 'fw-panel-section__head' : 'mr-card__head' ?>"><h2 class="mr-card__title"><?= e((string)$sectionName) ?></h2></div>
                <?php endif; ?>
                <div class="<?= $bare ? 'fw-grid' : 'mr-card__body fw-grid' ?>">
                    <?php foreach ($fields as $f):
                        $key   = (string)$f['key'];
                        $type  = (string)$f['type'];
                        $label = (string)($f['label'] ?? $key);
                        $value = $data[$key] ?? null;
                        $req   = !empty($f['required']);
                        $width = (string)($f['width'] ?? 'full');
                        $ro    = !$canEdit || $type === 'computed';
                        ?>
                        <?php if ($type === 'heading'): ?>
                            <div class="fw-field fw-field--full fw-heading"><?= e($label) ?></div>
                            <?php continue; ?>
                        <?php endif; ?>

                        <div class="fw-field fw-field--<?= e($width) ?>">
                            <label class="mr-label" for="f_<?= e($key) ?>">
                                <?= e($label) ?>
                                <?php if ($req): ?><span class="fw-req" title="الزامی">*</span><?php endif; ?>
                            </label>

                            <?php if ($type === 'textarea'): ?>
                                <textarea class="mr-textarea" id="f_<?= e($key) ?>" name="<?= e($key) ?>" rows="3"
                                          <?= $ro ? 'readonly' : '' ?>><?= e((string)($value ?? '')) ?></textarea>

                            <?php elseif ($type === 'select'): ?>
                                <select class="mr-select" id="f_<?= e($key) ?>" name="<?= e($key) ?>" <?= $ro ? 'disabled' : '' ?>>
                                    <option value="">— انتخاب کنید —</option>
                                    <?php foreach (($f['options'] ?? []) as $opt): ?>
                                        <option value="<?= e((string)$opt['value']) ?>"
                                            <?= (string)$value === (string)$opt['value'] ? 'selected' : '' ?>>
                                            <?= e((string)$opt['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                            <?php elseif ($type === 'radio'): ?>
                                <div class="fw-choices">
                                    <?php foreach (($f['options'] ?? []) as $opt): ?>
                                        <label class="fw-choice">
                                            <input type="radio" name="<?= e($key) ?>" value="<?= e((string)$opt['value']) ?>"
                                                <?= (string)$value === (string)$opt['value'] ? 'checked' : '' ?>
                                                <?= $ro ? 'disabled' : '' ?>>
                                            <span><?= e((string)$opt['label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                            <?php elseif ($type === 'checklist'):
                                $selected = is_array($value) ? array_map('strval', $value) : []; ?>
                                <div class="fw-choices">
                                    <?php foreach (($f['options'] ?? []) as $opt): ?>
                                        <label class="fw-choice">
                                            <input type="checkbox" name="<?= e($key) ?>[]" value="<?= e((string)$opt['value']) ?>"
                                                <?= in_array((string)$opt['value'], $selected, true) ? 'checked' : '' ?>
                                                <?= $ro ? 'disabled' : '' ?>>
                                            <span><?= e((string)$opt['label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                            <?php elseif ($type === 'checkbox'): ?>
                                <label class="fw-choice fw-choice--single">
                                    <input type="checkbox" id="f_<?= e($key) ?>" name="<?= e($key) ?>" value="1"
                                        <?= !empty($value) ? 'checked' : '' ?> <?= $ro ? 'disabled' : '' ?>>
                                    <span>بله</span>
                                </label>

                            <?php elseif ($type === 'score'):
                                $min = (float)($f['min'] ?? 0);
                                $max = (float)($f['max'] ?? 100); ?>
                                <div class="fw-score">
                                    <input class="mr-input mr-num" type="number" step="any"
                                           id="f_<?= e($key) ?>" name="<?= e($key) ?>" dir="ltr"
                                           min="<?= $min ?>" max="<?= $max ?>"
                                           value="<?= e($value === null ? '' : (string)$value) ?>"
                                           data-score data-weight="<?= (float)($f['weight'] ?? 0) ?>"
                                           data-min="<?= $min ?>" data-max="<?= $max ?>"
                                           <?= $ro ? 'readonly' : '' ?>>
                                    <span class="fw-score__range mr-num">
                                        <?= fa($min) ?>–<?= fa($max) ?>
                                        <?php if (!empty($f['weight'])): ?>
                                            · وزن <?= fa((float)$f['weight']) ?>
                                        <?php endif; ?>
                                    </span>
                                </div>

                            <?php elseif (in_array($type, ['number', 'money', 'percent', 'computed'], true)): ?>
                                <input class="mr-input mr-num" type="<?= $type === 'computed' ? 'text' : 'number' ?>"
                                       step="any" dir="ltr"
                                       id="f_<?= e($key) ?>" name="<?= e($key) ?>"
                                       value="<?= e($value === null ? '' : (string)$value) ?>"
                                       <?php if (isset($f['min'])): ?>min="<?= (float)$f['min'] ?>"<?php endif; ?>
                                       <?php if (isset($f['max'])): ?>max="<?= (float)$f['max'] ?>"<?php endif; ?>
                                       <?php if ($type === 'computed'): ?>
                                           data-computed data-formula="<?= e((string)($f['formula'] ?? '')) ?>"
                                       <?php endif; ?>
                                       <?= $ro ? 'readonly' : '' ?>>

                            <?php elseif ($type === 'date' || $type === 'time'): ?>
                                <input class="mr-input mr-num" type="<?= e($type) ?>" dir="ltr"
                                       id="f_<?= e($key) ?>" name="<?= e($key) ?>"
                                       value="<?= e((string)($value ?? '')) ?>" <?= $ro ? 'readonly' : '' ?>>
                                <?php if ($type === 'date' && !empty($value)): ?>
                                    <span class="fw-hint">معادل شمسی: <?= jdate((string)$value, 'j F Y') ?></span>
                                <?php endif; ?>

                            <?php else: ?>
                                <input class="mr-input" type="text" id="f_<?= e($key) ?>" name="<?= e($key) ?>"
                                       value="<?= e((string)($value ?? '')) ?>" <?= $ro ? 'readonly' : '' ?>>
                            <?php endif; ?>

                            <?php if (!empty($f['help'])): ?>
                                <span class="fw-hint"><?= e((string)$f['help']) ?></span>
                            <?php endif; ?>
                            <span class="mr-error" data-error-for="<?= e($key) ?>"></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

