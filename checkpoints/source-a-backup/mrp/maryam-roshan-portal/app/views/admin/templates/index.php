<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $templates @var array $channels @var array $statuses @var array $filters
 * @var array $summary @var int $campaignUse @var array $samples
 */

$channelPill = static fn (string $c): string => match ($c) {
    'SMS'   => 'confirmed',
    'EMAIL' => 'new',
    default => 'inactive',
};
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / Enterprise</div>
        <h1>قالب‌های پیام</h1>
        <p>متن پیامک و ایمیل سامانه — متغیرها با <span class="mr-num">{variable}</span> نوشته می‌شوند</p>
    </div>
    <?php if (can('marketing.manage')): ?>
        <button class="mr-btn mr-btn--primary" type="button" id="newTemplateBtn">قالب جدید</button>
    <?php endif; ?>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'قالب‌ها', 'icon' => '📝', 'tone' => 'primary',
        'value' => fa((int)($summary['total'] ?? 0)),
        'hint'  => fa((int)($summary['active_count'] ?? 0)) . ' مورد فعال',
    ]) ?>
    <?= component('kpi', ['label' => 'پیامکی', 'icon' => '💬', 'tone' => 'info', 'value' => fa((int)($summary['sms_count'] ?? 0))]) ?>
    <?= component('kpi', ['label' => 'ایمیلی', 'icon' => '✉️', 'tone' => 'info', 'value' => fa((int)($summary['email_count'] ?? 0))]) ?>
    <?= component('kpi', [
        'label' => 'استفاده در کمپین', 'icon' => '📣', 'tone' => 'success',
        'value' => fa($campaignUse), 'hint' => 'کمپین متصل به قالب',
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">فهرست قالب‌ها</h2>
        <span class="text-xs text-muted">متغیرهای نمونه: <?= e(implode('، ', array_slice(array_keys($samples), 0, 6))) ?> …</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/templates') ?>">
            <div class="mr-field">
                <label class="mr-label" for="channel">کانال</label>
                <select class="mr-select" id="channel" name="channel">
                    <option value="">همه</option>
                    <?php foreach ($channels as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['channel'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="status">وضعیت</label>
                <select class="mr-select" id="status" name="status">
                    <option value="">همه</option>
                    <?php foreach ($statuses as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="search">جستجو</label>
                <input class="mr-input" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="نام، شناسه یا متن قالب">
            </div>
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($templates === []): ?>
            <?= component('empty', ['icon' => '📝', 'title' => 'قالبی یافت نشد', 'text' => 'با این فیلترها قالبی ثبت نشده است.']) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr><th>قالب</th><th>کانال</th><th>متن</th><th>متغیرها</th><th>کمپین</th><th>وضعیت</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($templates as $t): ?>
                        <tr>
                            <td>
                                <strong><?= e($t['name']) ?></strong>
                                <div class="text-xs text-muted mr-num"><?= e($t['code']) ?></div>
                            </td>
                            <td><span class="bs <?= $channelPill((string)$t['channel']) ?>"><?= e($channels[$t['channel']] ?? $t['channel']) ?></span></td>
                            <td class="text-xs" style="max-width:320px">
                                <?php if ($t['subject'] !== null): ?>
                                    <div class="font-bold"><?= e($t['subject']) ?></div>
                                <?php endif; ?>
                                <div class="text-muted"><?= e(mb_substr((string)$t['body'], 0, 110)) ?><?= mb_strlen((string)$t['body']) > 110 ? '…' : '' ?></div>
                                <div class="text-muted"><?= fa((int)$t['length']) ?> نویسه</div>
                            </td>
                            <td class="text-xs">
                                <?php if ($t['placeholders'] === []): ?>
                                    <span class="text-muted">—</span>
                                <?php else: ?>
                                    <?php foreach ($t['placeholders'] as $ph): ?>
                                        <span class="mr-badge <?= array_key_exists($ph, $samples) ? 'mr-badge--info' : 'mr-badge--warning' ?> mr-num">{<?= e($ph) ?>}</span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="mr-num text-xs">
                                <?= fa((int)$t['campaign_count']) ?>
                                <div class="text-muted"><?= fa((int)$t['sent_total']) ?> ارسال</div>
                            </td>
                            <td><?= component('status_badge', ['status' => (string)$t['status']]) ?></td>
                            <td>
                                <div class="flex gap-2">
                                    <button class="mr-btn mr-btn--ghost mr-btn--sm" type="button"
                                            data-preview="<?= e($t['name']) ?>"
                                            data-subject="<?= e($t['subject'] ?? '') ?>"
                                            data-body="<?= e($t['preview']) ?>">پیش‌نمایش</button>
                                    <?php if (can('marketing.manage')): ?>
                                        <button class="mr-btn mr-btn--soft mr-btn--sm" type="button"
                                                data-edit="<?= (int)$t['id'] ?>"
                                                data-name="<?= e($t['name']) ?>"
                                                data-code="<?= e($t['code']) ?>"
                                                data-channel="<?= e($t['channel']) ?>"
                                                data-subject="<?= e($t['subject'] ?? '') ?>"
                                                data-body="<?= e($t['body']) ?>"
                                                data-status="<?= e($t['status']) ?>">ویرایش</button>
                                        <form method="post" action="<?= url('/admin/templates/' . (int)$t['id'] . '/toggle') ?>">
                                            <?= csrf_field() ?>
                                            <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">
                                                <?= $t['status'] === 'ACTIVE' ? 'غیرفعال' : 'فعال' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mr-modal" id="previewModal" hidden>
    <div class="mr-modal__panel">
        <div class="mr-card__head">
            <h2 class="mr-card__title">پیش‌نمایش — <span id="pvTitle"></span></h2>
            <button class="mr-iconbtn" type="button" data-modal-close="previewModal">✕</button>
        </div>
        <div class="mr-card__body">
            <p class="text-xs text-muted mb-2">متغیرها با مقادیر نمونه جایگزین شده‌اند.</p>
            <div class="mr-field">
                <label class="mr-label">موضوع</label>
                <div class="mr-input" id="pvSubject" style="min-height:2.4rem"></div>
            </div>
            <div class="mr-field mb-0">
                <label class="mr-label">متن</label>
                <div class="mr-input" id="pvBody" style="min-height:8rem; white-space:pre-wrap"></div>
            </div>
        </div>
        <div class="mr-card__foot flex justify-end">
            <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="previewModal">بستن</button>
        </div>
    </div>
</div>

<?php if (can('marketing.manage')): ?>
<div class="mr-modal" id="templateModal" hidden>
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/templates') ?>" id="templateForm">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title" id="tplModalTitle">قالب جدید</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="templateModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field" id="codeField">
                    <label class="mr-label" for="tplCode">شناسهٔ قالب</label>
                    <input class="mr-input mr-num" id="tplCode" name="code" maxlength="60" placeholder="APPOINTMENT_REMINDER">
                    <span class="mr-help">فقط حروف بزرگ انگلیسی، عدد و زیرخط؛ پس از ثبت تغییر نمی‌کند.</span>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="tplName">نام قالب</label>
                    <input class="mr-input" id="tplName" name="name" maxlength="120" required>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="tplChannel">کانال</label>
                    <select class="mr-select" id="tplChannel" name="channel">
                        <?php foreach ($channels as $k => $label): ?>
                            <option value="<?= e($k) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="tplSubject">موضوع (ایمیل)</label>
                    <input class="mr-input" id="tplSubject" name="subject" maxlength="180">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="tplBody">متن پیام</label>
                    <textarea class="mr-input" id="tplBody" name="body" rows="5" maxlength="4000" required></textarea>
                    <span class="mr-help">متغیرهای در دسترس: <?= e(implode('، ', array_map(static fn ($k) => '{' . $k . '}', array_keys($samples)))) ?></span>
                </div>
                <div class="mr-field mb-0">
                    <label class="mr-label" for="tplStatus">وضعیت</label>
                    <select class="mr-select" id="tplStatus" name="status">
                        <?php foreach ($statuses as $k => $label): ?>
                            <option value="<?= e($k) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" id="livePreview">پیش‌نمایش</button>
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="templateModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ذخیره</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { openModal, post } from '<?= asset('js/core.js') ?>';

function showPreview(title, subject, body) {
    document.getElementById('pvTitle').textContent   = title || '';
    document.getElementById('pvSubject').textContent = subject || '—';
    document.getElementById('pvBody').textContent    = body || '';
    openModal('previewModal');
}

document.querySelectorAll('[data-preview]').forEach((btn) => {
    btn.addEventListener('click', () => showPreview(btn.dataset.preview, btn.dataset.subject, btn.dataset.body));
});

const form = document.getElementById('templateForm');
if (form) {
    const create = '<?= url('/admin/templates') ?>';
    const codeField = document.getElementById('codeField');
    const code = document.getElementById('tplCode');

    document.getElementById('newTemplateBtn')?.addEventListener('click', () => {
        form.action = create;
        document.getElementById('tplModalTitle').textContent = 'قالب جدید';
        codeField.hidden = false;
        code.disabled = false;
        code.value = '';
        document.getElementById('tplName').value = '';
        document.getElementById('tplSubject').value = '';
        document.getElementById('tplBody').value = '';
        document.getElementById('tplChannel').value = 'SMS';
        document.getElementById('tplStatus').value = 'ACTIVE';
        openModal('templateModal');
    });

    document.querySelectorAll('[data-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            form.action = create + '/' + btn.dataset.edit + '/update';
            document.getElementById('tplModalTitle').textContent = 'ویرایش ' + btn.dataset.name;
            codeField.hidden = true;
            code.disabled = true;
            document.getElementById('tplName').value = btn.dataset.name ?? '';
            document.getElementById('tplSubject').value = btn.dataset.subject ?? '';
            document.getElementById('tplBody').value = btn.dataset.body ?? '';
            document.getElementById('tplChannel').value = btn.dataset.channel ?? 'SMS';
            document.getElementById('tplStatus').value = btn.dataset.status ?? 'ACTIVE';
            openModal('templateModal');
        });
    });

    document.getElementById('livePreview')?.addEventListener('click', async () => {
        try {
            const data = await post('<?= url('/admin/templates/preview') ?>', {
                body: document.getElementById('tplBody').value,
                subject: document.getElementById('tplSubject').value,
            });
            showPreview(document.getElementById('tplName').value, data.subject, data.body);
        } catch (e) {
            showPreview(document.getElementById('tplName').value, '', e.message);
        }
    });
}
</script>
<?php View::endSection();
