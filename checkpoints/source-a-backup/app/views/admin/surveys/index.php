<?php
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $surveys @var array $totals @var array $types @var int $activeSurveys */
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb">پنل مدیریت / CRM</div>
        <h1>نظرسنجی‌ها</h1>
        <p>نظرسنجی‌های پس از نوبت و پاسخ‌های واقعی مشتریان</p>
    </div>
    <?php if (can('customers.edit')): ?>
        <div class="flex gap-2">
            <button class="mr-btn mr-btn--primary" type="button" data-open-survey-modal>نظرسنجی جدید</button>
        </div>
    <?php endif; ?>
</div>

<section class="kg mb-4">
    <?= component('kpi', [
        'label' => 'نظرسنجی فعال', 'icon' => '📋', 'tone' => 'primary',
        'value' => fa($activeSurveys), 'hint' => 'از ' . fa(count($surveys)) . ' نظرسنجی',
    ]) ?>
    <?= component('kpi', [
        'label' => 'کل پاسخ‌ها', 'icon' => '✅', 'tone' => 'info',
        'value' => fa((int)$totals['responses']), 'hint' => fa((int)$totals['customers']) . ' مشتری پاسخ داده',
    ]) ?>
    <?= component('kpi', [
        'label' => 'میانگین امتیاز', 'icon' => '⭐', 'tone' => 'success',
        'value' => $totals['avg_score'] !== null ? fa(round((float)$totals['avg_score'], 2)) : '—',
        'hint' => $totals['avg_score'] !== null ? 'از پاسخ‌های ثبت‌شده' : 'هنوز پاسخی ثبت نشده',
    ]) ?>
</section>

<div class="mr-card">
    <div class="mr-card__head">
        <h2 class="mr-card__title">فهرست نظرسنجی‌ها</h2>
    </div>
    <div class="mr-card__body">
        <?php if ($surveys === []): ?>
            <?= component('empty', [
                'icon' => '📋', 'title' => 'هنوز نظرسنجی‌ای ساخته نشده است',
                'text' => 'یک نظرسنجی بسازید تا پس از هر نوبت نظر مشتری ثبت شود.',
            ]) ?>
        <?php else: ?>
            <div class="mr-table__wrap tr">
                <table class="mr-table dt">
                    <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>رویداد</th>
                        <th>سؤال</th>
                        <th>پاسخ</th>
                        <th>میانگین امتیاز</th>
                        <th>آخرین پاسخ</th>
                        <th>وضعیت</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($surveys as $s): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/admin/surveys/' . (int)$s['id']) ?>"><?= e($s['title']) ?></a>
                                <?php if (!empty($s['description'])): ?>
                                    <div class="text-xs text-muted"><?= e($s['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs"><?= e($s['trigger_event'] ?? '—') ?></td>
                            <td class="mr-num"><?= fa((int)$s['question_count']) ?></td>
                            <td class="mr-num"><?= fa((int)$s['response_count']) ?></td>
                            <td class="mr-num"><?= $s['avg_score'] !== null ? fa(round((float)$s['avg_score'], 2)) : '—' ?></td>
                            <td class="text-xs"><?= $s['last_response_at'] !== null ? jdate((string)$s['last_response_at'], 'Y/m/d H:i') : '—' ?></td>
                            <td><?= component('status_badge', ['status' => $s['status']]) ?></td>
                            <td class="mr-table__actions">
                                <a class="mr-btn mr-btn--soft mr-btn--sm" href="<?= url('/admin/surveys/' . (int)$s['id']) ?>">نتایج</a>
                                <?php if (can('customers.edit')): ?>
                                    <form method="post" action="<?= url('/admin/surveys/' . (int)$s['id'] . '/toggle') ?>">
                                        <?= csrf_field() ?>
                                        <button class="mr-btn mr-btn--ghost mr-btn--sm" type="submit">
                                            <?= $s['status'] === 'ACTIVE' ? 'غیرفعال' : 'فعال' ?>
                                        </button>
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

<?php if (can('customers.edit')): ?>
<div class="mr-modal" id="surveyModal">
    <div class="mr-modal__panel">
        <form method="post" action="<?= url('/admin/surveys') ?>">
            <?= csrf_field() ?>
            <div class="mr-card__head">
                <h2 class="mr-card__title">نظرسنجی جدید</h2>
                <button class="mr-iconbtn" type="button" data-modal-close="surveyModal">✕</button>
            </div>
            <div class="mr-card__body">
                <div class="mr-field">
                    <label class="mr-label" for="svTitle">عنوان</label>
                    <input class="mr-input" id="svTitle" name="title" maxlength="150" required
                           placeholder="مثلاً: رضایت از خدمات پس از نوبت">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="svDesc">توضیح</label>
                    <input class="mr-input" id="svDesc" name="description" maxlength="255">
                </div>
                <div class="mr-field">
                    <label class="mr-label" for="svTrigger">رویداد شروع‌کننده</label>
                    <input class="mr-input" id="svTrigger" name="trigger_event" maxlength="60"
                           placeholder="مثلاً: APPOINTMENT_COMPLETED">
                </div>

                <div id="svQuestions"></div>
                <button class="mr-btn mr-btn--soft mr-btn--sm" type="button" id="svAddQuestion">افزودن سؤال</button>
            </div>
            <div class="mr-card__foot flex gap-2 justify-end">
                <button class="mr-btn mr-btn--ghost" type="button" data-modal-close="surveyModal">انصراف</button>
                <button class="mr-btn mr-btn--primary" type="submit">ساخت نظرسنجی</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php View::endSection();

View::section('scripts'); ?>
<script type="module">
import { openModal } from '<?= asset('js/core.js') ?>';

const types = <?= json_encode($types, JSON_UNESCAPED_UNICODE) ?>;
const holder = document.getElementById('svQuestions');
let index = 0;

function addQuestion() {
    const i = index++;
    const wrap = document.createElement('div');
    wrap.className = 'mr-field';
    const opts = Object.entries(types).map(([k, v]) => `<option value="${k}">${v}</option>`).join('');
    wrap.innerHTML = `
        <label class="mr-label">سؤال ${i + 1}</label>
        <input class="mr-input mb-2" name="question[${i}]" maxlength="255" placeholder="متن سؤال">
        <select class="mr-select mb-2" name="question_type[${i}]" data-type>${opts}</select>
        <input class="mr-input" name="question_options[${i}]" data-options hidden placeholder="گزینه‌ها را با کاما جدا کنید">`;
    holder.appendChild(wrap);
    const sel = wrap.querySelector('[data-type]');
    const optInput = wrap.querySelector('[data-options]');
    sel.addEventListener('change', () => { optInput.hidden = sel.value !== 'CHOICE'; });
}

document.getElementById('svAddQuestion')?.addEventListener('click', addQuestion);
document.querySelectorAll('[data-open-survey-modal]').forEach((b) => b.addEventListener('click', () => {
    if (index === 0) { addQuestion(); }
    openModal('surveyModal');
}));
</script>
<?php View::endSection();
