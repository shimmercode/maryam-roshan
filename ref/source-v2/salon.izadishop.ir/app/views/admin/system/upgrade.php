<?php
use App\Core\Csrf;
use App\Core\View;

View::extend('admin');
View::section('content');

/** @var array $stages */
/** @var array $state */
$csrf = Csrf::token();
?>
<div class="mr-page-head">
    <div>
        <div class="mr-breadcrumb"><a href="<?= url('/admin/settings') ?>">تنظیمات</a> / جادوگر ارتقا</div>
        <h1>جادوگر ارتقا</h1>
        <p>۱۴ مرحله: بررسی نسخه، پیش‌شرط‌ها، پشتیبان، مهاجرت‌های ترتیبی، یکپارچگی و ثبت نسخه — با ازسرگیری پس از رفرش</p>
    </div>
    <div class="mr-wiz-actions">
        <button type="button" class="mr-btn mr-btn--primary" id="wz-start">شروع ارتقا</button>
        <button type="button" class="mr-btn" id="wz-retry" style="display:none">تلاش مجدد</button>
        <button type="button" class="mr-btn" id="wz-reset" style="display:none">شروع دوباره</button>
    </div>
</div>

<div class="mr-card mb-3">
    <div class="mr-card__body">
        <div class="wz-progress">
            <div class="wz-progress__bar"><div class="wz-progress__fill" id="wz-fill" style="width:0%"></div></div>
            <div class="wz-progress__meta">
                <span id="wz-percent">۰٪</span>
                <span id="wz-current" class="text-muted">آماده است</span>
                <span id="wz-status" class="mr-badge">IDLE</span>
            </div>
        </div>
        <div class="wz-stages" id="wz-stages">
            <?php foreach ($stages as $i => $s): ?>
                <div class="wz-stage" data-idx="<?= (int)$i ?>" id="wz-stage-<?= (int)$i ?>">
                    <span class="wz-stage__num"><?= fa($i + 1) ?></span>
                    <span class="wz-stage__label"><?= e($s['label']) ?></span>
                    <span class="wz-stage__state">—</span>
                    <div class="wz-stage__detail"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="mr-card">
    <div class="mr-card__body">
        <h3 class="mb-2">رویدادنگار</h3>
        <pre class="wz-log" id="wz-log" dir="ltr">—</pre>
        <div id="wz-report" class="mt-3"></div>
    </div>
</div>

<style>
.wz-progress { display:flex; flex-direction:column; gap:8px; }
.wz-progress__bar { height:14px; background:rgba(120,120,140,.18); border-radius:999px; overflow:hidden; }
.wz-progress__fill { height:100%; background:linear-gradient(90deg,#384381,#4690BF); border-radius:999px; transition:width .4s ease; }
.wz-progress__meta { display:flex; gap:14px; align-items:center; font-size:13px; }
.wz-stages { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:8px; margin-top:14px; }
.wz-stage { border:1px solid rgba(120,120,140,.2); border-radius:10px; padding:8px 10px; font-size:12.5px; display:grid; grid-template-columns:auto 1fr auto; gap:4px 8px; align-items:center; }
.wz-stage__num { font-weight:700; color:#384381; }
.wz-stage__state { font-size:11px; padding:2px 8px; border-radius:999px; background:rgba(120,120,140,.15); }
.wz-stage__detail { grid-column:1/-1; color:#666; font-size:11.5px; direction:rtl; }
.wz-stage.is-ok { border-color:rgba(46,158,107,.55); background:rgba(46,158,107,.06); }
.wz-stage.is-ok .wz-stage__state { background:rgba(46,158,107,.2); color:#1c7a4f; }
.wz-stage.is-fail { border-color:rgba(200,60,60,.55); background:rgba(200,60,60,.06); }
.wz-stage.is-fail .wz-stage__state { background:rgba(200,60,60,.18); color:#a12c2c; }
.wz-stage.is-running { border-color:rgba(70,144,191,.7); background:rgba(70,144,191,.08); }
.wz-stage.is-running .wz-stage__state { background:rgba(70,144,191,.2); color:#2b6a94; }
.wz-log { background:#101418; color:#cfe3d0; border-radius:10px; padding:12px; max-height:260px; overflow:auto; font-size:12px; line-height:1.7; white-space:pre-wrap; }
.mr-wiz-actions { display:flex; gap:8px; flex-wrap:wrap; }
</style>

<script>
(function () {
    const CSRF = <?= json_encode($csrf, JSON_UNESCAPED_UNICODE) ?>;
    const STATE_URL = <?= json_encode(url('/admin/system/upgrade/state'), JSON_UNESCAPED_UNICODE) ?>;
    const RUN_URL = <?= json_encode(url('/admin/system/upgrade/run'), JSON_UNESCAPED_UNICODE) ?>;
    const RETRY_URL = <?= json_encode(url('/admin/system/upgrade/retry'), JSON_UNESCAPED_UNICODE) ?>;
    const RESET_URL = <?= json_encode(url('/admin/system/upgrade/reset'), JSON_UNESCAPED_UNICODE) ?>;

    const $ = (id) => document.getElementById(id);
    let busy = false;

    const STATE_TEXT = { PENDING:'در انتظار', RUNNING:'در حال اجرا', OK:'موفق', FAILED:'ناموفق', IDLE:'آماده', COMPLETED:'تکمیل' };

    function faNum(n) { return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]); }

    function render(state) {
        if (!state) return;
        $('wz-fill').style.width = (state.percent || 0) + '%';
        $('wz-percent').textContent = faNum(state.percent || 0) + '٪';
        $('wz-status').textContent = state.status;
        const current = state.stages && state.stages[state.current_stage];
        $('wz-current').textContent = current && state.status === 'RUNNING'
            ? 'مرحله جاری: ' + current.label
            : (state.status === 'COMPLETED' ? 'ارتقا با موفقیت تمام شد'
              : state.status === 'FAILED' ? 'متوقف روی مرحله: ' + (state.failed_stage || '')
              : 'آماده است');

        (state.stages || []).forEach((st, i) => {
            const el = document.getElementById('wz-stage-' + i);
            if (!el) return;
            el.className = 'wz-stage' + (st.status === 'OK' ? ' is-ok' : st.status === 'FAILED' ? ' is-fail' : st.status === 'RUNNING' ? ' is-running' : '');
            el.querySelector('.wz-stage__state').textContent = STATE_TEXT[st.status] || st.status;
            el.querySelector('.wz-stage__detail').textContent = st.detail || '';
        });

        const log = (state.events || []).slice(-60)
            .map(e => '[' + e.ts.slice(11, 19) + '] ' + e.level.toUpperCase() + ' ' + e.stage + ' — ' + e.message)
            .join('\n');
        $('wz-log').textContent = log || '—';

        $('wz-retry').style.display = state.status === 'FAILED' ? '' : 'none';
        $('wz-reset').style.display = (state.status === 'COMPLETED' || state.status === 'FAILED') ? '' : 'none';
        $('wz-start').style.display = (state.status === 'COMPLETED' || state.status === 'FAILED') ? 'none' : '';
        $('wz-start').textContent = (state.status === 'IDLE' || state.current_stage < 0) ? 'شروع ارتقا' : 'ادامه';

        const rep = $('wz-report');
        if (state.status === 'COMPLETED' && state.final_report) {
            const r = state.final_report;
            rep.innerHTML = '<div class="mr-card"><div class="mr-card__body">' +
                '<h3>گزارش نهایی</h3>' +
                '<ul style="font-size:13px;line-height:2">' +
                '<li>نسخه هدف: ' + faNum(r.target_version) + '</li>' +
                '<li>مراحل موفق: ' + faNum(r.stages_ok + '/' + r.stages_total) + '</li>' +
                '<li>پشتیبان: ' + (r.backup_file ? '<code dir="ltr">storage/backups/' + r.backup_file + '</code>' : '—') + '</li>' +
                '<li>مهاجرت‌های این اجرا: ' + (r.migrations_applied && r.migrations_applied.length ? faNum(r.migrations_applied.length) + ' مورد' : 'بدون مورد جدید') + '</li>' +
                '<li>نسخه ثبت‌شده: ' + faNum(r.version_recorded || '—') + '</li>' +
                '<li>بازگردانی: ' + (r.rollback && r.rollback.backup ? 'اجرای <code dir="ltr">' + r.rollback.backup + '</code> از طریق phpMyAdmin؛ راهنمای کامل در <code>MaryamRoshan-cPanel-Deployment-Guide.md</code>' : '—') + '</li>' +
                '</ul></div></div>';
        } else if (rep) {
            rep.innerHTML = '';
        }
    }

    async function post(url) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-Token': CSRF, 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(body.message || body.error || 'خطای ناشناخته');
        return body;
    }

    async function loop() {
        if (busy) return;
        busy = true;
        $('wz-start').disabled = true;
        try {
            while (true) {
                const body = await post(RUN_URL);
                const payload = body.data || {};
                const st = payload.state;
                render(st);
                if (payload.done || !st || st.status === 'COMPLETED' || st.status === 'FAILED') break;
                await new Promise(r => setTimeout(r, 250));
            }
        } catch (e) {
            alert('اجرای جادوگر متوقف شد: ' + e.message);
            await refresh();
        } finally {
            busy = false;
            $('wz-start').disabled = false;
        }
    }

    async function refresh() {
        try {
            const res = await fetch(STATE_URL, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            const body = await res.json();
            render(body.data && body.data.state);
        } catch (e) { /* ignore */ }
    }

    $('wz-start').addEventListener('click', loop);
    $('wz-retry').addEventListener('click', async () => {
        try { await post(RETRY_URL); await loop(); } catch (e) { alert(e.message); }
    });
    $('wz-reset').addEventListener('click', async () => {
        if (!confirm('اجرای قبلی بایگانی می‌شود و از ابتدا آغاز می‌شود. ادامه می‌دهید؟')) return;
        try { await post(RESET_URL); await refresh(); } catch (e) { alert(e.message); }
    });

    refresh();
})();
</script>
