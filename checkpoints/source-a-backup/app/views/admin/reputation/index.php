<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/**
 * @var array $reviews @var array $replies @var array $overall @var array $perStaff
 * @var array $distribution @var array $statuses @var array $filters @var array $staff
 * @var int $page @var int $lastPage @var int $total @var array $query
 */

$stars = static function (int $rating): string {
    return str_repeat('★', max(0, min(5, $rating))) . str_repeat('☆', max(0, 5 - $rating));
};
$statusPill = static fn (string $s): string => match ($s) {
    'APPROVED' => 'completed',
    'REJECTED' => 'danger',
    default    => 'pending',
};
$total5 = 0;
foreach ($distribution as $d) {
    $total5 += (int)$d['n'];
}
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / CRM</div>
        <h1>نظرات و امتیازها</h1>
        <p>همه نظرات ثبت‌شده مشتریان، به تفکیک خدمت و متخصص</p>
    </div>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'میانگین امتیاز', 'icon' => '⭐', 'tone' => 'success',
        'value' => ($overall['avg_rating'] ?? null) !== null ? fa(round((float)$overall['avg_rating'], 2)) : '—',
        'hint' => 'از ۵',
    ]) ?>
    <?= component('kpi', [
        'label' => 'کل نظرات', 'icon' => '💬', 'tone' => 'primary',
        'value' => fa((int)($overall['total'] ?? 0)),
        'hint' => fa((int)($overall['published'] ?? 0)) . ' نظر منتشر شده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'نظر مثبت (۴ و ۵)', 'icon' => '👍', 'tone' => 'success',
        'value' => fa((int)($overall['positives'] ?? 0)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'نظر منفی (۱ و ۲)', 'icon' => '👎', 'tone' => 'danger',
        'value' => fa((int)($overall['negatives'] ?? 0)),
    ]) ?>
    <?= component('kpi', [
        'label' => 'در انتظار بررسی', 'icon' => '⏳', 'tone' => 'warning',
        'value' => fa((int)($overall['pending'] ?? 0)),
    ]) ?>
</section>

<div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
    <div class="mr-card">
        <div class="mr-card__head"><h2 class="mr-card__title">توزیع امتیازها</h2></div>
        <div class="mr-card__body">
            <?php if ($distribution === []): ?>
                <?= component('empty', ['icon' => '⭐', 'title' => 'هنوز امتیازی ثبت نشده است']) ?>
            <?php else: ?>
                <div class="mr-table__wrap tr">
                    <table class="mr-table dt">
                        <thead><tr><th>امتیاز</th><th>تعداد</th><th>سهم</th></tr></thead>
                        <tbody>
                        <?php foreach ($distribution as $d): $share = $total5 > 0 ? (int)$d['n'] / $total5 * 100 : 0; ?>
                            <tr>
                                <td><span dir="ltr"><?= $stars((int)$d['rating']) ?></span> <span class="mr-num"><?= fa((int)$d['rating']) ?></span></td>
                                <td class="mr-num"><?= fa((int)$d['n']) ?></td>
                                <td class="mr-num"><?= fa(round($share, 1)) ?>٪</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mr-card">
        <div class="mr-card__head"><h2 class="mr-card__title">میانگین امتیاز هر متخصص</h2></div>
        <div class="mr-card__body">
            <?php if ($perStaff === []): ?>
                <?= component('empty', ['icon' => '✂️', 'title' => 'هنوز نظری برای متخصصی ثبت نشده است']) ?>
            <?php else: ?>
                <div class="mr-table__wrap tr">
                    <table class="mr-table dt">
                        <thead><tr><th>متخصص</th><th>تعداد نظر</th><th>میانگین</th><th>منفی</th></tr></thead>
                        <tbody>
                        <?php foreach ($perStaff as $s): ?>
                            <tr>
                                <td>
                                    <span class="lb-swatch" style="background:<?= e($s['color']) ?>"></span>
                                    <a href="<?= url('/admin/staff/' . (int)$s['id']) ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a>
                                    <div class="text-xs text-muted"><?= e($s['job_title'] ?? '') ?></div>
                                </td>
                                <td class="mr-num"><?= fa((int)$s['reviews']) ?></td>
                                <td class="mr-num"><?= fa(round((float)$s['avg_rating'], 2)) ?></td>
                                <td class="mr-num <?= (int)$s['negatives'] > 0 ? 'text-danger' : '' ?>"><?= fa((int)$s['negatives']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">نظرات</h2>
        <span class="text-xs text-muted"><?= fa($total) ?> مورد</span>
    </div>
    <div class="mr-card__body">
        <form class="mr-filterbar" method="get" action="<?= url('/admin/reputation') ?>">
            <div class="mr-field">
                <label class="mr-label" for="rating">امتیاز</label>
                <select class="mr-select" id="rating" name="rating">
                    <option value="">همه</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>" <?= (int)($filters['rating'] ?? 0) === $i ? 'selected' : '' ?>><?= fa($i) ?> ستاره</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="mr-field">
                <label class="mr-label" for="staff_id">متخصص</label>
                <select class="mr-select" id="staff_id" name="staff_id">
                    <option value="">همه</option>
                    <?php foreach ($staff as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (int)($filters['staff_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['first_name'] . ' ' . $s['last_name']) ?>
                        </option>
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
            <div class="flex items-end"><button class="mr-btn mr-btn--soft" type="submit">اعمال</button></div>
        </form>

        <?php if ($reviews === []): ?>
            <?= component('empty', [
                'icon' => '💬', 'title' => 'نظری یافت نشد',
                'text' => 'با این فیلترها نظری ثبت نشده است.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>امتیاز</th>
                        <th>نظر</th>
                        <th>مشتری</th>
                        <th>خدمت / متخصص</th>
                        <th>تاریخ</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td class="mr-num" title="<?= fa((int)$r['rating']) ?> از ۵"><span dir="ltr"><?= $stars((int)$r['rating']) ?></span></td>
                            <td style="max-width:340px">
                                <?php if (!empty($r['title'])): ?><strong><?= e($r['title']) ?></strong><br><?php endif; ?>
                                <span class="text-xs"><?= e((string)($r['comment'] ?? '—')) ?></span>
                                <?php foreach ($replies[(int)$r['id']] ?? [] as $rep): ?>
                                    <div class="text-xs text-muted mt-2" style="border-inline-start:2px solid var(--mr-line);padding-inline-start:8px">
                                        <strong>پاسخ سالن<?= $rep['author'] !== null ? ' — ' . e($rep['author']) : '' ?>:</strong>
                                        <?= e((string)$rep['reply']) ?>
                                        <span class="text-muted">(<?= jdate((string)$rep['created_at'], 'Y/m/d') ?>)</span>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-xs">
                                <?php if ($r['customer_id'] !== null): ?>
                                    <a href="<?= url('/admin/customers/' . (int)$r['customer_id']) ?>"><?= e($r['customer_name']) ?></a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td class="text-xs">
                                <?= e($r['service_name'] ?? '—') ?>
                                <div class="text-muted">
                                    <?= e($r['staff_name'] ?? 'بدون متخصص') ?>
                                    <?= $r['branch_name'] !== null ? ' · ' . e($r['branch_name']) : '' ?>
                                </div>
                            </td>
                            <td class="text-xs"><?= jdate((string)$r['created_at'], 'Y/m/d') ?></td>
                            <td>
                                <span class="bs <?= $statusPill((string)$r['status']) ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span>
                                <?php if ((int)$r['is_public'] === 1): ?>
                                    <div class="text-xs text-muted">روی سایت</div>
                                <?php endif; ?>
                            </td>
                            <td class="mr-table__actions">
                                <?php if (can('reviews.manage')): ?>
                                    <button class="mr-btn mr-btn--soft mr-btn--sm" type="button"
                                            data-reply="<?= (int)$r['id'] ?>">پاسخ</button>
                                    <form method="post" action="<?= url('/admin/reputation/' . (int)$r['id'] . '/status') ?>">
                                        <?= csrf_field() ?>
                                        <?php if ($r['status'] === 'APPROVED' && (int)$r['is_public'] === 1): ?>
                                            <input type="hidden" name="action" value="hide">
                                            <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">پنهان</button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="publish">
                                            <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">انتشار</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= component('pagination', ['page' => $page, 'lastPage' => $lastPage, 'query' => $query]) ?>
        <?php endif; ?>
    </div>
</div>

<?php if (can('reviews.manage')): ?>
<div class="mr-modal" id="replyModal">
    <div class="mr-modal__panel">
        <form method="post" id="replyForm" action="<?= url('/admin/reputation/0/reply') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">پاسخ به نظر</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="replyModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field mb-0">
                    <label class="mr-label" for="replyText">متن پاسخ</label>
                    <textarea class="mr-input" id="replyText" name="reply" rows="4" maxlength="1000" required
                              placeholder="پاسخ سالن به این نظر..."></textarea>
                </div>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="replyModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ثبت پاسخ</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';
const base = '<?= url('/admin/reputation') ?>';
document.querySelectorAll('[data-reply]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('replyForm').action = base + '/' + btn.dataset.reply + '/reply';
        openModal('replyModal');
    });
});
</script>
<?php View::endSection();
