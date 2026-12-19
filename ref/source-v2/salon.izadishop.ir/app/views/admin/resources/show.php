<?php
use App\Core\View;

View::extend('admin');

/**
 * یک منبع: ویرایش، برنامه هفتگی و تایم‌لاین امروز.
 *
 * @var array $resource @var array $branches @var array $types @var array $statuses
 * @var array $weekdays @var array $availability @var array $timeline @var array $planned
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/live-board.css') ?>">
<?php
View::endSection();

View::section('content');
$editable = can('settings.manage');
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/resources') ?>">منابع و ظرفیت</a> / <?= e($resource['branch_name']) ?>
        </div>
        <h1><?= e($resource['name']) ?></h1>
        <p>
            <?= e($types[$resource['type']] ?? $resource['type']) ?> ·
            ظرفیت <span class="mr-num"><?= fa($resource['capacity']) ?></span> ·
            <?= e($statuses[$resource['status']] ?? $resource['status']) ?>
        </p>
    </div>
    <div class="flex gap-2">
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/live') ?>">تخته وضعیت زنده</a>
    </div>
</div>

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="mr-card col-span-2">
        <div class="mr-card__head">
            <h2 class="mr-card__title">برنامه امروز</h2>
            <span class="text-xs text-muted"><?= jdate(date('Y-m-d'), 'l j F Y') ?></span>
        </div>
        <div class="mr-card__body">
            <?php if ($timeline === [] && $planned === []): ?>
                <?= component('empty', ['icon' => '🗓', 'title' => 'امروز نوبتی روی این منبع ثبت نشده است']) ?>
            <?php else: ?>
                <div class="lb-timeline">
                    <?php foreach ($timeline as $slot): ?>
                        <div class="lb-slot">
                            <span class="lb-slot__time mr-num">
                                <?= fa(date('H:i', strtotime((string)$slot['starts_at']))) ?>
                                — <?= fa(date('H:i', strtotime((string)$slot['ends_at']))) ?>
                            </span>
                            <span class="lb-swatch" style="background:<?= e($slot['staff_color']) ?>"></span>
                            <span class="flex-1">
                                <strong><?= e($slot['customer_name']) ?></strong>
                                <span class="text-xs text-muted"> · <?= e($slot['staff_name']) ?></span>
                                <div class="text-xs text-muted"><?= e($slot['services'] ?? '') ?></div>
                            </span>
                            <?= component('status_badge', ['status' => $slot['status']]) ?>
                            <a class="mr-btn mr-btn--ghost mr-btn--sm" href="<?= url('/admin/appointments/' . $slot['appointment_id']) ?>">نوبت</a>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($planned as $slot): ?>
                        <div class="lb-slot is-planned">
                            <span class="lb-slot__time mr-num">
                                <?= fa(date('H:i', strtotime((string)$slot['starts_at']))) ?>
                                — <?= fa(date('H:i', strtotime((string)$slot['ends_at']))) ?>
                            </span>
                            <span class="lb-swatch" style="background:<?= e($slot['staff_color']) ?>"></span>
                            <span class="flex-1">
                                <strong><?= e($slot['customer_name']) ?></strong>
                                <span class="text-xs text-muted"> · <?= e($slot['staff_name']) ?> · رزرو شده (هنوز شروع نشده)</span>
                                <div class="text-xs text-muted"><?= e($slot['services'] ?? '') ?></div>
                            </span>
                            <?= component('status_badge', ['status' => $slot['status']]) ?>
                            <a class="mr-btn mr-btn--ghost mr-btn--sm" href="<?= url('/admin/appointments/' . $slot['appointment_id']) ?>">نوبت</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($editable): ?>
    <form class="mr-card" method="post" action="<?= url('/admin/resources/' . $resource['id']) ?>">
        <?= csrf_field() ?>
        <div class="mr-card__head"><h2 class="mr-card__title">ویرایش منبع</h2></div>
        <div class="mr-card__body">
            <div class="mr-field">
                <label class="mr-label" for="name">نام</label>
                <input class="mr-input" id="name" name="name" value="<?= e($resource['name']) ?>" required>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="type">نوع</label>
                <select class="mr-select" id="type" name="type">
                    <?php foreach ($types as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $resource['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="branch_id">شعبه</label>
                <select class="mr-select" id="branch_id" name="branch_id">
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$resource['branch_id'] === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="capacity">ظرفیت هم‌زمان</label>
                <input class="mr-input mr-num" id="capacity" name="capacity" type="number" min="1" max="255"
                       value="<?= (int)$resource['capacity'] ?>" dir="ltr">
            </div>
            <div class="mr-field">
                <label class="mr-label" for="status">وضعیت</label>
                <select class="mr-select" id="status" name="status">
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $resource['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="mr-btn mr-btn--primary mr-btn--block" type="submit">ذخیره تغییرات</button>
        </div>
        <div class="mr-card__foot">
            <button class="mr-btn mr-btn--danger mr-btn--sm" type="submit"
                    formaction="<?= url('/admin/resources/' . $resource['id'] . '/delete') ?>"
                    onclick="return confirm('این منبع حذف شود؟')">حذف منبع</button>
        </div>
    </form>
    <?php endif; ?>
</section>

<section class="mr-card mt-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">برنامه هفتگی در دسترس بودن</h2>
        <span class="text-xs text-muted">موتور رزرو از این بازه‌ها برای محاسبه ظرفیت استفاده می‌کند</span>
    </div>
    <form method="post" action="<?= url('/admin/resources/' . $resource['id'] . '/availability') ?>">
        <?= csrf_field() ?>
        <div class="mr-card__body grid grid-cols-1 md:grid-cols-2 gap-3">
            <?php foreach ($weekdays as $index => $label):
                $row   = $availability[$index][0] ?? null;
                $start = $row !== null ? substr((string)$row['start_time'], 0, 5) : substr((string)$resource['opening_time'], 0, 5);
                $end   = $row !== null ? substr((string)$row['end_time'], 0, 5) : substr((string)$resource['closing_time'], 0, 5);
            ?>
                <div class="flex items-center gap-2 border-b py-2">
                    <label class="flex items-center gap-2" style="min-width:7rem">
                        <input type="checkbox" name="active[<?= $index ?>]" value="1"
                               <?= $row !== null ? 'checked' : '' ?> <?= $editable ? '' : 'disabled' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                    <input class="mr-input mr-num" type="time" dir="ltr" name="start_time[<?= $index ?>]"
                           value="<?= e($start) ?>" <?= $editable ? '' : 'disabled' ?>>
                    <span class="text-muted">تا</span>
                    <input class="mr-input mr-num" type="time" dir="ltr" name="end_time[<?= $index ?>]"
                           value="<?= e($end) ?>" <?= $editable ? '' : 'disabled' ?>>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($editable): ?>
            <div class="mr-card__foot">
                <button class="mr-btn mr-btn--primary" type="submit">ذخیره برنامه هفتگی</button>
            </div>
        <?php endif; ?>
    </form>
</section>
<?php
View::endSection();
