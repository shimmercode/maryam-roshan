<?php
use App\Core\View;
use App\Services\Forms\FormWorkflowService;

View::extend('admin');

/**
 * کارتابل فرم‌ها — آنچه منتظر اقدام همین کاربر است.
 *
 * بررسی‌کننده: فرم‌های ارسال‌شده و در حال بررسی.
 * پرسنل: پیش‌نویس‌های خودش و فرم‌هایی که برای اصلاح برگشته‌اند.
 *
 * @var array $rows @var bool $isReviewer @var array $statuses
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb"><a href="<?= url('/admin/forms') ?>">فرم‌ها</a></div>
        <h1>کارتابل فرم‌ها</h1>
        <p>
            <?= $isReviewer
                ? 'فرم‌هایی که منتظر بررسی و تأیید شما هستند.'
                : 'فرم‌های شما که هنوز تکمیل یا ارسال نشده‌اند.' ?>
        </p>
    </div>
</div>

<?php if ($rows === []): ?>
    <?= component('empty', [
        'title' => $isReviewer ? 'کارتابل شما خالی است' : 'فرم ناتمامی ندارید',
        'text'  => $isReviewer
            ? 'در حال حاضر هیچ فرمی منتظر بررسی شما نیست.'
            : 'همه فرم‌های شما تکمیل و ارسال شده‌اند.',
        'icon'  => '✅',
    ]) ?>
<?php else: ?>
    <div class="mr-card">
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>فرم</th>
                        <th>شماره</th>
                        <?php if ($isReviewer): ?><th>پرسنل</th><?php endif; ?>
                        <th>وضعیت</th>
                        <th>آخرین تغییر</th>
                        <th class="text-start">اقدام</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <i class="bi <?= e((string)($r['icon'] ?? 'bi-file-earmark-text')) ?>"></i>
                                <?= e((string)$r['form_title']) ?>
                            </td>
                            <td class="mr-num"><?= fa((string)$r['submission_no']) ?></td>
                            <?php if ($isReviewer): ?>
                                <td><?= e((string)($r['staff_name'] ?? '—')) ?></td>
                            <?php endif; ?>
                            <td>
                                <span class="mr-badge mr-badge--<?= e(FormWorkflowService::tone((string)$r['status'])) ?>">
                                    <?= e(FormWorkflowService::label((string)$r['status'])) ?>
                                </span>
                            </td>
                            <td><?= jdate((string)$r['updated_at'], 'j F Y — H:i') ?></td>
                            <td class="text-start">
                                <a class="mr-btn mr-btn--primary mr-btn--sm"
                                   href="<?= url('/admin/forms/submissions/' . (int)$r['id']) ?>">
                                    <?= $isReviewer ? 'بررسی' : 'ادامه تکمیل' ?>
                                </a>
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
