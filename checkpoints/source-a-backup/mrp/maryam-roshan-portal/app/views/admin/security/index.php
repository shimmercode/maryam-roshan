<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $kpis @var array $logins @var array $sessions @var array $users
 * @var array $audit @var array $suspiciousIps @var int $idleMinutes @var string $currentSessionId
 */

$shortAgent = static function (?string $ua): string {
    $ua = (string)$ua;
    if ($ua === '') {
        return '—';
    }
    foreach (['Firefox' => 'فایرفاکس', 'Edg/' => 'اج', 'Chrome' => 'کروم', 'Safari' => 'سافاری', 'curl' => 'curl', 'Mobile' => 'موبایل'] as $needle => $label) {
        if (str_contains($ua, $needle)) {
            return $label;
        }
    }
    return mb_substr($ua, 0, 24);
};
$idle = static function (int $minutes): string {
    if ($minutes < 60) {
        return fa($minutes) . ' دقیقه';
    }
    if ($minutes < 1440) {
        return fa(round($minutes / 60, 1)) . ' ساعت';
    }
    return fa(round($minutes / 1440, 1)) . ' روز';
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise</div>
        <h1>مرکز امنیت</h1>
        <p>ورودها، نشست‌های فعال، ورود دومرحله‌ای و رویدادهای حساس سامانه</p>
    </div>
    <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/settings/audit') ?>">گزارش کامل ممیزی</a>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'ورود ناموفق امروز', 'icon' => '🚫',
        'tone'  => (int)($kpis['failed_today'] ?? 0) > 0 ? 'danger' : 'success',
        'value' => fa((int)($kpis['failed_today'] ?? 0)),
        'hint'  => 'از ' . fa((int)($kpis['failed_ips'] ?? 0)) . ' آی‌پی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'ورود موفق امروز', 'icon' => '🔓', 'tone' => 'success',
        'value' => fa((int)($kpis['success_today'] ?? 0)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'نشست‌های فعال', 'icon' => '🖥', 'tone' => 'primary',
        'value' => fa((int)($kpis['active_sessions'] ?? 0)),
        'hint'  => 'نشست‌های ثبت‌شدهٔ کاربران',
    ]) ?>
    <?= component('kpi', [
        'label' => 'بدون ورود دومرحله‌ای', 'icon' => '🔐',
        'tone'  => (int)($kpis['without_2fa'] ?? 0) > 0 ? 'warning' : 'success',
        'value' => fa((int)($kpis['without_2fa'] ?? 0)),
        'hint'  => 'از ' . fa((int)($kpis['user_count'] ?? 0)) . ' کاربر پنل',
    ]) ?>
    <?= component('kpi', [
        'label' => 'حساب‌های قفل‌شده', 'icon' => '⛔',
        'tone'  => (int)($kpis['locked_accounts'] ?? 0) > 0 ? 'danger' : 'success',
        'value' => fa((int)($kpis['locked_accounts'] ?? 0)),
        'hint'  => 'وضعیت SUSPENDED',
    ]) ?>
</section>

<?php if ($suspiciousIps !== []): ?>
<div class="mr-alert mr-alert--warning mb-4">
    <strong>آی‌پی‌های پرتلاش (۲۴ ساعت اخیر):</strong>
    <?php foreach ($suspiciousIps as $ip): ?>
        <span class="mr-badge mr-badge--danger mr-num">
            <?= e($ip['ip_address']) ?> — <?= fa((int)$ip['attempts']) ?> تلاش ناموفق
        </span>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
    <div class="mr-card">
        <div class="mr-card__head">
            <h2 class="mr-card__title">آخرین ورودها</h2>
            <span class="text-xs text-muted">login_attempts</span>
        </div>
        <div class="mr-card__body">
            <?php if ($logins === []): ?>
                <?= component('empty', ['icon' => '🔑', 'title' => 'ورودی ثبت نشده']) ?>
            <?php else: ?>
                <div class="mr-table__wrap tr">
                    <table class="mr-table dt">
                        <thead><tr><th>شناسه</th><th>نتیجه</th><th>آی‌پی</th><th>مرورگر</th><th>زمان</th></tr></thead>
                        <tbody>
                        <?php foreach ($logins as $l): ?>
                            <tr>
                                <td class="text-xs">
                                    <span class="mr-num"><?= fa((string)$l['identifier']) ?></span>
                                    <?php if ($l['user_name'] !== null): ?>
                                        <div class="text-muted"><?= e($l['user_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="bs <?= (int)$l['successful'] === 1 ? 'success' : 'danger' ?>">
                                        <?= (int)$l['successful'] === 1 ? 'موفق' : 'ناموفق' ?>
                                    </span>
                                </td>
                                <td class="mr-num text-xs"><?= e($l['ip_address']) ?></td>
                                <td class="text-xs text-muted" title="<?= e($l['user_agent'] ?? '') ?>"><?= e($shortAgent($l['user_agent'])) ?></td>
                                <td class="text-xs"><?= jdate((string)$l['attempted_at'], 'Y/m/d H:i') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mr-card">
        <div class="mr-card__head">
            <h2 class="mr-card__title">نشست‌های فعال</h2>
            <span class="text-xs text-muted">بی‌فعالیتِ بیش از <?= fa($idleMinutes) ?> دقیقه راکد است</span>
        </div>
        <div class="mr-card__body">
            <?php if ($sessions === []): ?>
                <?= component('empty', ['icon' => '🖥', 'title' => 'نشست فعالی وجود ندارد']) ?>
            <?php else: ?>
                <div class="mr-table__wrap tr">
                    <table class="mr-table dt">
                        <thead><tr><th>کاربر</th><th>آی‌پی</th><th>مرورگر</th><th>آخرین فعالیت</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($sessions as $s): $isMine = $s['id'] === $currentSessionId; ?>
                            <tr>
                                <td class="text-xs">
                                    <?= e($s['user_name']) ?>
                                    <?php if ($isMine): ?><span class="mr-badge mr-badge--info">نشست جاری</span><?php endif; ?>
                                    <div class="text-muted mr-num"><?= fa((string)$s['mobile']) ?></div>
                                </td>
                                <td class="mr-num text-xs"><?= e($s['ip_address'] ?? '—') ?></td>
                                <td class="text-xs text-muted" title="<?= e($s['user_agent'] ?? '') ?>"><?= e($shortAgent($s['user_agent'])) ?></td>
                                <td class="text-xs <?= (int)$s['idle_minutes'] > $idleMinutes ? 'text-muted' : '' ?>">
                                    <?= $idle((int)$s['idle_minutes']) ?> پیش
                                    <div class="text-muted"><?= jdate((string)$s['last_activity'], 'Y/m/d H:i') ?></div>
                                </td>
                                <td>
                                    <?php if (!$isMine): ?>
                                        <form method="post" action="<?= url('/admin/security/sessions/revoke') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="session_id" value="<?= e($s['id']) ?>">
                                            <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">بستن</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="mr-card mb-4">
    <div class="mr-card__head">
        <h2 class="mr-card__title">ورود دومرحله‌ای کاربران</h2>
        <span class="text-xs text-muted">two_factor_auth · users.two_factor_enabled</span>
    </div>
    <div class="mr-card__body">
        <?php if ($users === []): ?>
            <?= component('empty', ['icon' => '👥', 'title' => 'کاربری یافت نشد']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr><th>کاربر</th><th>نقش‌ها</th><th>وضعیت حساب</th><th>۲FA</th><th>کد ارسال‌شده</th><th>آخرین ورود</th><th>نشست</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $u): $on = (int)$u['two_factor_enabled'] === 1; ?>
                        <tr>
                            <td>
                                <?= e($u['first_name'] . ' ' . $u['last_name']) ?>
                                <div class="text-xs text-muted mr-num"><?= fa((string)$u['mobile']) ?></div>
                            </td>
                            <td class="text-xs"><?= e($u['role_names'] ?? '—') ?></td>
                            <td><?= component('status_badge', ['status' => (string)$u['status']]) ?></td>
                            <td><span class="bs <?= $on ? 'success' : 'danger' ?>"><?= $on ? 'فعال' : 'غیرفعال' ?></span></td>
                            <td class="text-xs">
                                <?= fa((int)$u['twofa_rows']) ?> کد
                                <?php if ($u['twofa_last_used'] !== null): ?>
                                    <div class="text-muted">آخرین مصرف <?= jdate((string)$u['twofa_last_used'], 'Y/m/d H:i') ?></div>
                                <?php elseif ($u['twofa_channel'] !== null): ?>
                                    <div class="text-muted">کانال <?= e((string)$u['twofa_channel']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs">
                                <?= $u['last_login_at'] !== null ? jdate((string)$u['last_login_at'], 'Y/m/d H:i') : '—' ?>
                                <?php if ($u['last_login_ip'] !== null): ?>
                                    <div class="text-muted mr-num"><?= e($u['last_login_ip']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num text-xs"><?= fa((int)$u['session_count']) ?></td>
                            <td>
                                <form method="post" action="<?= url('/admin/security/two-factor') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <input type="hidden" name="enable" value="<?= $on ? '0' : '1' ?>">
                                    <button class="mr-btn mr-btn--soft mr-btn--sm" type="submit"><?= $on ? 'غیرفعال کردن' : 'فعال کردن' ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">رویدادهای اخیر ممیزی</h2>
        <span class="text-xs text-muted">audit_logs</span>
    </div>
    <div class="mr-card__body">
        <?php if ($audit === []): ?>
            <?= component('empty', ['icon' => '📋', 'title' => 'رویدادی ثبت نشده']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead><tr><th>رویداد</th><th>موجودیت</th><th>کاربر</th><th>آی‌پی</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php foreach ($audit as $a): ?>
                        <tr>
                            <td class="text-xs"><?= e($a['action']) ?></td>
                            <td class="text-xs text-muted">
                                <?= e($a['entity'] ?? '—') ?><?= $a['entity_id'] !== null ? ' #' . fa((int)$a['entity_id']) : '' ?>
                            </td>
                            <td class="text-xs"><?= e($a['user_name'] ?? 'سامانه') ?></td>
                            <td class="mr-num text-xs"><?= e($a['ip_address'] ?? '—') ?></td>
                            <td class="text-xs"><?= jdate((string)$a['created_at'], 'Y/m/d H:i') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php View::endSection();
