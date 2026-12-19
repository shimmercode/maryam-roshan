<?php
use App\Core\View;

View::extend('admin');

/**
 * مرکز یکپارچه‌سازی — کارت هر سرویس بیرونی با وضعیت صادقانه‌اش.
 *
 * اصل طراحی این صفحه: هیچ سرویسی وانمود نمی‌کند کار می‌کند. یک سرویس
 * «تنظیم‌نشده» با رنگ خاکستری و متن صریح دیده می‌شود، و دقیقاً می‌گوید چه
 * چیزی کم است (ارائه‌دهنده؟ کلید؟ آدرس؟). صفحه تنظیماتی که موفقیت جعلی
 * نشان دهد، بدتر از نبودنش است.
 *
 * @var array $items @var array $grouped @var array $categories @var array $statuses
 * @var array $tones @var bool $canManage @var array $webhooks @var array $settings
 */

View::section('head');
?>
<link rel="stylesheet" href="<?= asset('css/forms.css') ?>">
<?php
View::endSection();

View::section('content');

$settingValue = static function (string $key, mixed $default = null) use ($settings) {
    return $settings[$key]['value'] ?? $default;
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت</div>
        <h1>یکپارچه‌سازی‌ها و سرویس‌های بیرونی</h1>
        <p>
            تلفن ابری، رونویسی تماس، هوش مصنوعی، پیامک، پرداخت و پیام‌رسان‌ها.
            هر سرویس تا زمانی که ارائه‌دهنده و کلیدش تنظیم نشود، غیرفعال می‌ماند.
        </p>
    </div>
    <div>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/calls') ?>">
            <i class="bi bi-telephone"></i> دفتر تماس‌ها
        </a>
    </div>
</div>

<div class="mr-alert mr-alert--info mb-4">
    <i class="bi bi-shield-lock"></i>
    <strong>کلیدهای API هرگز در پایگاه داده ذخیره نمی‌شوند.</strong>
    هر سرویس نام یک متغیر محیطی دارد؛ مقدار آن را در فایل <code>.env</code> روی سرور قرار دهید.
    این صفحه فقط می‌گوید کلید «تنظیم شده» یا «نشده» است و هیچ‌وقت خود کلید را نشان نمی‌دهد.
</div>

<?php foreach ($grouped as $cat => $list): ?>
    <h2 class="mr-section-title"><?= e($categories[$cat] ?? $cat) ?></h2>
    <div class="int-grid mb-5">
        <?php foreach ($list as $it): ?>
            <?php
            $code   = (string)$it['code'];
            $status = (string)$it['status'];
            $config = $it['config'] ?? [];
            ?>
            <section class="int-card">
                <header class="int-card__head">
                    <h3 class="int-card__title"><?= e((string)$it['title']) ?></h3>
                    <span class="mr-badge mr-badge--<?= e($tones[$status] ?? 'muted') ?>">
                        <?= e($statuses[$status] ?? $status) ?>
                    </span>
                </header>
                <p class="int-card__desc"><?= e((string)($it['description'] ?? '')) ?></p>

                <dl class="int-card__facts">
                    <dt>کلید محیطی</dt>
                    <dd>
                        <?php if (empty($it['secret_env'])): ?>
                            نیاز ندارد
                        <?php else: ?>
                            <code dir="ltr"><?= e((string)$it['secret_env']) ?></code>
                            <?php if (!empty($it['has_secret'])): ?>
                                <span class="mr-badge mr-badge--success">تنظیم‌شده</span>
                            <?php else: ?>
                                <span class="mr-badge mr-badge--warning">در .env تنظیم نشده</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </dd>
                    <?php if (!empty($it['last_check_at'])): ?>
                        <dt>آخرین آزمون</dt>
                        <dd><?= jdate((string)$it['last_check_at'], 'j F Y — H:i') ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($it['last_error'])): ?>
                        <dt>آخرین خطا</dt>
                        <dd class="text-danger"><?= e((string)$it['last_error']) ?></dd>
                    <?php endif; ?>
                </dl>

                <?php if ($canManage): ?>
                    <form method="post" action="<?= url('/admin/integrations/' . $code) ?>" class="int-card__form">
                        <?= csrf_field() ?>
                        <div class="mr-field">
                            <label class="mr-label" for="prov_<?= e($code) ?>">ارائه‌دهنده</label>
                            <input class="mr-input" id="prov_<?= e($code) ?>" name="provider" type="text"
                                   value="<?= e((string)($it['provider'] ?? '')) ?>"
                                   placeholder="نام سرویس‌دهنده‌ای که قرارداد بسته‌اید">
                        </div>
                        <div class="mr-field">
                            <label class="mr-label" for="url_<?= e($code) ?>">نشانی سرویس (Base URL)</label>
                            <input class="mr-input" id="url_<?= e($code) ?>" name="base_url" type="url" dir="ltr"
                                   value="<?= e((string)($it['base_url'] ?? '')) ?>"
                                   placeholder="https://api.example.com/v1">
                        </div>

                        <?php if ($code === 'telephony'): ?>
                            <div class="mr-field">
                                <label class="mr-label" for="line_<?= e($code) ?>">شماره خط سالن</label>
                                <input class="mr-input mr-num" id="line_<?= e($code) ?>" dir="ltr"
                                       name="config[line_number]"
                                       value="<?= e((string)($config['line_number'] ?? '')) ?>">
                            </div>
                        <?php elseif ($code === 'ai_provider' || $code === 'call_transcription'): ?>
                            <div class="mr-field">
                                <label class="mr-label" for="model_<?= e($code) ?>">مدل</label>
                                <input class="mr-input" id="model_<?= e($code) ?>" dir="ltr" name="config[model]"
                                       value="<?= e((string)($config['model'] ?? '')) ?>"
                                       placeholder="مثلاً gpt-4o-mini یا whisper-1">
                            </div>
                        <?php elseif ($code === 'sms'): ?>
                            <div class="mr-field">
                                <label class="mr-label" for="sender_<?= e($code) ?>">شماره فرستنده</label>
                                <input class="mr-input mr-num" id="sender_<?= e($code) ?>" dir="ltr"
                                       name="config[sender]"
                                       value="<?= e((string)($config['sender'] ?? '')) ?>">
                            </div>
                        <?php endif; ?>

                        <label class="fw-choice fw-choice--single">
                            <input type="checkbox" name="is_enabled" value="1"
                                   <?= (int)$it['is_enabled'] === 1 ? 'checked' : '' ?>>
                            <span>فعال باشد</span>
                        </label>

                        <div class="int-card__actions">
                            <button class="mr-btn mr-btn--primary mr-btn--sm" type="submit">ذخیره</button>
                            <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit"
                                    formaction="<?= url('/admin/integrations/' . $code . '/ping') ?>">
                                آزمون اتصال
                            </button>
                        </div>
                    </form>

                    <?php if (in_array($code, ['telephony', 'call_transcription', 'whatsapp', 'instagram', 'payment_gateway'], true)): ?>
                        <form method="post" class="int-card__hook"
                              action="<?= url('/admin/integrations/' . $code . '/webhooks') ?>">
                            <?= csrf_field() ?>
                            <label class="mr-label" for="ev_<?= e($code) ?>">ساخت نشانی وب‌هوک ورودی</label>
                            <div class="flex gap-2">
                                <input class="mr-input" id="ev_<?= e($code) ?>" name="event" dir="ltr"
                                       placeholder="call.ended" required>
                                <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">ساخت</button>
                            </div>
                            <span class="fw-hint">نشانی ساخته‌شده را در پنل ارائه‌دهنده ثبت کنید.</span>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php if ($webhooks !== []): ?>
    <h2 class="mr-section-title">نشانی‌های وب‌هوک</h2>
    <div class="mr-card mb-5">
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>سرویس</th><th>رویداد</th><th>نشانی</th>
                        <th>فراخوانی</th><th>ناموفق</th><th>آخرین بار</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($webhooks as $w): ?>
                        <tr>
                            <td><?= e((string)($w['integration_title'] ?? $w['integration_code'] ?? '—')) ?></td>
                            <td dir="ltr"><?= e((string)$w['event']) ?></td>
                            <td>
                                <code dir="ltr" class="int-hook-url">
                                    <?= e(url('/webhooks/' . (string)($w['integration_code'] ?? '') . '/' . (string)$w['token'])) ?>
                                </code>
                            </td>
                            <td class="mr-num"><?= fa((int)$w['call_count']) ?></td>
                            <td class="mr-num"><?= fa((int)$w['fail_count']) ?></td>
                            <td><?= $w['last_called_at'] ? jdate((string)$w['last_called_at'], 'j F Y — H:i') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($canManage): ?>
    <h2 class="mr-section-title">تنظیمات عمومی</h2>
    <section class="mr-card">
        <form class="mr-card__body" method="post" action="<?= url('/admin/integrations/settings') ?>">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="fw-choice fw-choice--single">
                    <input type="checkbox" name="telephony_enabled" value="1"
                           <?= !empty($settingValue('telephony_enabled')) ? 'checked' : '' ?>>
                    <span>تلفن ابری فعال باشد</span>
                </label>
                <label class="fw-choice fw-choice--single">
                    <input type="checkbox" name="telephony_auto_match_customer" value="1"
                           <?= !empty($settingValue('telephony_auto_match_customer', true)) ? 'checked' : '' ?>>
                    <span>تطبیق خودکار شماره با پرونده مشتری</span>
                </label>
                <label class="fw-choice fw-choice--single">
                    <input type="checkbox" name="telephony_record_calls" value="1"
                           <?= !empty($settingValue('telephony_record_calls')) ? 'checked' : '' ?>>
                    <span>ضبط مکالمات</span>
                </label>
                <label class="fw-choice fw-choice--single">
                    <input type="checkbox" name="telephony_transcribe" value="1"
                           <?= !empty($settingValue('telephony_transcribe')) ? 'checked' : '' ?>>
                    <span>رونویسی خودکار تماس‌ها</span>
                </label>
                <div class="mr-field">
                    <label class="mr-label" for="retention">مدت نگهداری فایل و متن تماس (روز)</label>
                    <input class="mr-input mr-num" id="retention" dir="ltr" type="number" min="0"
                           name="telephony_retention_days"
                           value="<?= e((string)$settingValue('telephony_retention_days', 365)) ?>">
                    <span class="fw-hint">پس از این مدت، متن و فایل صوتی پاک می‌شود و فقط آمار تماس می‌ماند.</span>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="ratelimit">سقف درخواست API در دقیقه</label>
                    <input class="mr-input mr-num" id="ratelimit" dir="ltr" type="number" min="10"
                           name="api_rate_limit_per_minute"
                           value="<?= e((string)$settingValue('api_rate_limit_per_minute', 120)) ?>">
                </div>
            </div>

            <div class="mr-alert mr-alert--warning mt-4">
                <i class="bi bi-exclamation-triangle"></i>
                ضبط مکالمه بدون اطلاع‌رسانی به تماس‌گیرنده می‌تواند پیامد حقوقی داشته باشد.
                پیش از فعال‌سازی، پیام اطلاع‌رسانی ابتدای تماس را در پنل ارائه‌دهنده تنظیم کنید.
            </div>

            <button class="mr-btn mr-btn--primary mt-3" type="submit">ذخیره تنظیمات</button>
        </form>
    </section>
<?php endif; ?>
<?php
View::endSection();
