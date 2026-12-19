<?php
use App\Core\Csrf;
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $inputs */
/** @var int $maxMb */
/** @var array $batches */
/** @var array $exts */
$csrf = Csrf::token();
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb"><a href="<?= url('/admin/settings') ?>">تنظیمات</a> / ورود اطلاعات اکسل</div>
        <h1>ورود اطلاعات قدیمی از اکسل/CSV</h1>
        <p>سه ورودی، استریم کامل (بدون بارگذاری کل فایل در حافظه)، جلوگیری از تکرار دو سطحی، قرنطینه ردیف‌های مبهم —
           هرگز مشتری یا تاریچه موجود حذف/بازنویسی نمی‌شود. سقف فایل: <?= fa($maxMb) ?> مگابایت</p>
    </div>
</div>

<div class="mr-card mb-3" id="li-step1">
    <div class="mr-card__body">
        <h3 class="mb-2">گام ۱ — انتخاب نوع ورودی و بارگذاری فایل</h3>
        <div class="li-types">
            <?php foreach ($inputs as $inp): ?>
                <label class="li-type">
                    <input type="radio" name="li-type" value="<?= e($inp['key']) ?>" <?= $inp['order'] === 1 ? 'checked' : '' ?>>
                    <div>
                        <strong><?= fa($inp['order']) ?>. <?= e($inp['label']) ?></strong>
                        <p><?= e($inp['description']) ?></p>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="li-upload mt-3">
            <input type="file" id="li-file" accept=".<?= implode(',.', $exts) ?>">
            <span class="text-muted text-xs">فرمت‌های مجاز: <?= implode('، ', array_map('strtoupper', $exts)) ?> — حداکثر <?= fa($maxMb) ?> مگابایت — پیش از شروع، پسوند و ساختار فایل بررسی می‌شود</span>
        </div>
        <div class="li-progressbox mt-2" id="li-upload-status" style="display:none"></div>
    </div>
</div>

<div class="mr-card mb-3" id="li-step2" style="display:none">
    <div class="mr-card__body">
        <h3 class="mb-2">گام ۲ — نقشه‌برداری ستون‌ها (پیش‌نمایش)</h3>
        <p class="text-muted text-xs" id="li-batch-info"></p>
        <div class="mr-table__wrap mt-2">
            <table class="mr-table" id="li-sample">
                <thead></thead><tbody></tbody>
            </table>
        </div>
        <div class="li-map mt-3" id="li-map"></div>
        <div class="mt-3">
            <button type="button" class="mr-btn mr-btn--primary" id="li-confirm">تأیید و رفتن به گام ۳</button>
        </div>
    </div>
</div>

<div class="mr-card mb-3" id="li-step3" style="display:none">
    <div class="mr-card__body">
        <h3 class="mb-2">گام ۳ — تأیید صریح و اجرا</h3>
        <div class="li-summary" id="li-summary"></div>
        <div class="mt-3" id="li-confirm-box">
            <label class="li-ack">
                <input type="checkbox" id="li-ack">
                تأیید می‌کنم محتوای پیش‌نمایش بررسی شده و ورود اطلاعات از همین فایل آغاز شود (امکان لغو تا پیش از اتمام هست؛
                رکوردهای تکراری و مبهم هرگز جایگزین داده موجود نمی‌شوند).
            </label>
            <button type="button" class="mr-btn mr-btn--primary mt-2" id="li-start" disabled>شروع ورود اطلاعات</button>
        </div>
        <div id="li-run" class="mt-3" style="display:none">
            <div class="wz-progress">
                <div class="wz-progress__bar"><div class="wz-progress__fill" id="li-fill" style="width:0%"></div></div>
                <div class="wz-progress__meta">
                    <span id="li-percent">۰٪</span>
                    <span id="li-counts" class="text-muted"></span>
                    <span id="li-status" class="mr-badge">—</span>
                </div>
            </div>
            <pre class="wz-log mt-2" id="li-log" dir="ltr">—</pre>
            <div class="mt-2" id="li-done-box" style="display:none">
                <a class="mr-btn" id="li-quarantine" style="display:none" href="#">دانلود فایل قرنطینه (jsonl)</a>
                <button type="button" class="mr-btn" id="li-again">ورود فایل جدید</button>
            </div>
        </div>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__body">
        <h3 class="mb-2">تاریخچه دسته‌ها</h3>
        <?php if ($batches === []): ?>
            <?= component('empty', ['icon' => '📥', 'title' => 'هنوز فایلی وارد نشده است', 'text' => 'نخستین دسته را از گام ۱ بسازید.']) ?>
        <?php else: ?>
            <div class="mr-table__wrap">
                <table class="mr-table">
                    <thead><tr>
                        <th>#</th><th>نوع</th><th>فایل</th><th>وضعیت</th>
                        <th>خوانده</th><th>واردشده</th><th>تکراری</th><th>نامعتبر</th><th>قرنطینه</th><th>تاریخ</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($batches as $b): ?>
                        <tr>
                            <td><?= fa($b['id']) ?></td>
                            <td class="text-xs"><?= e(\App\Services\Import\LegacyImportService::INPUTS[$b['input_type']]['label'] ?? $b['input_type']) ?></td>
                            <td class="text-xs" title="<?= e($b['original_filename']) ?>"><?= e(mb_substr($b['original_filename'], 0, 26)) ?>…<br><span dir="ltr" class="text-muted"><?= e($b['sha_short']) ?></span></td>
                            <td><span class="mr-badge li-st-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                            <td><?= fa($b['rows_read']) ?></td>
                            <td><?= fa($b['rows_imported']) ?></td>
                            <td><?= fa($b['rows_duplicate']) ?></td>
                            <td><?= fa($b['rows_invalid']) ?></td>
                            <td><?= fa($b['rows_quarantined']) ?></td>
                            <td class="text-xs" dir="ltr"><?= e(substr((string)$b['created_at'], 0, 16)) ?></td>
                            <td>
                                <?php if (in_array($b['status'], ['UPLOADED', 'RUNNING', 'PAUSED', 'FAILED'], true)): ?>
                                    <button type="button" class="mr-btn mr-btn--sm li-resume" data-id="<?= (int)$b['id'] ?>">ادامه</button>
                                <?php endif; ?>
                                <?php if (!empty($b['rows_quarantined'])): ?>
                                    <a class="mr-btn mr-btn--sm" href="<?= url('/admin/import/legacy/quarantine?batch_id=' . (int)$b['id']) ?>">قرنطینه</a>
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

<style>
.li-types { display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:10px; }
.li-type { display:flex; gap:10px; border:1px solid rgba(120,120,140,.25); border-radius:10px; padding:12px; cursor:pointer; align-items:flex-start; }
.li-type input { margin-top:4px; }
.li-type p { font-size:12px; color:#666; margin:4px 0 0; line-height:1.7; }
.li-type:has(input:checked) { border-color:#384381; background:rgba(56,67,129,.05); }
.li-upload { display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
.li-map { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:8px; }
.li-map label { font-size:12px; display:flex; flex-direction:column; gap:4px; }
.li-map select { font-size:12.5px; padding:6px 8px; border-radius:8px; border:1px solid rgba(120,120,140,.3); background:transparent; color:inherit; }
.li-map .req::after { content:' *'; color:#c83c3c; }
.li-ack { display:flex; gap:8px; font-size:12.5px; line-height:1.9; align-items:flex-start; }
.li-summary { font-size:13px; line-height:2.1; }
.mr-btn--sm { padding:3px 10px; font-size:11.5px; }
.li-st-COMPLETED { background:rgba(46,158,107,.2); color:#1c7a4f; }
.li-st-FAILED, .li-st-CANCELLED { background:rgba(200,60,60,.18); color:#a12c2c; }
.li-st-RUNNING { background:rgba(70,144,191,.2); color:#2b6a94; }
.wz-progress { display:flex; flex-direction:column; gap:8px; }
.wz-progress__bar { height:14px; background:rgba(120,120,140,.18); border-radius:999px; overflow:hidden; }
.wz-progress__fill { height:100%; background:linear-gradient(90deg,#384381,#4690BF); border-radius:999px; transition:width .4s ease; }
.wz-progress__meta { display:flex; gap:14px; align-items:center; font-size:13px; flex-wrap:wrap; }
.wz-log { background:#101418; color:#cfe3d0; border-radius:10px; padding:12px; max-height:200px; overflow:auto; font-size:12px; line-height:1.7; white-space:pre-wrap; }
</style>

<script>
(function () {
    const CSRF = <?= json_encode($csrf, JSON_UNESCAPED_UNICODE) ?>;
    const U = {
        upload: <?= json_encode(url('/admin/import/legacy/upload')) ?>,
        preview: <?= json_encode(url('/admin/import/legacy/preview')) ?>,
        confirm: <?= json_encode(url('/admin/import/legacy/confirm')) ?>,
        run: <?= json_encode(url('/admin/import/legacy/run')) ?>,
        status: <?= json_encode(url('/admin/import/legacy/status')) ?>,
        cancel: <?= json_encode(url('/admin/import/legacy/cancel')) ?>
    };
    const $ = id => document.getElementById(id);
    let batchId = null, previewData = null, running = false;
    const STATE_TEXT = { UPLOADED:'بارگذاری‌شده', AWAITING_CONFIRMATION:'در انتظار تأیید', RUNNING:'در حال ورود', PAUSED:'متوقف', COMPLETED:'تکمیل', FAILED:'ناموفق', CANCELLED:'لغوشده' };
    const faNum = n => String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
    const log = m => { const el = $('li-log'); el.textContent = (el.textContent === '—' ? '' : el.textContent + '\n') + m; el.scrollTop = el.scrollHeight; };

    async function post(url, data, isForm) {
        const opts = { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, 'Accept': 'application/json' } };
        if (isForm) { opts.body = data; }
        else {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(data || {});
        }
        const res = await fetch(url, opts);
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(body.message || 'خطای ناشناخته');
        return body;
    }

    /* ---------- گام ۱: بارگذاری ---------- */
    $('li-file').addEventListener('change', async () => {
        const f = $('li-file').files[0];
        if (!f) return;
        const type = document.querySelector('input[name="li-type"]:checked').value;
        const ext = (f.name.split('.').pop() || '').toLowerCase();
        const box = $('li-upload-status');
        box.style.display = '';
        if (!['xlsx', 'xlsm', 'csv'].includes(ext)) {
            box.textContent = 'پسوند مجاز نیست: ' + ext;
            box.style.color = '#a12c2c';
            return;
        }
        const maxBytes = <?= (int)round($maxMb * 1048576) ?>;
        if (f.size > maxBytes) {
            box.textContent = 'حجم فایل از سقف ' + faNum($maxMb) + ' مگابایت بیشتر است.';
            box.style.color = '#a12c2c';
            return;
        }
        box.textContent = 'در حال بررسی و بارگذاری امن…';
        box.style.color = '';
        const fd = new FormData();
        fd.append('input_type', type);
        fd.append('file', f);
        try {
            const body = await post(U.upload, fd, true);
            const up = body.data || {};
            applyPreview(up.preview);
            if (up.message) log(up.message);
        } catch (e) {
            box.textContent = e.message;
            box.style.color = '#a12c2c';
        }
    });

    function applyPreview(p) {
        previewData = p;
        batchId = p.batch.id;
        $('li-upload-status').style.display = 'none';
        $('li-step2').style.display = '';
        $('li-batch-info').textContent = 'دسته #' + faNum(p.batch.id) + ' — ' + p.batch.original_filename +
            ' — ' + faNum(p.total_rows) + ' ردیف داده — hash: ' + String(p.batch.file_sha256 || '').slice(0, 12);

        // جدول نمونه
        const thead = $('li-sample').querySelector('thead');
        const tbody = $('li-sample').querySelector('tbody');
        thead.innerHTML = '<tr>' + p.header.map((h, i) => '<th>' + escapeHtml(h || ('ستون ' + faNum(i + 1))) + '</th>').join('') + '</tr>';
        tbody.innerHTML = p.sample.map(row =>
            '<tr>' + p.header.map((_, i) => '<td class="text-xs">' + escapeHtml(row[i] ?? '') + '</td>').join('') + '</tr>'
        ).join('');

        // نقشه
        const map = $('li-map');
        map.innerHTML = '';
        Object.entries(p.fields).forEach(([key, def]) => {
            const label = document.createElement('label');
            if (def.required) label.className = 'req';
            label.textContent = def.label;
            const sel = document.createElement('select');
            sel.dataset.field = key;
            sel.innerHTML = '<option value="">— بدون ستون —</option>' +
                p.header.map((h, i) => '<option value="' + i + '">' + escapeHtml(h || ('ستون ' + faNum(i + 1))) + '</option>').join('');
            const auto = p.auto_map[key];
            if (auto !== undefined && auto !== null && auto !== '') sel.value = String(auto);
            label.appendChild(sel);
            map.appendChild(label);
        });

        // خلاصه تأیید
        $('li-summary').innerHTML =
            'فایل: <b>' + escapeHtml(p.batch.original_filename) + '</b> (' + faNum(p.batch.file_size) + ' بایت)<br>' +
            'نوع ورودی: <b>' + escapeHtml(p.batch.input_type) + '</b> — تعداد ردیف: <b>' + faNum(p.total_rows) + '</b><br>' +
            'سطح اول جلوگیری از تکرار: hash کل فایل؛ سطح دوم: کلید منطقی هر ردیف (موبایل/شماره فاکتور/…).';
        $('li-step3').style.display = '';
        $('li-ack').checked = false;
        $('li-start').disabled = true;
        $('li-run').style.display = 'none';
        $('li-done-box').style.display = 'none';
        $('li-confirm-box').style.display = '';
        $('li-step2').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    $('li-ack').addEventListener('change', () => { $('li-start').disabled = !$('li-ack').checked; });

    /* ---------- گام ۳: تأیید + اجرا ---------- */
    $('li-confirm').addEventListener('click', () => {
        document.querySelectorAll('#li-step3').forEach(el => el.scrollIntoView({ behavior: 'smooth' }));
    });

    $('li-start').addEventListener('click', async () => {
        if (running || !batchId) return;
        const mapping = {};
        document.querySelectorAll('#li-map select').forEach(sel => {
            if (sel.value !== '') mapping[sel.dataset.field] = sel.value;
        });
        try {
            await post(U.confirm, { batch_id: batchId, mapping });
        } catch (e) { alert(e.message); return; }
        running = true;
        $('li-confirm-box').style.display = 'none';
        $('li-run').style.display = '';
        log('تأیید ثبت شد؛ ورود اطلاعات آغاز شد.');
        await runLoop();
    });

    async function runLoop() {
        try {
            while (true) {
                const body = await post(U.run, { batch_id: batchId });
                const payload = body.data || {};
                const pr = payload.progress || {};
                $('li-fill').style.width = (pr.percent || 0) + '%';
                $('li-percent').textContent = faNum(pr.percent || 0) + '٪';
                $('li-status').textContent = STATE_TEXT[pr.status] || pr.status;
                $('li-counts').textContent = 'خوانده ' + faNum(pr.rows_read) + ' از ' + faNum(pr.total_rows) +
                    ' — واردشده ' + faNum(pr.counts && pr.counts.imported || 0) +
                    ' — تکراری ' + faNum(pr.counts && pr.counts.duplicate || 0) +
                    ' — نامعتبر ' + faNum(pr.counts && pr.counts.invalid || 0) +
                    ' — قرنطینه ' + faNum(pr.counts && pr.counts.quarantined || 0) +
                    ' — خطا ' + faNum(pr.counts && pr.counts.error || 0);
                if (payload.done) {
                    log('پایان ورود اطلاعات — وضعیت: ' + (STATE_TEXT[pr.status] || pr.status));
                    if (pr.error_summary) log('خطا: ' + pr.error_summary);
                    $('li-status').textContent = STATE_TEXT[pr.status] || pr.status;
                    $('li-done-box').style.display = '';
                    if ((pr.counts && pr.counts.quarantined || 0) > 0 || pr.rows_quarantined > 0) {
                        const a = $('li-quarantine');
                        a.style.display = '';
                        a.href = <?= json_encode(url('/admin/import/legacy/quarantine')) ?> + '?batch_id=' + batchId;
                    }
                    location.reload(); // به‌روزرسانی تاریخچه
                    return;
                }
                await new Promise(r => setTimeout(r, 200));
            }
        } catch (e) {
            log('توقف: ' + e.message);
            alert('اجرای ورود متوقف شد: ' + e.message);
        } finally {
            running = false;
        }
    }

    /* ادامه دسته‌های نیمه‌کاره از تاریخچه */
    document.querySelectorAll('.li-resume').forEach(btn => {
        btn.addEventListener('click', async () => {
            batchId = parseInt(btn.dataset.id, 10);
            try {
                const body = await post(U.preview, { batch_id: batchId }, false);
                // preview نیاز به GET است؛ از status استفاده می‌کنیم
            } catch (e) { /* fallthrough */ }
            // از status برای آگاهی از وضعیت
            try {
                const res = await fetch(U.status + '?batch_id=' + batchId, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                const st = await res.json();
                const b = st.data.batch;
                if (b.status === 'UPLOADED' || b.status === 'AWAITING_CONFIRMATION') {
                    // نیاز به preview + confirm دوباره
                    const pv = await fetch(U.preview + '?batch_id=' + batchId, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    const pvb = await pv.json();
                    if (pvb.data && pvb.data.preview) { applyPreview(pvb.data.preview); return; }
                }
                // RUNNING/PAUSED/FAILED → مستقیم ادامه
                $('li-step3').style.display = '';
                $('li-confirm-box').style.display = 'none';
                $('li-run').style.display = '';
                $('li-fill').style.width = (st.data.progress.percent || 0) + '%';
                $('li-percent').textContent = faNum(st.data.progress.percent || 0) + '٪';
                $('li-status').textContent = STATE_TEXT[b.status] || b.status;
                log('ادامه دسته #' + faNum(batchId) + ' از ردیف ' + faNum(st.data.progress.rows_read));
                running = true;
                await runLoop();
            } catch (e) { alert(e.message); }
        });
    });

    $('li-again').addEventListener('click', () => location.reload());

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
})();
</script>
