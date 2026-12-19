<?php
use App\Core\View;
use App\Services\WorkflowService;

View::extend('admin');
View::section('content');

/**
 * @var array $types @var array $moneyTypes @var array $chains @var float $threshold
 * @var array $branches @var int|null $scopedBranchId
 */
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise / گردش کار</div>
        <h1>ثبت درخواست جدید</h1>
        <p>زنجیرهٔ تأیید بر اساس نوع درخواست و مبلغ آن به‌صورت خودکار ساخته می‌شود</p>
    </div>
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/workflow') ?>">بازگشت</a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <form class="mr-card md:col-span-2" method="post" action="<?= url('/admin/workflow') ?>">
        <?= csrf_field() ?>
        <div class="mr-card__head"><h2 class="mr-card__title">اطلاعات درخواست</h2></div>
        <div class="mr-card__body">
            <div class="mr-field">
                <label class="mr-label" for="type">نوع درخواست</label>
                <select class="mr-select" id="type" name="type" required>
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= (string)old('type') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (error_for('type')): ?><span class="mr-help text-danger"><?= e(error_for('type')) ?></span><?php endif; ?>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="title">عنوان</label>
                <input class="mr-input" id="title" name="title" maxlength="160" required value="<?= e(old('title')) ?>"
                       placeholder="مثال: تخفیف ۳۰٪ برای مشتری وفادار">
                <?php if (error_for('title')): ?><span class="mr-help text-danger"><?= e(error_for('title')) ?></span><?php endif; ?>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="amount">مبلغ (تومان)</label>
                <input class="mr-input mr-num" id="amount" name="amount" type="number" step="1000" min="0" value="<?= e(old('amount')) ?>">
                <span class="mr-help">برای درخواست مرخصی خالی بگذارید. مبلغ‌های بیش از <?= money($threshold, false) ?> تومان به مدیر ارجاع می‌شود.</span>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="branch_id">شعبه</label>
                <select class="mr-select" id="branch_id" name="branch_id" <?= $scopedBranchId !== null ? 'disabled' : '' ?>>
                    <option value="">همهٔ شعب</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>"
                            <?= $scopedBranchId !== null && (int)$b['id'] === $scopedBranchId ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="reference">مرجع (اختیاری)</label>
                <input class="mr-input" id="reference" name="reference" maxlength="120" value="<?= e(old('reference')) ?>"
                       placeholder="شمارهٔ فاکتور، کد نوبت یا نام خدمت">
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label" for="description">شرح درخواست</label>
                <textarea class="mr-input" id="description" name="description" rows="4" maxlength="1000"><?= e(old('description')) ?></textarea>
            </div>
        </div>
        <div class="mr-card__foot flex gap-2 justify-end">
            <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/workflow') ?>">انصراف</a>
            <button class="mr-btn mr-btn--primary" type="submit">ثبت درخواست</button>
        </div>
    </form>

    <div class="mr-card">
        <div class="mr-card__head"><h2 class="mr-card__title">زنجیرهٔ تأیید</h2></div>
        <div class="mr-card__body">
            <p class="text-xs text-muted mb-3">
                هر نوع درخواست زنجیرهٔ خودش را دارد؛ ستون دوم زمانی اعمال می‌شود که مبلغ درخواست
                از <?= money($threshold, false) ?> تومان بیشتر باشد.
            </p>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>نوع</th><th>مبلغ کم</th><th>مبلغ زیاد</th></tr></thead>
                    <tbody>
                    <?php foreach ($types as $k => $label): $c = $chains[$k]; ?>
                        <tr>
                            <td class="text-xs"><?= e($label) ?></td>
                            <td class="text-xs"><?= e(implode(' ← ', array_map([WorkflowService::class, 'roleLabel'], $c[0]))) ?></td>
                            <td class="text-xs"><?= e(implode(' ← ', array_map([WorkflowService::class, 'roleLabel'], $c[1]))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php View::endSection();
