<?php
use App\Core\View;

View::extend('admin');

/**
 * مرکز هوش مصنوعی.
 *
 * @var array $today @var array $month @var array $byFeature @var array $recentErrors
 * @var array $settings @var bool $keyPresent @var string $baseUrl
 * @var float $budget @var float $spentToday
 */

$pct = $budget > 0 ? min(100, round(($spentToday / $budget) * 100)) : 0;
$featureLabels = [
    'offers'     => 'پیشنهاد هوشمند',
    'churn'      => 'تحلیل ریزش',
    'insight'    => 'دستیار مدیریت',
    'evaluation' => 'تحلیل ارزیابی',
    'call'       => 'تحلیل تماس',
    'test'       => 'آزمون',
];

View::section('head');
?>
<style>
  .ai-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:var(--mr-s4); margin-bottom:var(--mr-s5); }
  .ai-stat { background:var(--mr-surface); border:1px solid var(--mr-line); border-radius:var(--mr-radius); padding:var(--mr-s4); }
  .ai-stat__v { font-size:var(--mr-fs-2xl); font-weight:700; display:block; }
  .ai-stat__l { font-size:var(--mr-fs-xs); color:var(--mr-muted); }
  .ai-budget__bar { height:8px; background:var(--mr-surface-2); border-radius:99px; overflow:hidden; margin-top:var(--mr-s3); }
  .ai-budget__fill { height:100%; border-radius:99px; transition:width .3s; }
  .ai-key { font-family:var(--mr-font-mono,monospace); direction:ltr; text-align:left; }
</style>
<?php
View::endSection();

View::section('content');
?>

<?php if (!$keyPresent): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        <strong>کلید سرویس تنظیم نشده است.</strong>
        <p class="mb-0">
            کلید را در بخش «تنظیمات» پایین همین صفحه وارد کنید. اگر به فایل
            <code class="ai-key">.env</code> روی سرور دسترسی دارید، می‌توانید
            <code class="ai-key">AI_API_KEY</code> را آنجا هم بگذارید.
        </p>
    </div>
<?php elseif ($keySource === 'PANEL'): ?>
    <div class="mr-alert mr-alert--info mb-4">
        <strong>کلید از پنل خوانده می‌شود.</strong>
        <p class="mb-0">
            این کلید رمزنگاشته در پایگاه داده ذخیره شده و بر مقدار
            <code class="ai-key">.env</code> اولویت دارد.
            <?php if ($envKeyPresent): ?>
                با حذف آن، سامانه به کلید <code class="ai-key">.env</code> بازمی‌گردد.
            <?php endif; ?>
        </p>
    </div>
<?php else: ?>
    <div class="mr-alert mr-alert--info mb-4">
        <strong>کلید از فایل <code class="ai-key">.env</code> خوانده می‌شود.</strong>
        <p class="mb-0">
            برای جایگزینی، کلید تازه را در بخش «تنظیمات» وارد کنید؛ از آن پس
            کلید پنل ملاک خواهد بود.
        </p>
    </div>
<?php endif; ?>

<?php if (!$cryptoReady): ?>
    <div class="mr-alert mr-alert--warning mb-4">
        <strong>امکان ذخیره امن کلید در پنل فراهم نیست.</strong>
        <p class="mb-0">
            برای رمزنگاری کلید، مقدار <code class="ai-key">APP_KEY</code> در
            <code class="ai-key">.env</code> و فعال بودن افزونه
            <code class="ai-key">openssl</code> لازم است. کلید رمزنشده ذخیره نمی‌شود —
            تا رفع این مورد، کلید را مستقیماً در <code class="ai-key">.env</code> بگذارید.
        </p>
    </div>
<?php endif; ?>

<!-- وضعیت اتصال ------------------------------------------------------- -->
<section class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">وضعیت اتصال</h2>
        <?php if (can('ai.manage')): ?>
            <button class="mr-btn mr-btn--ghost mr-btn--sm" type="button" id="aiPing">
                آزمون اتصال
            </button>
        <?php endif; ?>
    </div>
    <div class="mr-card__body">
        <dl class="mr-dl">
            <dt>ارائه‌دهنده</dt>
            <dd><?= e((string)($settings['ai_provider'] ?? '—')) ?></dd>
            <dt>آدرس سرویس</dt>
            <dd class="ai-key"><?= e($baseUrl) ?></dd>
            <dt>مدل</dt>
            <dd class="ai-key"><?= e((string)($settings['ai_model'] ?? '—')) ?></dd>
            <dt>کلید</dt>
            <dd>
                <?php if ($keyPresent): ?>
                    <span class="mr-badge mr-badge--success">تنظیم شده</span>
                <?php else: ?>
                    <span class="mr-badge mr-badge--danger">تنظیم نشده</span>
                <?php endif; ?>
            </dd>
        </dl>
        <div id="aiPingResult" class="mt-3"></div>
    </div>
</section>

<!-- مصرف امروز -------------------------------------------------------- -->
<div class="ai-grid">
    <div class="ai-stat">
        <span class="ai-stat__v mr-num"><?= fa((int)($today['calls'] ?? 0)) ?></span>
        <span class="ai-stat__l">درخواست امروز</span>
    </div>
    <div class="ai-stat">
        <span class="ai-stat__v mr-num"><?= fa(number_format((float)($today['tokens'] ?? 0))) ?></span>
        <span class="ai-stat__l">توکن امروز</span>
    </div>
    <div class="ai-stat">
        <span class="ai-stat__v mr-num"><?= fa((int)($today['cached'] ?? 0)) ?></span>
        <span class="ai-stat__l">پاسخ از حافظه (رایگان)</span>
    </div>
    <div class="ai-stat">
        <span class="ai-stat__v mr-num" style="color:<?= (int)($today['errors'] ?? 0) > 0 ? 'var(--mr-danger)' : 'inherit' ?>">
            <?= fa((int)($today['errors'] ?? 0)) ?>
        </span>
        <span class="ai-stat__l">خطا امروز</span>
    </div>
</div>

<section class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">هزینه</h2></div>
    <div class="mr-card__body">
        <div class="d-flex justify-content-between align-items-baseline">
            <span>
                امروز:
                <strong class="mr-num">$<?= fa(number_format($spentToday, 4)) ?></strong>
                از سقف
                <span class="mr-num">$<?= fa(number_format($budget, 2)) ?></span>
            </span>
            <span class="text-muted text-sm">
                این ماه:
                <strong class="mr-num">$<?= fa(number_format((float)($month['cost'] ?? 0), 4)) ?></strong>
                (<span class="mr-num"><?= fa((int)($month['calls'] ?? 0)) ?></span> درخواست)
            </span>
        </div>
        <div class="ai-budget__bar">
            <div class="ai-budget__fill"
                 style="width:<?= $pct ?>%;background:<?= $pct >= 90 ? 'var(--mr-danger)' : ($pct >= 60 ? 'var(--mr-warning)' : 'var(--mr-success)') ?>"></div>
        </div>
        <?php if ($pct >= 100): ?>
            <p class="text-xs mt-2" style="color:var(--mr-danger)">
                سقف روزانه پر شده است. تا فردا درخواست تازه‌ای ارسال نمی‌شود و سامانه
                به محاسبه قاعده‌محور برمی‌گردد.
            </p>
        <?php endif; ?>
    </div>
</section>

<!-- مصرف به تفکیک قابلیت ---------------------------------------------- -->
<section class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">مصرف ۳۰ روز گذشته</h2></div>
    <div class="mr-card__body">
        <?php if ($byFeature === []): ?>
            <?= component('empty', ['title' => 'هنوز درخواستی ثبت نشده است', 'icon' => '🤖']) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead>
                        <tr>
                            <th>قابلیت</th><th>درخواست</th><th>هزینه</th>
                            <th>خطا</th><th>میانگین زمان</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byFeature as $f): ?>
                            <tr>
                                <td><?= e($featureLabels[$f['feature']] ?? (string)$f['feature']) ?></td>
                                <td class="mr-num"><?= fa((int)$f['calls']) ?></td>
                                <td class="mr-num">$<?= fa(number_format((float)$f['cost'], 4)) ?></td>
                                <td class="mr-num"><?= fa((int)$f['errors']) ?></td>
                                <td class="mr-num"><?= fa((int)$f['avg_ms']) ?> ms</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($recentErrors !== []): ?>
<section class="mr-card mb-4">
    <div class="mr-card__head"><h2 class="mr-card__title">آخرین خطاها</h2></div>
    <div class="mr-card__body">
        <div class="mr-table__wrap">
            <table class="mr-table">
                <thead><tr><th>زمان</th><th>قابلیت</th><th>کد</th><th>پیام</th></tr></thead>
                <tbody>
                    <?php foreach ($recentErrors as $er): ?>
                        <tr>
                            <td><?= jdate((string)$er['created_at'], 'j F — H:i') ?></td>
                            <td><?= e($featureLabels[$er['feature']] ?? (string)$er['feature']) ?></td>
                            <td class="ai-key text-xs"><?= e((string)$er['error_code']) ?></td>
                            <td class="text-sm"><?= e((string)$er['error_message']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- تنظیمات ------------------------------------------------------------ -->
<?php if (can('ai.manage')): ?>
<section class="mr-card">
    <div class="mr-card__head"><h2 class="mr-card__title">تنظیمات</h2></div>
    <form method="post" action="<?= url('/admin/ai/settings') ?>">
        <?= csrf_field() ?>
        <div class="mr-card__body">
            <div class="row g-3">
                <?php /* کلید: فیلد خالی یعنی «تغییر نده»، نه «پاک کن». */ ?>
                <div class="col-md-12">
                    <label class="mr-label" for="ai_api_key">کلید سرویس (API Key)</label>
                    <input class="mr-input ai-key" id="ai_api_key" name="ai_api_key"
                           type="password" dir="ltr" autocomplete="off"
                           placeholder="<?= $keyPresent
                               ? 'کلید ثبت شده است — برای تغییر، کلید تازه را بنویسید'
                               : 'sk-or-v1-... یا sk-proj-...' ?>">
                    <p class="text-xs text-muted mt-1">
                        <?php if ($keyPresent): ?>
                            کلید فعال: <code class="ai-key" dir="ltr"><?= e($keyMasked) ?></code>
                            (<?= $keySource === 'PANEL' ? 'ثبت‌شده در پنل' : 'از فایل .env' ?>).
                            این کادر را خالی بگذارید تا دست‌نخورده بماند.
                        <?php else: ?>
                            کلید پیش از ذخیره با AES-256-GCM رمزنگاری می‌شود و هرگز به
                            مرورگر بازگردانده نمی‌شود.
                        <?php endif; ?>
                    </p>
                    <?php if ($keySource === 'PANEL'): ?>
                        <label class="mr-check mt-1">
                            <input type="checkbox" name="ai_key_clear" value="1">
                            <span>
                                کلید ذخیره‌شده در پنل حذف شود
                                <?= $envKeyPresent ? '(بازگشت به کلید فایل .env)' : '' ?>
                            </span>
                        </label>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="mr-label" for="ai_base_url">آدرس سرویس</label>
                    <input class="mr-input ai-key" id="ai_base_url" name="ai_base_url"
                           value="<?= e($baseUrl) ?>" dir="ltr">
                    <p class="text-xs text-muted mt-1">
                        هر سرویس سازگار با OpenAI پذیرفته می‌شود — مثلاً
                        <code class="ai-key" dir="ltr">https://openrouter.ai/api/v1</code>
                        یا سرویس‌های واسط داخلی.
                    </p>
                </div>
                <div class="col-md-3">
                    <label class="mr-label" for="ai_model">مدل</label>
                    <input class="mr-input ai-key" id="ai_model" name="ai_model" dir="ltr"
                           value="<?= e((string)($settings['ai_model'] ?? '')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="mr-label" for="ai_provider">نام ارائه‌دهنده</label>
                    <input class="mr-input" id="ai_provider" name="ai_provider"
                           value="<?= e((string)($settings['ai_provider'] ?? '')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="mr-label" for="ai_daily_budget_usd">سقف روزانه (دلار)</label>
                    <input class="mr-input mr-num" id="ai_daily_budget_usd" type="number" step="0.01"
                           name="ai_daily_budget_usd" dir="ltr"
                           value="<?= e((string)($settings['ai_daily_budget_usd'] ?? '5')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="mr-label" for="ai_timeout_seconds">مهلت پاسخ (ثانیه)</label>
                    <input class="mr-input mr-num" id="ai_timeout_seconds" type="number"
                           name="ai_timeout_seconds" dir="ltr"
                           value="<?= e((string)($settings['ai_timeout_seconds'] ?? '25')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="mr-label" for="ai_cache_minutes">اعتبار حافظه (دقیقه)</label>
                    <input class="mr-input mr-num" id="ai_cache_minutes" type="number"
                           name="ai_cache_minutes" dir="ltr"
                           value="<?= e((string)($settings['ai_cache_minutes'] ?? '360')) ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <label class="mr-check">
                        <input type="checkbox" name="ai_enabled" value="1"
                               <?= !empty($settings['ai_enabled']) ? 'checked' : '' ?>>
                        <span>لایه هوش مصنوعی فعال باشد</span>
                    </label>
                </div>
                <div class="col-12">
                    <label class="mr-check">
                        <input type="checkbox" name="ai_send_customer_names" value="1"
                               <?= !empty($settings['ai_send_customer_names']) ? 'checked' : '' ?>>
                        <span>ارسال نام کوچک مشتری به سرویس بیرونی</span>
                    </label>
                    <p class="text-xs text-muted mt-1">
                        خاموش باشد، پیام‌ها بدون نام ساخته می‌شوند. شماره تماس در هیچ حالتی
                        ارسال نمی‌شود.
                    </p>
                </div>
            </div>
        </div>
        <div class="mr-card__foot">
            <button class="mr-btn mr-btn--primary" type="submit">ذخیره تنظیمات</button>
        </div>
    </form>
</section>
<?php endif; ?>

<?php
/*
 * فهرست قابلیت‌ها.
 *
 * هدف این بخش شفافیت است: مدیر باید بداند هوش مصنوعی دقیقاً کجای پرتال
 * کار می‌کند و هر قابلیت چه چیزی را می‌بیند. همه‌ی این‌ها بدون کلید هم
 * کار می‌کنند و در آن حالت به نتیجه‌ی قاعده‌محور برمی‌گردند.
 */
$assistants = $assistants ?? [];
?>
<?php if ($assistants !== []): ?>
<section class="mr-card mt-4">
    <div class="mr-card__head">
        <h3 class="mr-card__title">قابلیت‌های هوشمند پرتال</h3>
        <span class="mr-badge mr-badge--muted"><?= fa(count($assistants)) ?> قابلیت</span>
    </div>
    <div class="mr-card__body">
        <p class="text-sm text-muted mb-3">
            هر قابلیت پیشنهاد می‌دهد و تصمیم نهایی با شماست. اگر سرویس در دسترس نباشد،
            همان قابلیت با قاعده‌های داخلی پاسخ می‌دهد و صفحه‌ای از کار نمی‌افتد.
        </p>
        <div class="mr-table-wrap">
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>قابلیت</th>
                        <th>کاری که انجام می‌دهد</th>
                        <th>محل استفاده</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($assistants as $a): ?>
                    <tr>
                        <td><b><?= e($a['title']) ?></b></td>
                        <td class="text-sm text-muted"><?= e($a['description']) ?></td>
                        <td class="text-sm"><?= e($a['where']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>
<?php
View::endSection();

View::section('scripts');
?>
<script type="module">
  import { post } from '<?= asset('js/core.js') ?>';

  const btn = document.getElementById('aiPing');
  const out = document.getElementById('aiPingResult');

  btn?.addEventListener('click', async () => {
    btn.disabled = true;
    out.innerHTML = '<span class="text-muted text-sm">در حال آزمون…</span>';
    try {
      // post() پوسته پاسخ را باز می‌کند و مستقیم data را برمی‌گرداند.
      const d = (await post('<?= url('/admin/ai/ping') ?>', {})) ?? {};
      // پیام سرویس همان‌طور که هست نشان داده می‌شود؛ پنهان کردن دلیل واقعی
      // شکست، عیب‌یابی را برای مدیر ناممکن می‌کند.
      out.innerHTML = d.ok
        ? `<div class="mr-alert mr-alert--success mb-0">${d.message}
             (${d.models} مدل · ${d.ms} میلی‌ثانیه)</div>`
        : `<div class="mr-alert mr-alert--error mb-0">${d.message}</div>`;
    } catch (e) {
      out.innerHTML = '<div class="mr-alert mr-alert--error mb-0">آزمون انجام نشد.</div>';
    } finally {
      btn.disabled = false;
    }
  });
</script>
<?php
View::endSection();
