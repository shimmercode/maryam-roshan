<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $role @var array $grouped @var array $modules @var array $assigned
 * @var array $users @var bool $isLocked @var bool $canDelete
 */
$total = 0;
foreach ($grouped as $list) {
    $total += count($list);
}
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise / نقش‌ها</div>
        <h1><?= e($role['name']) ?></h1>
        <p class="mr-num"><?= e($role['slug']) ?> — <?= e($role['description'] ?? 'بدون توضیح') ?></p>
    </div>
    <div class="flex gap-2 items-center">
        <span class="bs <?= (int)$role['is_system'] === 1 ? 'vip' : 'new' ?>">
            <?= (int)$role['is_system'] === 1 ? 'سیستمی' : 'سفارشی' ?>
        </span>
        <?php if ($canDelete): ?>
            <form method="post" action="<?= url('/admin/roles/' . (int)$role['id'] . '/delete') ?>">
                <?= csrf_field() ?>
                <button class="mr-btn mr-btn--ghost" type="submit">حذف نقش</button>
            </form>
        <?php endif; ?>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/roles') ?>">بازگشت</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'دسترسی‌های فعال', 'icon' => '🧩', 'tone' => 'primary',
        'value' => $isLocked ? fa($total) : fa(count($assigned)),
        'hint'  => 'از ' . fa($total) . ' دسترسی',
    ]) ?>
    <?= component('kpi', ['label' => 'کاربران این نقش', 'icon' => '👥', 'tone' => 'info', 'value' => fa(count($users))]) ?>
    <?= component('kpi', [
        'label' => 'وضعیت ویرایش', 'icon' => $isLocked ? '🔒' : '✏️',
        'tone'  => $isLocked ? 'warning' : 'success',
        'value' => $isLocked ? 'قفل‌شده' : 'قابل ویرایش',
        'hint'  => $isLocked ? 'مدیر ارشد همهٔ دسترسی‌ها را دارد' : 'تغییرات در role_permissions ذخیره می‌شود',
    ]) ?>
</section>

<?php if ($isLocked): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        نقش «مدیر ارشد» به‌صورت ذاتی همهٔ دسترسی‌های سامانه را دارد؛ این فهرست تنها برای مشاهده است.
    </div>
<?php endif; ?>

<form method="post" action="<?= url('/admin/roles/' . (int)$role['id'] . '/permissions') ?>">
    <?= csrf_field() ?>
    <div class="mr-card mb-4">
        <div class="mr-card__head">
            <h2 class="mr-card__title">ماتریس دسترسی</h2>
            <?php if (!$isLocked): ?>
                <div class="flex gap-2">
                    <button class="mr-btn mr-btn--ghost mr-btn--sm" type="button" data-all="1">انتخاب همه</button>
                    <button class="mr-btn mr-btn--ghost mr-btn--sm" type="button" data-all="0">پاک کردن همه</button>
                </div>
            <?php endif; ?>
        </div>
        <div class="mr-card__body">
            <?php if ($grouped === []): ?>
                <?= component('empty', ['icon' => '🧩', 'title' => 'دسترسی‌ای تعریف نشده']) ?>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <?php foreach ($grouped as $module => $list): ?>
                        <div class="mr-card">
                            <div class="mr-card__head">
                                <h3 class="mr-card__title"><?= e($modules[$module] ?? $module) ?></h3>
                                <span class="text-xs text-muted mr-num"><?= e((string)$module) ?></span>
                            </div>
                            <div class="mr-card__body">
                                <?php foreach ($list as $p): $on = $isLocked || in_array((int)$p['id'], $assigned, true); ?>
                                    <label class="flex gap-2 items-center mb-2">
                                        <input type="checkbox" name="permissions[]" value="<?= (int)$p['id'] ?>"
                                               <?= $on ? 'checked' : '' ?> <?= $isLocked ? 'disabled' : '' ?> data-perm>
                                        <span>
                                            <?= e($p['name']) ?>
                                            <span class="text-xs text-muted mr-num"><?= e($p['slug']) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!$isLocked): ?>
            <div class="mr-card__foot flex gap-2 justify-end">
                <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/roles') ?>">انصراف</a>
                <button class="mr-btn mr-btn--primary" type="submit">ذخیرهٔ دسترسی‌ها</button>
            </div>
        <?php endif; ?>
    </div>
</form>

<div class="mr-card">
    <div class="mr-card__head"><h2 class="mr-card__title">کاربران این نقش</h2></div>
    <div class="mr-card__body">
        <?php if ($users === []): ?>
            <?= component('empty', ['icon' => '👥', 'title' => 'هیچ کاربری این نقش را ندارد']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>کاربر</th><th>موبایل</th><th>شعبه</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                            <td class="mr-num text-xs"><?= fa((string)$u['mobile']) ?></td>
                            <td class="text-xs"><?= e($u['branch_name'] ?? '—') ?></td>
                            <td><?= component('status_badge', ['status' => (string)$u['status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();

if (!$isLocked):
View::section('scripts'); ?>
<script type="module">
document.querySelectorAll('[data-all]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const on = btn.dataset.all === '1';
        document.querySelectorAll('[data-perm]').forEach((cb) => { cb.checked = on; });
    });
});
</script>
<?php View::endSection();
endif;
