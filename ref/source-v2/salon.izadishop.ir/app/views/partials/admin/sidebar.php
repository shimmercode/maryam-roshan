<?php
/**
 * Admin navigation — grouped, colour-dotted, accordion sidebar matching the
 * client-approved mockup 1:1 (group order, labels, icons, colours).
 *
 * Every item is one of:
 *   - a REAL route in this app (verified against routes/web.php)
 *   - an external link (وب‌سایت عمومی → the salon's real separate website)
 *   - a portal link into the real customer/staff portal of this same app
 *   - a "/admin/soon/{slug}" honest placeholder for menu items that name a
 *     real product concept with no backend behind it yet (see
 *     Admin\ComingSoonController) — never a page with fabricated data.
 *
 * Items are additionally filtered by permission so no item a role cannot
 * use is ever shown, same as before this rebuild.
 */
$groups = [
    [
        'label' => 'اصلی',
        'color' => '#384381',
        'items' => [
            ['/admin',                        'داشبورد',       'bi-grid-1x2-fill', null, null],
            ['/admin/live',                   'تخته وضعیت زنده', 'bi-broadcast-pin', 'appointments.view', 'live'],
            ['/admin/appointments',           'نوبت‌ها',       'bi-calendar-check', 'appointments.view', 'appointments_today'],
            ['/admin/appointments/calendar',  'تقویم',         'bi-calendar3', 'appointments.view', null],
            ['/admin/booking-rules',          'موتور رزرو',    'bi-lightning-charge', 'settings.manage', null],
            ['/admin/resources',              'منابع و ظرفیت', 'bi-diagram-3', 'appointments.view', null],
            ['/admin/services',               'خدمات',         'bi-stars', 'services.view', null],
            ['/admin/staff',                  'پرسنل',         'bi-person-badge', 'staff.view', null],
            ['/admin/attendance',             'حضور و غیاب',   'bi-clock-history', 'staff.view', null],
            ['/admin/settings/branches',      'شعب',           'bi-shop', 'settings.manage', null],
            ['/admin/customers',              'مشتریان',       'bi-people', 'customers.view', null],
        ],
    ],
    [
        'label' => 'فروش و مالی',
        'color' => '#4690BF',
        'items' => [
            ['/admin/pos',               'POS و Checkout', 'bi-cart-check', 'finance.create', null],
            ['/admin/reports/sales',     'فروش',           'bi-graph-up-arrow', 'reports.view', null],
            ['/admin/invoices',          'فاکتورها',       'bi-receipt', 'finance.view', 'unpaid_invoices'],
            ['/admin/payments',          'پرداخت‌ها',      'bi-credit-card', 'finance.view', null],
            ['/admin/wallet',            'کیف پول',        'bi-wallet2', 'finance.view', null],
            ['/admin/commission',        'پورسانت',        'bi-percent', 'finance.view', null],
            ['/admin/cost',              'بهای تمام‌شده',  'bi-tags', 'reports.view', null],
            ['/admin/profitability',     'سودآوری',        'bi-piggy-bank', 'reports.view', null],
        ],
    ],
    [
        'label'     => 'حسابداری',
        'color'     => '#3f7d6a',
        // این گروه فقط در فضای کاری حسابداری دیده می‌شود (تب جدای بالای صفحه)
        'workspace' => 'accounting',
        'items' => [
            ['/admin/accounting',               'داشبورد مالی',   'bi-journal-bookmark', 'accounting.view', null],
            ['/admin/accounting/entries',       'دفتر روزنامه',   'bi-journals', 'accounting.view', null],
            ['/admin/accounting/trial-balance', 'تراز آزمایشی',   'bi-list-columns', 'accounting.view', null],
            ['/admin/accounting/statements',    'صورت‌های مالی',  'bi-file-earmark-bar-graph', 'accounting.view', null],
            ['/admin/accounting/accounts',      'دفتر حساب‌ها',   'bi-diagram-3', 'accounting.view', null],
            ['/admin/accounting/periods',       'دوره‌های مالی',  'bi-calendar-range', 'accounting.view', null],
        ],
    ],
    [
        'label' => 'CRM و وفاداری',
        'color' => '#2e9e6b',
        'items' => [
            ['/admin/customers',           'Customer 360',      'bi-person-vcard', 'customers.view', null],
            ['/admin/marketing/discounts', 'باشگاه مشتریان',    'bi-award', 'marketing.view', null],
            ['/admin/churn',               'مدیریت ریزش',       'bi-graph-down-arrow', 'customers.view', null],
            ['/admin/surveys',             'نظرسنجی‌ها',        'bi-clipboard-check', 'customers.view', null],
            ['/admin/reputation',          'نظرات و امتیازها',   'bi-star-half', 'customers.view', null],
            ['/admin/tickets',             'تیکت و شکایات',     'bi-life-preserver', 'customers.view', 'open_tickets'],
        ],
    ],
    [
        'label' => 'بازاریابی',
        'color' => '#e0a43a',
        'items' => [
            ['/admin/marketing/campaigns',   'کمپین‌ها',                 'bi-megaphone', 'marketing.view', null],
            ['/admin/marketing/automations', 'Marketing Automation',     'bi-robot', 'marketing.view', null],
            ['/admin/communications',        'ارتباطات',                 'bi-chat-dots', 'marketing.view', null],
            ['/admin/waitlist',              'صف انتظار',                'bi-hourglass-split', 'appointments.view', null],
            ['/admin/marketing/discounts',   'تخفیف‌ها',                 'bi-percent', 'marketing.view', null],
        ],
    ],
    [
        'label' => 'انبار و تأمین',
        'color' => '#b87d7b',
        'items' => [
            ['/admin/inventory/products',     'محصولات',          'bi-box-seam', 'inventory.view', null],
            ['/admin/inventory',               'انبار',            'bi-boxes', 'inventory.view', null],
            ['/admin/inventory/transactions',  'گردش کالا',        'bi-arrow-left-right', 'inventory.view', null],
            ['/admin/suppliers',               'تأمین‌کنندگان',    'bi-truck', 'inventory.view', null],
            ['/admin/procurement',             'درخواست خرید',     'bi-cart-plus', 'inventory.view', null],
        ],
    ],
    [
        'label' => 'فرم‌ها و اسناد',
        'color' => '#6f5b9e',
        'items' => [
            ['/admin/forms',                  'همه فرم‌ها',       'bi-ui-checks', 'forms.view', null],
            ['/admin/forms/inbox',            'کارتابل من',       'bi-inbox', 'forms.view', 'forms_inbox'],
            ['/admin/forms?category=EVALUATION', 'ارزیابی',       'bi-clipboard-data', 'forms.view', null],
            ['/admin/forms?category=CONTRACT',   'قراردادها',     'bi-file-earmark-ruled', 'forms.view', null],
            ['/admin/forms?category=FINANCE',    'تسویه حساب',    'bi-cash-stack', 'forms.view', null],
            ['/admin/forms?category=HR',         'درخواست همکاری', 'bi-person-plus', 'forms.view', null],
        ],
    ],
    [
        'label' => 'Enterprise',
        'color' => '#d9534f',
        'items' => [
            ['/admin/reports',            'BI & Analytics',  'bi-bar-chart-line', 'reports.view', null],
            ['/admin/ai',                 'مرکز هوش مصنوعی', 'bi-stars', 'ai.view', null],
            ['/admin/workflow',           'گردش کار',        'bi-diagram-2', null, 'pending_approvals'],
            ['/admin/calls',              'تماس‌ها',          'bi-telephone', 'calls.view', null],
            ['/admin/integrations',       'یکپارچه‌سازی‌ها',   'bi-plug', 'integrations.view', null],
            ['/admin/settings/audit',     'Audit Log',       'bi-journal-text', 'settings.manage', null],
            ['/admin/security',           'مرکز امنیت',      'bi-shield-lock', 'settings.manage', null],
            ['/admin/settings/users',     'کاربران',         'bi-person-gear', 'settings.manage', null],
            ['/admin/roles',              'نقش‌ها و دسترسی', 'bi-key', 'settings.manage', null],
            ['/admin/notifications',      'اعلان‌ها',        'bi-bell', null, null],
            ['/admin/settings',           'تنظیمات',         'bi-gear', 'settings.manage', null],
            ['/admin/documents',          'آیین‌نامه و اسناد', 'bi-folder2-open', 'settings.manage', null],
            ['/admin/templates',          'قالب پیام‌ها',    'bi-file-earmark-richtext', 'marketing.view', null],
            ['/admin/settings/backups',   'پشتیبان‌گیری',    'bi-cloud-arrow-down', 'settings.manage', null],
            ['/admin/settings/branches',  'چندشعبه‌ای',      'bi-diagram-3-fill', 'settings.manage', null],
            ['/admin/branches-overview',  'نمای چندشعبه',    'bi-building', 'settings.manage', null],
            ['https://maryamroshan.com',  'وب‌سایت عمومی',   'bi-globe2', null, 'external'],
            ['/customer',                 'پنل مشتری',       'bi-person-square', null, 'portal'],
            ['/staff',                    'پنل پرسنل',       'bi-person-workspace', null, 'portal'],
        ],
    ],
];

/*
 * ماژول‌های اختصاصی.
 *
 * گروه‌های منو از روی خودِ دفتر ثبت ساخته می‌شوند، نه دستی. پس افزودن یک
 * ماژول تازه به ModuleRegistry، خودبه‌خود آن را در منو هم می‌آورد و
 * فهرست منو هرگز از واقعیت عقب نمی‌ماند.
 */
foreach (\App\Services\Platform\ModuleRegistry::byGroup() as $groupLabel => $mods) {
    $items = [];
    foreach ($mods as $modKey => $mod) {
        $items[] = ['/admin/m/' . $modKey, $mod['title'], $mod['icon'], $mod['permission'], null];
    }
    $groups[] = [
        'label' => $groupLabel . ' (ماژول‌ها)',
        'color' => '#7a6f9b',
        'items' => $items,
    ];
}

$currentPath    = $currentPath ?? '';

/*
 * فضای کاری فعال.
 *
 * حسابداری یک تب مستقل در نوار بالای صفحه است، نه یک گروه در منوی کناری.
 * وقتی کاربر داخل آن است، منوی کناری فقط منوی حسابداری را نشان می‌دهد تا
 * تمرکز به هم نخورد؛ بیرون از آن، گروه حسابداری اصلاً نمایش داده نمی‌شود.
 */
$activeWorkspace = str_starts_with($currentPath, '/admin/accounting') ? 'accounting' : 'main';

$groups = array_values(array_filter($groups, static function (array $g) use ($activeWorkspace): bool {
    return ($g['workspace'] ?? 'main') === $activeWorkspace;
}));

$unreadCount    = $unreadCount ?? 0;
$sidebarBadges  = $sidebarBadges ?? ['appointments_today' => 0, 'unpaid_invoices' => 0, 'forms_inbox' => 0];

$badgeValue = static function (?string $key) use ($unreadCount, $sidebarBadges): ?int {
    return match ($key) {
        'appointments_today' => (int)$sidebarBadges['appointments_today'],
        'unpaid_invoices'    => (int)$sidebarBadges['unpaid_invoices'],
        'forms_inbox'        => (int)($sidebarBadges['forms_inbox'] ?? 0),
        default              => null,
    };
};
?>
<aside class="sidebar mr-sidebar" id="mrSidebar">
    <div class="sb-h">
        <a class="logo" href="<?= url('/admin') ?>">
            <img class="logo-img" src="<?= asset('images/logo-mark.png') ?>"
                 alt="<?= e(setting('salon_name', 'مریم روشن')) ?>" width="38" height="38">
            <div class="logo-t">
                <h1><?= e(setting('salon_name', 'مریم روشن')) ?></h1>
                <span>پنل مدیریت</span>
            </div>
        </a>
        <button type="button" class="sb-close" data-sidebar-close aria-label="بستن منو"><i class="bi bi-x-lg"></i></button>
    </div>

    <nav class="sb-nav" aria-label="منوی اصلی" id="sidebarNav">
        <?php foreach ($groups as $gi => $group):
            $visible = array_filter($group['items'], static fn ($i) => $i[3] === null || can($i[3]));
            if ($visible === []) {
                continue;
            }
            $groupActive = false;
            foreach ($visible as $it) {
                if ($it[0] !== '/admin' && $it[0] !== '/customer' && $it[0] !== '/staff'
                    && str_starts_with('https', $it[0]) === false
                    && str_starts_with($currentPath, $it[0])) {
                    $groupActive = true;
                }
            }
            if ($currentPath === '/admin' && $group['label'] === 'اصلی') {
                $groupActive = true;
            }
            $groupId = 'nsg-' . $gi;
            ?>
            <div class="ns <?= $groupActive ? '' : 'is-collapsed' ?>" data-nav-group>
                <button type="button" class="ns-t" data-nav-toggle aria-expanded="<?= $groupActive ? 'true' : 'false' ?>" aria-controls="<?= $groupId ?>">
                    <span class="ns-d" style="background:<?= e($group['color']) ?>" aria-hidden="true"></span>
                    <span><?= e($group['label']) ?></span>
                    <span class="chev" aria-hidden="true"><i class="bi bi-chevron-down"></i></span>
                </button>
                <div class="ns-list" id="<?= $groupId ?>">
                    <?php foreach ($visible as [$href, $label, $icon, $perm, $badgeKind]):
                        $isExternal = str_starts_with($href, 'http');
                        $isPortal   = $badgeKind === 'portal';
                        $active     = !$isExternal && ($href === '/admin' ? $currentPath === '/admin' : str_starts_with($currentPath, $href));
                        $target     = $isExternal || $isPortal ? ' target="_blank" rel="noopener"' : '';
                        $count      = $badgeKind === 'soon' ? null : $badgeValue($badgeKind);
                        if ($href === '/admin/notifications') {
                            $count = $unreadCount > 0 ? min($unreadCount, 99) : null;
                        }
                        ?>
                        <a class="ni <?= $active ? 'active' : '' ?>" href="<?= $isExternal ? e($href) : url($href) ?>"<?= $target ?>
                           <?= $active ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                            <span><?= e($label) ?></span>
                            <?php if ($badgeKind === 'soon'): ?>
                                <span class="nb soon">به‌زودی</span>
                            <?php elseif ($count !== null && $count > 0): ?>
                                <span class="nb <?= $href === '/admin/invoices' ? 'dg' : '' ?>"><?= fa($count) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </nav>
</aside>
<div class="sidebar-ov" id="mrSidebarOv" data-sidebar-close aria-hidden="true"></div>
<script>
(function () {
    var nav = document.getElementById('sidebarNav');
    if (!nav || nav.dataset.bound) return;
    nav.dataset.bound = '1';
    nav.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-nav-toggle]');
        if (!btn) return;
        var group = btn.closest('[data-nav-group]');
        var collapsed = group.classList.toggle('is-collapsed');
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
})();
</script>
