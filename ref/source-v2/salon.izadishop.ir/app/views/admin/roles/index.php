<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $roles @var int $permissionTotal @var array $locked @var int $userTotal */
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise</div>
        <h1>نقش‌ها و دسترسی</h1>
        <p>هر نقش مجموعه‌ای از <?= fa($permissionTotal) ?> دسترسی سامانه را در بر می‌گیرد</p>
    </div>
    <button class="mr-btn mr-btn--primary" type="button" id="newRoleBtn">نقش جدید</button>
</div>

<section class="kg mb-4">
    <?= component('kpi', ['label' => 'نقش‌ها', 'icon' => '🔑', 'value' => fa(count($roles)), 'tone' => 'primary']) ?>
    <?= component('kpi', ['label' => 'دسترسی‌های تعریف‌شده', 'icon' => '🧩', 'value' => fa($permissionTotal), 'tone' => 'info']) ?>
    <?= component('kpi', ['label' => 'کاربران پنل', 'icon' => '👥', 'value' => fa($userTotal), 'tone' => 'success']) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">فهرست نقش‌ها</h2>
        <span class="text-xs text-muted">نقش «مدیر ارشد» همهٔ دسترسی‌ها را دارد و قابل تغییر یا حذف نیست</span>
    </div>
    <div class="mr-card__body">
        <?php if ($roles === []): ?>
            <?= component('empty', ['icon' => '🔑', 'title' => 'نقشی تعریف نشده']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr><th>نقش</th><th>شناسه</th><th>کاربران</th><th>دسترسی‌ها</th><th>نوع</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($roles as $r): $isLocked = in_array((string)$r['slug'], $locked, true); ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/roles/' . (int)$r['id']) ?>"><strong><?= e($r['name']) ?></strong></a>
                                <div class="text-xs text-muted"><?= e($r['description'] ?? '—') ?></div>
                            </td>
                            <td class="text-xs mr-num"><?= e($r['slug']) ?></td>
                            <td class="mr-num">
                                <?= fa((int)$r['user_count']) ?>
                                <div class="text-xs text-muted"><?= fa((int)$r['active_users']) ?> فعال</div>
                            </td>
                            <td class="mr-num">
                                <?= $isLocked ? fa($permissionTotal) : fa((int)$r['permission_count']) ?>
                                <?php if ($isLocked): ?><div class="text-xs text-muted">کامل</div><?php endif; ?>
                            </td>
                            <td>
                                <span class="bs <?= (int)$r['is_system'] === 1 ? 'vip' : 'new' ?>">
                                    <?= (int)$r['is_system'] === 1 ? 'سیستمی' : 'سفارشی' ?>
                                </span>
                            </td>
                            <td>
                                <a class="mr-btn mr-btn--soft mr-btn--sm" href="<?= url('/admin/roles/' . (int)$r['id']) ?>">
                                    <?= $isLocked ? 'مشاهده' : 'ویرایش دسترسی‌ها' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-modal" id="roleModal" hidden>
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/roles') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">نقش جدید</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="roleModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field">
                    <label class="mr-label" for="roleName">نام نقش</label>
                    <input class="mr-input" id="roleName" name="name" maxlength="100" required placeholder="مثال: حسابدار">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="roleSlug">شناسهٔ نقش</label>
                    <input class="mr-input mr-num" id="roleSlug" name="slug" maxlength="50" required placeholder="ACCOUNTANT">
                    <span class="mr-help">فقط حروف بزرگ انگلیسی، عدد و زیرخط؛ با حرف شروع شود.</span>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="roleDesc">توضیح</label>
                    <input class="mr-input" id="roleDesc" name="description" maxlength="255">
                </div>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="roleModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ساخت نقش</button>
            </div>
        </form>
    </div>
</div>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';
document.getElementById('newRoleBtn')?.addEventListener('click', () => openModal('roleModal'));
</script>
<?php View::endSection();
