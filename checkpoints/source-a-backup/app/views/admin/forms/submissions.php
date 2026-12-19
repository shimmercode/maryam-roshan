<?php
use App\Core\View;
use App\Services\Forms\FormWorkflowService;

View::extend('admin');

/**
 * نمونه‌های یک فرم.
 *
 * @var array $form @var array $rows @var string $status @var array $statuses
 * @var array $staff @var bool $canCreate
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');
$formId = (int)$form['id'];
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb"><a href="<?= url('/admin/forms') ?>">فرم‌ها</a></div>
        <h1><?= e((string)$form['title']) ?></h1>
        <p><?= e((string)($form['description'] ?? '')) ?></p>
    </div>
</div>

<?php if ($canCreate): ?>
    <section class="mr-card mb-4">
        <div class="mr-card__head"><h2 class="mr-card__title">ایجاد نمونه جدید</h2></div>
        <form class="mr-card__body" method="post" action="<?= url('/admin/forms/' . $formId . '/start') ?>">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                <?php if ($form['subject_type'] === 'STAFF'): ?>
                    <div class="mr-field mb-0">
                        <label class="mr-label" for="staff_id">
                            این فرم مربوط به کدام پرسنل است؟ <span class="fw-req">*</span>
                        </label>
                        <select class="mr-select" id="staff_id" name="staff_id" required>
                            <option value="">— انتخاب پرسنل —</option>
                            <?php foreach ($staff as $s): ?>
                                <option value="<?= (int)$s['id'] ?>"><?= e((string)$s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="fw-hint">بدون انتخاب پرسنل، فرم ایجاد نمی‌شود.</span>
                    </div>
                <?php endif; ?>
                <div>
                    <button class="mr-btn mr-btn--primary" type="submit">
                        <i class="bi bi-plus-lg"></i> ایجاد و تکمیل فرم
                    </button>
                </div>
            </div>
        </form>
    </section>
<?php endif; ?>

<div class="mr-chips mb-4">
    <a class="mr-chip <?= $status === '' ? 'is-active' : '' ?>"
       href="<?= url('/admin/forms/' . $formId) ?>">همه</a>
    <?php foreach ($statuses as $key => $label): ?>
        <a class="mr-chip <?= $status === $key ? 'is-active' : '' ?>"
           href="<?= url('/admin/forms/' . $formId . '?status=' . $key) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($rows === []): ?>
    <?= component('empty', [
        'title' => 'هنوز نمونه‌ای از این فرم ثبت نشده است',
        'text'  => $canCreate
            ? 'با فرم بالا اولین نمونه را ایجاد کنید.'
            : 'پس از ایجاد توسط مدیر، نمونه‌ها اینجا نمایش داده می‌شوند.',
        'icon'  => '🗂',
    ]) ?>
<?php else: ?>
    <div class="mr-card">
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>شماره</th>
                        <th>پرسنل</th>
                        <th>نسخه</th>
                        <th>وضعیت</th>
                        <th>آخرین تغییر</th>
                        <th class="text-start">اقدام</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="mr-num"><?= fa((string)$r['submission_no']) ?></td>
                            <td><?= e((string)($r['staff_name'] ?? $r['customer_name'] ?? '—')) ?></td>
                            <td class="mr-num"><?= fa((int)$r['version']) ?></td>
                            <td>
                                <span class="mr-badge mr-badge--<?= e(FormWorkflowService::tone((string)$r['status'])) ?>">
                                    <?= e(FormWorkflowService::label((string)$r['status'])) ?>
                                </span>
                            </td>
                            <td><?= jdate((string)$r['updated_at'], 'j F Y — H:i') ?></td>
                            <td class="text-start">
                                <a class="mr-btn mr-btn--ghost mr-btn--sm"
                                   href="<?= url('/admin/forms/submissions/' . (int)$r['id']) ?>">باز کردن</a>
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
