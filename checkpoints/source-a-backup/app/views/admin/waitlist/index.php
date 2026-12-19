<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $entries @var array $filters @var array $statuses @var array $priorities
 * @var array $summary @var int|null $avgWaitMinutes @var array $branches
 * @var array $services @var array $staff @var bool $canChooseBranch
 */

$priorityPill = static fn (string $p): string => match ($p) {
    'URGENT' => 'danger',
    'HIGH'   => 'pending',
    'LOW'    => 'inactive',
    default  => 'new',
};
$statusPill = static fn (string $s): string => match ($s) {
    'WAITING'  => 'open',
    'NOTIFIED' => 'pending',
    'BOOKED'   => 'completed',
    default    => 'closed',
};
$age = static function (?int $minutes): string {
    if ($minutes === null) {
        return '—';
    }
    if ($minutes < 60) {
        return fa($minutes) . ' دقیقه';
    }
    if ($minutes < 1440) {
        return fa(round($minutes / 60, 1)) . ' ساعت';
    }
    return fa(round($minutes / 1440, 1)) . ' روز';
};
$window = static function (array $e): string {
    $from = $e['preferred_time_from'] !== null ? substr((string)$e['preferred_time_from'], 0, 5) : null;
    $to   = $e['preferred_time_to'] !== null ? substr((string)$e['preferred_time_to'], 0, 5) : null;
    if ($from === null && $to === null) {
        return 'هر ساعتی';
    }
    return fa((string)($from ?? '—')) . ' تا ' . fa((string)($to ?? '—'));
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / عملیات</div>
        <h1>صف انتظار</h1>
        <p>مشتریانی که منتظر آزاد شدن وقت هستند — به ترتیب اولویت و مدت انتظار</p>
    </div>
    <div class="flex gap-2 flex-wrap items-center">
        <?php if (can('appointments.create')): ?>
            <button class="mr-btn mr-btn--primary" type="button" data-open-add>افزودن به صف</button>
        <?php endif; ?>
        <a class="mr-btn mr-btn--ghost" href="<?= url('/admin/appointments/calendar') ?>">تقویم نوبت‌ها</a>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'در انتظار', 'icon' => '⏳', 'tone' => 'primary',
        'value' => fa((int)($summary['waiting'] ?? 0)),
        'hint' => fa((int)($summary['urgent_waiting'] ?? 0)) . ' مورد با اولویت بالا',
    ]) ?>
    <?= component('kpi', [
        'label' => 'اطلاع داده شده', 'icon' => '📣', 'tone' => 'info',
        'value' => fa((int)($summary['notified'] ?? 0)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'تبدیل به نوبت', 'icon' => '✅', 'tone' => 'success',
        'value' => fa((int)($summary['booked'] ?? 0)),
        'hint' => 'از ' . fa((int)($summary['total'] ?? 0)) . ' درخواست',
    ]) ?>
    <?= component('kpi', [
        'label' => 'میانگین انتظار', 'icon' => '⏱', 'tone' => 'warning',
        'value' => $avgWaitMinutes !== null ? $age($avgWaitMinutes) : '—',
        'hint' => 'موارد در انتظار',
    ]) ?>
    <?= component('kpi', [
        'label' => 'منقضی', 'icon' => '🗑', 'tone' => 'danger',
        'value' => fa((int)($summary['expired'] ?? 0)),
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <div class="mr-tabs tabs">
            <?php foreach (['WAITING' => 'در انتظار', 'NOTIFIED' => 'اطلاع داده شده', 'BOOKED' => 'نوبت گرفته', 'EXPIRED' => 'منقضی', 'ALL' => 'همه'] as $key => $label): ?>
                <a class="mr-tab tab <?= $filters['status'] === $key ? 'is-active' : '' ?>"
                   href="<?= url('/admin/waitlist?status=' . $key) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <span class="text-xs text-muted"><?= fa(count($entries)) ?> مورد</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/waitlist') ?>">
            <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
            <div class="mr-field">
                <label class="mr-label" for="priority">اولویت</label>
                <select class="mr-select" id="priority" name="priority">
                    <option value="">همه</option>
                    <?php foreach ($priorities as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['priority'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($canChooseBranch): ?>
                <div class="mr-field">
                    <label class="mr-label" for="branch_id">شعبه</label>
                    <select class="mr-select" id="branch_id" name="branch_id">
                        <option value="">همه</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($entries === []): ?>
            <?= component('empty', [
                'icon' => '⏳', 'title' => 'صف انتظار خالی است',
                'text' => 'هیچ مشتری‌ای در این وضعیت منتظر وقت نیست.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>مشتری</th>
                        <th>خدمت درخواستی</th>
                        <th>متخصص / شعبه</th>
                        <th>بازه دلخواه</th>
                        <th>اولویت</th>
                        <th>مدت انتظار</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($entries as $en): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/customers/' . (int)$en['customer_id']) ?>"><?= e($en['customer_name']) ?></a>
                                <div class="text-xs text-muted mr-num"><?= fa((string)$en['mobile']) ?></div>
                            </td>
                            <td class="text-xs">
                                <?= e($en['service_name'] ?? 'مشخص نشده') ?>
                                <?php if ($en['duration_minutes'] !== null): ?>
                                    <div class="text-muted"><span class="mr-num"><?= fa((int)$en['duration_minutes']) ?></span> دقیقه · <?= money($en['price'], false) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs">
                                <?php if ($en['staff_name'] !== null): ?>
                                    <span class="lb-swatch" style="background:<?= e((string)$en['staff_color']) ?>"></span>
                                    <?= e($en['staff_name']) ?>
                                <?php else: ?>
                                    <span class="text-muted">بدون ترجیح</span>
                                <?php endif; ?>
                                <div class="text-muted"><?= e($en['branch_name'] ?? '—') ?></div>
                            </td>
                            <td class="text-xs">
                                <?= $en['preferred_date'] !== null ? jdate((string)$en['preferred_date']) : 'هر روزی' ?>
                                <div class="text-muted mr-num"><?= $window($en) ?></div>
                            </td>
                            <td><span class="bs <?= $priorityPill((string)$en['priority']) ?>"><?= e($priorities[$en['priority']] ?? $en['priority']) ?></span></td>
                            <td><?= $age($en['waiting_minutes'] !== null ? (int)$en['waiting_minutes'] : null) ?></td>
                            <td>
                                <span class="bs <?= $statusPill((string)$en['status']) ?>"><?= e($statuses[$en['status']] ?? $en['status']) ?></span>
                                <?php if ($en['appointment_id'] !== null): ?>
                                    <div class="text-xs">
                                        <a class="mr-num" href="<?= url('/admin/appointments/' . (int)$en['appointment_id']) ?>"><?= fa((string)$en['appointment_code']) ?></a>
                                        <?= $en['booked_date'] !== null ? ' · ' . jdate((string)$en['booked_date']) : '' ?>
                                    </div>
                                <?php elseif ($en['notified_at'] !== null): ?>
                                    <div class="text-xs text-muted">اطلاع: <?= jdate((string)$en['notified_at'], 'Y/m/d H:i') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-table__actions">
                                <?php if (can('appointments.create') && in_array($en['status'], ['WAITING', 'NOTIFIED'], true)): ?>
                                    <button class="mr-btn mr-btn--primary mr-btn--sm" type="button"
                                            data-convert="<?= (int)$en['id'] ?>"
                                            data-name="<?= e($en['customer_name']) ?>"
                                            data-service="<?= (int)($en['service_id'] ?? 0) ?>"
                                            data-staff="<?= (int)($en['staff_id'] ?? 0) ?>"
                                            data-branch="<?= (int)($en['branch_id'] ?? 0) ?>"
                                            data-date="<?= $en['preferred_date'] !== null ? e(jdate((string)$en['preferred_date'])) : '' ?>"
                                            data-time="<?= $en['preferred_time_from'] !== null ? e(substr((string)$en['preferred_time_from'], 0, 5)) : '' ?>">ثبت نوبت</button>
                                    <form method="post" action="<?= url('/admin/waitlist/' . (int)$en['id'] . '/notify') ?>">
                                        <?= csrf_field() ?>
                                        <button class="mr-btn mr-btn--soft mr-btn--sm" type="submit">اطلاع</button>
                                    </form>
                                    <form method="post" action="<?= url('/admin/waitlist/' . (int)$en['id'] . '/drop') ?>">
                                        <?= csrf_field() ?>
                                        <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">حذف از صف</button>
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

<?php if (can('appointments.create')): ?>
<div class="mr-modal" id="addModal">
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/waitlist') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">افزودن به صف انتظار</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="addModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field">
                    <label class="mr-label" for="wlCustomerSearch">مشتری</label>
                    <input class="mr-input" id="wlCustomerSearch" autocomplete="off" placeholder="نام یا موبایل مشتری را بنویسید">
                    <input type="hidden" name="customer_id" id="wlCustomerId" required>
                    <div id="wlCustomerResults" class="text-xs"></div>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="wlService">خدمت</label>
                    <select class="mr-select" id="wlService" name="service_id">
                        <option value="">مشخص نشده</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="wlStaff">متخصص دلخواه</label>
                    <select class="mr-select" id="wlStaff" name="staff_id">
                        <option value="">بدون ترجیح</option>
                        <?php foreach ($staff as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($canChooseBranch): ?>
                    <div class="mr-field">
                        <label class="mr-label" for="wlBranch">شعبه</label>
                        <select class="mr-select" id="wlBranch" name="branch_id">
                            <option value="">مشخص نشده</option>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="grid grid-cols-3 gap-3">
                    <div class="mr-field">
                        <label class="mr-label" for="wlDate">تاریخ دلخواه</label>
                        <input class="mr-input mr-num" id="wlDate" name="preferred_date" placeholder="۱۴۰۴/۰۶/۲۵">
                    </div>
                    <div class="mr-field">
                        <label class="mr-label" for="wlFrom">از ساعت</label>
                        <input class="mr-input mr-num" id="wlFrom" name="preferred_time_from" placeholder="10:00">
                    </div>
                    <div class="mr-field">
                        <label class="mr-label" for="wlTo">تا ساعت</label>
                        <input class="mr-input mr-num" id="wlTo" name="preferred_time_to" placeholder="14:00">
                    </div>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="wlPriority">اولویت</label>
                    <select class="mr-select" id="wlPriority" name="priority">
                        <?php foreach ($priorities as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= $k === 'NORMAL' ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="wlNotes">توضیح</label>
                    <input class="mr-input" id="wlNotes" name="notes" maxlength="255">
                </div>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="addModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">افزودن</button>
            </div>
        </form>
    </div>
</div>

<div class="mr-modal" id="convertModal">
    <div class="mr-modal__panel">
        <form method="post" id="convertForm" action="<?= url('/admin/waitlist/0/convert') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">ثبت نوبت — <span id="cvName"></span></h2>
                <button class="mr-iconbtn" type="button" data-modal-close="convertModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="grid grid-cols-2 gap-3">
                    <div class="mr-field">
                        <label class="mr-label" for="cvDate">تاریخ</label>
                        <input class="mr-input mr-num" id="cvDate" name="date" required placeholder="۱۴۰۴/۰۶/۲۵">
                    </div>
                    <div class="mr-field">
                        <label class="mr-label" for="cvTime">ساعت</label>
                        <input class="mr-input mr-num" id="cvTime" name="time" required placeholder="10:30">
                    </div>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="cvService">خدمت</label>
                    <select class="mr-select" id="cvService" name="service_id" required>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="cvStaff">متخصص</label>
                    <select class="mr-select" id="cvStaff" name="staff_id">
                        <option value="">تخصیص خودکار</option>
                        <?php foreach ($staff as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="cvBranch">شعبه</label>
                    <select class="mr-select" id="cvBranch" name="branch_id" required>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="mr-help">قواعد موتور رزرو (ساعت کاری، مرخصی، تداخل و ظرفیت) هنگام ثبت اعمال می‌شود.</p>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="convertModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ثبت نوبت</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { openModal, get, debounce, escapeHtml } from '<?= asset('js/core.js') ?>';

const base = '<?= url('/admin/waitlist') ?>';

document.querySelectorAll('[data-open-add]').forEach((b) =>
    b.addEventListener('click', () => openModal('addModal')));

document.querySelectorAll('[data-convert]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('convertForm').action = base + '/' + btn.dataset.convert + '/convert';
        document.getElementById('cvName').textContent = btn.dataset.name;
        if (btn.dataset.service !== '0') { document.getElementById('cvService').value = btn.dataset.service; }
        document.getElementById('cvStaff').value = btn.dataset.staff !== '0' ? btn.dataset.staff : '';
        if (btn.dataset.branch !== '0') { document.getElementById('cvBranch').value = btn.dataset.branch; }
        document.getElementById('cvDate').value = btn.dataset.date || '';
        document.getElementById('cvTime').value = btn.dataset.time || '';
        openModal('convertModal');
    });
});

const searchInput = document.getElementById('wlCustomerSearch');
const results = document.getElementById('wlCustomerResults');
searchInput?.addEventListener('input', debounce(async () => {
    const term = searchInput.value.trim();
    document.getElementById('wlCustomerId').value = '';
    if (term.length < 2) { results.innerHTML = ''; return; }
    try {
        const res = await get('<?= url('/admin/customers/search') ?>', { q: term });
        const list = res.data ?? res ?? [];
        results.innerHTML = list.map((c) =>
            `<button type="button" class="mr-btn mr-btn--ghost mr-btn--sm" data-cid="${c.id}">${escapeHtml(c.first_name + ' ' + c.last_name)} — ${escapeHtml(c.mobile ?? '')}</button>`
        ).join(' ') || '<span class="text-muted">مشتری‌ای یافت نشد</span>';
        results.querySelectorAll('[data-cid]').forEach((b) => b.addEventListener('click', () => {
            document.getElementById('wlCustomerId').value = b.dataset.cid;
            searchInput.value = b.textContent.trim();
            results.innerHTML = '';
        }));
    } catch (e) {
        results.innerHTML = '<span class="text-danger">خطا در جستجو</span>';
    }
}, 300));
</script>
<?php View::endSection();
