<?php
use App\Core\View;
View::extend('blank');
View::section('content');
?>
<div class="mr-auth__brand">
    <div class="mr-auth__brand-mark">
        <span class="mr-auth__logo-card">
            <img class="mr-auth__logo" src="<?= asset('images/logo.png') ?>"
                 alt="<?= e(setting('salon_name', 'سالن زیبایی مریم روشن')) ?>">
        </span>
        <p class="lead">باشگاه مشتریان</p>
    </div>

    <div class="d-flex flex-column gap-3">
        <div class="lb-feat">
            <span class="ic" aria-hidden="true"><i class="bi bi-calendar-check"></i></span>
            <span class="tx"><b>نوبت‌های من</b><span>مشاهده، پیگیری و لغو نوبت بدون تماس تلفنی</span></span>
        </div>
        <div class="lb-feat">
            <span class="ic" aria-hidden="true"><i class="bi bi-award"></i></span>
            <span class="tx"><b>امتیاز وفاداری</b><span>امتیازها و سطح عضویت خود را دنبال کنید</span></span>
        </div>
        <div class="lb-feat">
            <span class="ic" aria-hidden="true"><i class="bi bi-receipt"></i></span>
            <span class="tx"><b>سوابق و فاکتورها</b><span>تاریخچه خدمات و پرداخت‌ها در یک جا</span></span>
        </div>
    </div>
</div>

<div class="login-form">
<div class="mr-auth__head lf-head">
    <div class="mr-auth__mark mr-auth__mark--img">
        <img src="<?= asset('images/logo-square.png') ?>" alt="">
    </div>
    <h2 class="text-xl mb-1">ساخت حساب مشتری</h2>
    <p>برای دسترسی به نوبت‌ها و امتیازهای خود ثبت‌نام کنید</p>
</div>
<div class="mr-auth__body">
    <?= partial('flash') ?>

    <form method="post" action="<?= url('/register') ?>" id="registerForm" novalidate>
        <?= csrf_field() ?>

        <div class="grid" style="grid-template-columns:1fr 1fr;gap:0 12px">
            <div class="mr-field fg">
                <label class="mr-label" for="first_name">نام <span class="req">*</span></label>
                <input class="mr-input fc <?= error_for('first_name') ? 'is-invalid' : '' ?>"
                       id="first_name" name="first_name" value="<?= e(old('first_name')) ?>"
                       autocomplete="given-name" required autofocus>
                <div class="mr-error" data-error-for="first_name"><?= e(error_for('first_name')) ?></div>
            </div>

            <div class="mr-field fg">
                <label class="mr-label" for="last_name">نام خانوادگی <span class="req">*</span></label>
                <input class="mr-input fc <?= error_for('last_name') ? 'is-invalid' : '' ?>"
                       id="last_name" name="last_name" value="<?= e(old('last_name')) ?>"
                       autocomplete="family-name" required>
                <div class="mr-error" data-error-for="last_name"><?= e(error_for('last_name')) ?></div>
            </div>
        </div>

        <div class="mr-field fg">
            <label class="mr-label" for="mobile">موبایل <span class="req">*</span></label>
            <input class="mr-input fc <?= error_for('mobile') ? 'is-invalid' : '' ?>"
                   id="mobile" name="mobile" dir="ltr" inputmode="tel" placeholder="09121234567"
                   value="<?= e(old('mobile')) ?>" autocomplete="tel" required>
            <div class="mr-error" data-error-for="mobile"><?= e(error_for('mobile')) ?></div>
        </div>

        <div class="mr-field fg">
            <label class="mr-label" for="email">ایمیل <span class="text-muted text-xs">(اختیاری)</span></label>
            <input class="mr-input fc <?= error_for('email') ? 'is-invalid' : '' ?>"
                   id="email" name="email" type="email" dir="ltr"
                   value="<?= e(old('email')) ?>" autocomplete="email">
            <div class="mr-error" data-error-for="email"><?= e(error_for('email')) ?></div>
        </div>

        <div class="mr-field fg">
            <label class="mr-label" for="gender">جنسیت</label>
            <select class="mr-select fc" id="gender" name="gender">
                <option value="FEMALE" <?= old('gender') === 'MALE' ? '' : 'selected' ?>>خانم</option>
                <option value="MALE" <?= old('gender') === 'MALE' ? 'selected' : '' ?>>آقا</option>
                <option value="OTHER" <?= old('gender') === 'OTHER' ? 'selected' : '' ?>>ترجیح می‌دهم نگویم</option>
            </select>
        </div>

        <div class="mr-field fg">
            <label class="mr-label" for="password">رمز عبور <span class="req">*</span></label>
            <div class="relative">
                <input class="mr-input fc <?= error_for('password') ? 'is-invalid' : '' ?>"
                       id="password" name="password" type="password"
                       autocomplete="new-password" minlength="8" required>
                <button type="button" class="mr-btn mr-btn--ghost mr-btn--sm absolute"
                        style="inset-inline-start:6px;top:5px" data-toggle-password aria-label="نمایش رمز">👁</button>
            </div>
            <div class="text-xs text-muted mt-1">دست‌کم ۸ نویسه باشد.</div>
            <div class="mr-error" data-error-for="password"><?= e(error_for('password')) ?></div>
        </div>

        <div class="mr-field fg">
            <label class="mr-label" for="password_confirmation">تکرار رمز عبور <span class="req">*</span></label>
            <input class="mr-input fc" id="password_confirmation" name="password_confirmation"
                   type="password" autocomplete="new-password" required>
            <div class="mr-error" data-error-for="password_confirmation"></div>
        </div>

        <button class="mr-btn mr-btn--primary mr-btn--block mr-btn--lg btn-login" type="submit" id="registerSubmit">
            ساخت حساب
        </button>
    </form>

    <div class="text-center text-sm text-muted mt-5">
        قبلاً حساب ساخته‌اید؟
        <a href="<?= url('/login') ?>">ورود به حساب</a>
    </div>
</div>
</div>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { busy } from '<?= asset('js/core.js') ?>';

document.querySelector('[data-toggle-password]')?.addEventListener('click', () => {
    const input = document.getElementById('password');
    input.type = input.type === 'password' ? 'text' : 'password';
});

document.getElementById('registerForm')?.addEventListener('submit', (e) => {
    const form = e.target;
    const show = (name, msg) => {
        const box = form.querySelector(`[data-error-for="${name}"]`);
        if (box) box.textContent = msg;
        return msg === '';
    };

    // اعتبارسنجی سمت کاربر فقط برای بازخورد سریع است؛
    // داوری نهایی همیشه روی سرور انجام می‌شود.
    let ok = true;
    ok = show('first_name', form.first_name.value.trim() ? '' : 'وارد کردن نام الزامی است.') && ok;
    ok = show('last_name',  form.last_name.value.trim()  ? '' : 'وارد کردن نام خانوادگی الزامی است.') && ok;
    ok = show('mobile',     form.mobile.value.trim()     ? '' : 'وارد کردن شماره موبایل الزامی است.') && ok;
    ok = show('password',   form.password.value.length >= 8 ? '' : 'رمز عبور باید دست‌کم ۸ نویسه باشد.') && ok;
    ok = show('password_confirmation',
        form.password.value === form.password_confirmation.value ? '' : 'تکرار رمز عبور مطابقت ندارد.') && ok;

    if (!ok) { e.preventDefault(); return; }
    busy(document.getElementById('registerSubmit'), true, 'در حال ساخت حساب…');
});
</script>
<?php View::endSection();
