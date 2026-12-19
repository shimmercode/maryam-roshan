<?php
use App\Core\View;

View::extend('admin');

/**
 * ویرایش جدول امتیازبندی و رتبه‌بندی پرسنل.
 *
 * چرا این صفحه وجود دارد: آستانه‌های ۸۰/۷۰/۶۰/۵۰ و متن اقدام‌ها از آیین‌نامه
 * آذر ۱۴۰۴ می‌آیند، اما آیین‌نامه بازنگری می‌شود. اگر این اعداد در کد بمانند،
 * هر بازنگری یعنی انتشار نسخه جدید نرم‌افزار.
 *
 * اقدام‌ها عمداً به‌صورت متن چندخطی گرفته می‌شوند: هر خط یک «مرتبه تکرار».
 * ساده‌ترین شکلی که مدیر بدون آموزش JSON می‌تواند پله‌ها را کم و زیاد کند.
 *
 * @var array $bands @var array $defaults @var bool $customised
 * @var array $triggers @var int $window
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
        <div class="mr-breadcrumb">
            <a href="<?= url('/admin/forms') ?>">فرم‌ها</a> / جدول رتبه‌بندی
        </div>
        <h1>جدول امتیازبندی و رتبه‌بندی پرسنل</h1>
        <p>
            تبدیل امتیاز ارزیابی به رتبه و اقدام مدیریتی. این جدول مرجع محاسبه
            «صورتجلسه ارزیابی» و زنجیره فرم‌هاست.
        </p>
    </div>
    <div>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/forms') ?>">بازگشت به فرم‌ها</a>
    </div>
</div>

<div class="mr-alert mr-alert--<?= $customised ? 'warning' : 'info' ?> mb-4">
    <i class="bi bi-<?= $customised ? 'pencil-square' : 'info-circle' ?>"></i>
    <?php if ($customised): ?>
        این جدول توسط مدیر بازنویسی شده و با پیش‌فرض آیین‌نامه آذر ۱۴۰۴ تفاوت دارد.
    <?php else: ?>
        جدول فعلی همان پیش‌فرض آیین‌نامه داخلی (آذر ۱۴۰۴) است.
    <?php endif; ?>
    تغییر این مقادیر بر محاسبه دوره‌های آینده اثر می‌گذارد؛ ارزیابی‌های ثبت‌شده
    با امتیاز و رتبه لحظه ثبت خود باقی می‌مانند.
</div>

<form method="post" action="<?= url('/admin/forms/ranking') ?>">
    <?= csrf_field() ?>

    <?php foreach ($bands as $i => $b): ?>
        <?php $occText = implode("\n", array_values((array)$b['occurrences'])); ?>
        <section class="mr-card mb-3">
            <header class="mr-card__head">
                <h2 class="mr-card__title">
                    <span class="mr-badge mr-badge--<?= e((string)$b['tone']) ?>"><?= e((string)$b['rank']) ?></span>
                    <code dir="ltr" class="fw-hint"><?= e((string)$b['key']) ?></code>
                </h2>
            </header>
            <div class="mr-card__body fw-grid">
                <input type="hidden" name="bands[<?= (int)$i ?>][key]" value="<?= e((string)$b['key']) ?>">

                <div class="mr-field fw-field--third">
                    <label class="mr-label" for="rank_<?= (int)$i ?>">عنوان رتبه</label>
                    <input class="mr-input" id="rank_<?= (int)$i ?>" name="bands[<?= (int)$i ?>][rank]"
                           value="<?= e((string)$b['rank']) ?>" required>
                </div>
                <div class="mr-field fw-field--third">
                    <label class="mr-label" for="min_<?= (int)$i ?>">کف امتیاز</label>
                    <input class="mr-input mr-num" id="min_<?= (int)$i ?>" dir="ltr" type="number" min="0" max="100"
                           name="bands[<?= (int)$i ?>][min]" value="<?= (int)$b['min'] ?>" required>
                    <span class="fw-hint">شمولی است؛ پایین‌ترین باند همیشه از صفر شروع می‌شود.</span>
                </div>
                <div class="mr-field fw-field--third">
                    <label class="mr-label" for="max_<?= (int)$i ?>">سقف امتیاز</label>
                    <input class="mr-input mr-num" id="max_<?= (int)$i ?>" dir="ltr" type="number" min="0" max="100"
                           name="bands[<?= (int)$i ?>][max]" value="<?= (int)$b['max'] ?>" required>
                </div>

                <div class="mr-field fw-field--half">
                    <label class="mr-label" for="out_<?= (int)$i ?>">نتیجه عملکرد</label>
                    <input class="mr-input" id="out_<?= (int)$i ?>" name="bands[<?= (int)$i ?>][outcome]"
                           value="<?= e((string)$b['outcome']) ?>">
                </div>
                <div class="mr-field fw-field--half">
                    <label class="mr-label" for="sum_<?= (int)$i ?>">خلاصه سیاست</label>
                    <input class="mr-input" id="sum_<?= (int)$i ?>" name="bands[<?= (int)$i ?>][summary]"
                           value="<?= e((string)$b['summary']) ?>">
                </div>

                <div class="mr-field fw-field--full">
                    <label class="mr-label" for="occ_<?= (int)$i ?>">اقدام مدیریتی به تفکیک مرتبه تکرار</label>
                    <textarea class="mr-input" id="occ_<?= (int)$i ?>" rows="<?= max(2, count((array)$b['occurrences'])) ?>"
                              name="bands[<?= (int)$i ?>][occurrences]"><?= e($occText) ?></textarea>
                    <span class="fw-hint">
                        هر خط یک مرتبه: خط اول یعنی بار نخست، خط دوم یعنی دومین دوره متوالی با همین رتبه و…
                        اگر تکرار از تعداد خط‌ها بیشتر شود، آخرین خط ادامه می‌یابد.
                    </span>
                </div>
            </div>
        </section>
    <?php endforeach; ?>

    <section class="mr-card mb-3">
        <header class="mr-card__head">
            <h2 class="mr-card__title">حق فسخ طرف اول — ماده ۳۹</h2>
        </header>
        <div class="mr-card__body fw-grid">
            <p class="fw-hint fw-field--full">
                تعداد دوره‌های <strong>متوالی</strong> با یک رتبه که به طرف اول حق فسخ می‌دهد.
                مقدار صفر یعنی آن رتبه هرگز حق فسخ ایجاد نمی‌کند.
            </p>
            <?php foreach ($bands as $b): ?>
                <?php $k = (string)$b['key']; ?>
                <div class="mr-field fw-field--third">
                    <label class="mr-label" for="trg_<?= e($k) ?>">رتبه «<?= e((string)$b['rank']) ?>»</label>
                    <input class="mr-input mr-num" id="trg_<?= e($k) ?>" dir="ltr" type="number" min="0" max="20"
                           name="triggers[<?= e($k) ?>]" value="<?= (int)($triggers[$k] ?? 0) ?>">
                </div>
            <?php endforeach; ?>
            <div class="mr-field fw-field--third">
                <label class="mr-label" for="win">مهلت اعمال حق فسخ (روز)</label>
                <input class="mr-input mr-num" id="win" dir="ltr" type="number" min="1" max="180"
                       name="termination_window_days" value="<?= (int)$window ?>">
            </div>
        </div>
    </section>

    <div class="fw-actionbar">
        <button class="mr-btn mr-btn--primary" type="submit">ذخیره جدول</button>
        <button class="mr-btn mr-btn--ghost" type="submit"
                formaction="<?= url('/admin/forms/ranking/reset') ?>"
                onclick="return confirm('جدول به مقادیر پیش‌فرض آیین‌نامه بازمی‌گردد. ادامه می‌دهید؟');">
            بازگشت به پیش‌فرض آیین‌نامه
        </button>
    </div>
</form>
<?php
View::endSection();
