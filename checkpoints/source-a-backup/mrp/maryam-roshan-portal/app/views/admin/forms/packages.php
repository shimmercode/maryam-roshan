<?php
use App\Core\View;

View::extend('admin');

/**
 * فهرست بسته‌ها و زنجیره‌های فرم.
 *
 * @var array $rows @var array $chains @var array $staff @var bool $canCreate
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');

$statusLabels = [
    'OPEN'        => 'باز',
    'IN_PROGRESS' => 'در حال تکمیل',
    'COMPLETE'    => 'تکمیل‌شده',
    'CANCELLED'   => 'لغوشده',
];
$statusTones = [
    'OPEN' => 'muted', 'IN_PROGRESS' => 'warning', 'COMPLETE' => 'success', 'CANCELLED' => 'danger',
];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb"><a href="<?= url('/admin/forms') ?>">فرم‌ها</a></div>
        <h1>بسته‌ها و زنجیره‌های فرم</h1>
        <p>
            فرم‌هایی که به هم پیوسته‌اند در قالب یک بسته دنبال می‌شوند: چرخه ارزیابی
            (مدیریت مشتریان ← ارزیابی ← صورتجلسه) و بسته قرارداد (قرارداد + الحاقیات + آیین‌نامه).
        </p>
    </div>
</div>

<?php if ($canCreate): ?>
    <section class="mr-card mb-4">
        <div class="mr-card__head"><h2 class="mr-card__title">شروع بسته جدید</h2></div>
        <form class="mr-card__body" method="post" action="<?= url('/admin/forms/packages') ?>">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div class="mr-field mb-0">
                    <label class="mr-label" for="chain_code">نوع بسته</label>
                    <select class="mr-select" id="chain_code" name="chain_code" required>
                        <?php foreach ($chains as $c): ?>
                            <option value="<?= e((string)$c['code']) ?>"><?= e((string)$c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="pkg_staff">پرسنل</label>
                    <select class="mr-select" id="pkg_staff" name="staff_id">
                        <option value="">— انتخاب پرسنل —</option>
                        <?php foreach ($staff as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e((string)$s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="fw-hint">برای بسته‌های مرتبط با پرسنل الزامی است.</span>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="pkg_title">عنوان (اختیاری)</label>
                    <input class="mr-input" id="pkg_title" name="title" type="text"
                           placeholder="مثلاً بسته قرارداد آذر ۱۴۰۴">
                </div>
                <div>
                    <button class="mr-btn mr-btn--primary" type="submit">
                        <i class="bi bi-plus-lg"></i> ایجاد بسته
                    </button>
                </div>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if ($rows === []): ?>
    <?= component('empty', [
        'title' => 'هنوز بسته‌ای ایجاد نشده است',
        'text'  => 'یک بسته بسازید تا فرم‌های مرتبط با یک پرسنل یا یک دوره، کنار هم و با پیشرفت مشخص دنبال شوند.',
        'icon'  => '🗃',
    ]) ?>
<?php else: ?>
    <div class="mr-card">
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>نوع</th>
                        <th>پرسنل</th>
                        <th>فرم‌ها</th>
                        <th>وضعیت</th>
                        <th>آخرین تغییر</th>
                        <th class="text-start">اقدام</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): $st = (string)$r['status']; ?>
                        <tr>
                            <td><?= e((string)($r['title'] ?? $r['chain_title'])) ?></td>
                            <td><?= (string)$r['kind'] === 'PACKAGE' ? 'بسته سند' : 'زنجیره مراحل' ?></td>
                            <td><?= e((string)($r['staff_name'] ?? '—')) ?></td>
                            <td class="mr-num"><?= fa((int)$r['item_count']) ?></td>
                            <td>
                                <span class="mr-badge mr-badge--<?= e($statusTones[$st] ?? 'muted') ?>">
                                    <?= e($statusLabels[$st] ?? $st) ?>
                                </span>
                            </td>
                            <td><?= jdate((string)$r['updated_at'], 'j F Y — H:i') ?></td>
                            <td class="text-start">
                                <a class="mr-btn mr-btn--ghost mr-btn--sm"
                                   href="<?= url('/admin/forms/packages/' . (int)$r['id']) ?>">باز کردن</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php
View::endSection();
