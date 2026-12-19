/* ---------------------------------------------------------------------------
 * تخته وضعیت زنده — client side (mockup vocabulary)
 *
 * The first snapshot is embedded in the page (#lbInitial) and drawn at once;
 * /admin/live/feed is then polled on a server-provided interval (no websockets:
 * this app runs on shared cPanel hosting) and the same renderer re-draws it,
 * so there is exactly one piece of markup to keep in sync.
 *
 * A failed request is non-destructive: the last known board stays on screen
 * and the indicator quietly says «اتصال برقرار نشد».
 * ------------------------------------------------------------------------- */
(function () {
    'use strict';

    var root = document.getElementById('liveBoard');
    if (!root) { return; }

    var feedUrl  = root.getAttribute('data-feed');
    var interval = Math.max(5, parseInt(root.getAttribute('data-interval'), 10) || 15) * 1000;

    var el = {
        indicator:  document.getElementById('lbIndicator'),
        stamp:      document.getElementById('lbStamp'),
        note:       document.getElementById('lbNote'),
        resources:  document.getElementById('lbResources'),
        staff:      document.getElementById('lbStaff'),
        alerts:     document.getElementById('lbAlerts'),
        alertCount: document.getElementById('lbAlertCount'),
        kpis:       document.getElementById('lbKpis')
    };

    var FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    function fa(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/[0-9]/g, function (d) { return FA[+d]; });
    }
    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }
    function has(v) { return v !== null && v !== undefined && v !== ''; }

    var baseMeta = document.querySelector('meta[name="base-url"]');
    var baseUrl  = (baseMeta ? baseMeta.getAttribute('content') : '/').replace(/\/+$/, '');
    function href(path) {
        if (!path) { return '#'; }
        return baseUrl + '/' + String(path).replace(/^\/+/, '');
    }

    var lastStates = {};

    /* ------------------------------------------------------------ pieces -- */

    var TYPE_ICON = { CHAIR: 'bi-arrow-down-up', ROOM: 'bi-door-closed', DEVICE: 'bi-cpu', OTHER: 'bi-box' };

    function emptyState(icon, title, text, action) {
        return '<div class="lb-empty"><i class="bi ' + icon + '"></i><strong>' + esc(title) + '</strong>' +
            (text ? '<span>' + esc(text) + '</span>' : '') +
            (action ? '<a class="link" href="' + esc(href(action[0])) + '">' + esc(action[1]) + ' <i class="bi bi-arrow-left"></i></a>' : '') +
            '</div>';
    }

    function kpi(icon, label, value, sub, tone) {
        return '<div class="kc ' + tone + '"><div class="kt"><div class="ki"><i class="bi ' + icon + '"></i></div></div>' +
            '<div><div class="kl">' + esc(label) + '</div><div class="kv mr-num">' + fa(value) + '</div>' +
            (sub ? '<div class="ks">' + esc(sub) + '</div>' : '') + '</div></div>';
    }

    function resourceCard(r) {
        var a = r.appointment;
        var overrun = r.state === 'BUSY' && a && a.is_overrun;
        var st   = r.state === 'BUSY' ? (overrun ? 'over' : 'busy') : (r.state === 'OFFLINE' ? 'off' : 'free');
        var pill = { free: 'completed', busy: 'confirmed', over: 'cancelled', off: 'inactive' }[st];
        var label = overrun ? 'فراتر از زمان' : (r.state === 'BUSY' ? 'اشغال' : r.state_label);

        var detail = '';
        if (r.state === 'BUSY' && a) {
            detail =
                '<div class="rc-staff"><span class="rc-sw" style="background:' + esc(a.staff_color || '#4690BF') + '"></span>' + esc(a.staff_name) + '</div>' +
                '<p class="rc-line">' + esc(a.customer_name) + (a.services ? ' · ' + esc(a.services) : '') + '</p>' +
                '<p class="rc-time">' + (overrun
                    ? '<b>' + fa(a.overrun_minutes) + ' دقیقه</b> بیش از زمان پیش‌بینی'
                    : 'از ' + fa(a.started_at) + ' · ' + fa(a.elapsed_minutes) + ' دقیقه · پایان ~' + fa(a.expected_end)) + '</p>';
        } else if (r.state === 'FREE') {
            detail = '<p class="rc-time">' + (has(r.free_minutes)
                ? 'آزاد از ' + fa(r.free_since) + ' (' + fa(r.free_minutes) + ' دقیقه)'
                : 'امروز کاری روی آن ثبت نشده') + '</p>' +
                '<a class="rc-act" href="' + esc(href('/admin/appointments/create')) + '"><i class="bi bi-plus"></i> رزرو</a>';
        } else {
            detail = '<p class="rc-time">در دسترس نیست</p>';
        }

        return '<div class="rc st-' + st + '" data-resource="' + r.id + '" data-state="' + esc(r.state) + '">' +
            '<i class="bi ' + (TYPE_ICON[r.type] || 'bi-box') + '"></i>' +
            '<h4>' + esc(r.name) + '</h4>' +
            '<p>' + esc(r.type_label) + (r.branch_name ? ' — ' + esc(r.branch_name) : '') + '</p>' +
            '<div style="margin-top:6px"><span class="bs ' + pill + '">' + esc(label) + '</span></div>' +
            detail +
        '</div>';
    }

    function staffCard(s) {
        var map = {
            WORKING:        ['confirmed', 'st-busy'],
            IDLE:           ['pending',   'st-idle'],
            NOT_CHECKED_IN: ['cancelled', 'st-over'],
            ON_LEAVE:       ['inactive',  'st-off'],
            OFF_SHIFT:      ['inactive',  'st-off']
        };
        var m = map[s.state] || ['inactive', 'st-off'];

        var line = '';
        if (s.state === 'WORKING' && s.current) {
            line = '<i class="bi bi-scissors"></i> ' + esc(s.current.services || 'خدمت') + ' برای ' + esc(s.current.customer_name) +
                   ' — ' + fa(s.current.elapsed_minutes) + ' دقیقه' +
                   (s.current.resource_name ? ' · ' + esc(s.current.resource_name) : '');
        } else if (s.state === 'IDLE') {
            line = '<i class="bi bi-cup-hot"></i> ' + fa(s.idle_minutes) + ' دقیقه بیکار (از ' + fa(s.idle_since) + ')' +
                   (s.next ? ' · بعدی ' + fa(s.next.time) + ' — ' + esc(s.next.customer_name) : ' · نوبت بعدی ندارد');
        } else if (s.state === 'NOT_CHECKED_IN') {
            line = '<i class="bi bi-exclamation-triangle"></i> شیفت از ' + fa(s.shift_start) + ' شروع شده؛ ورود ثبت نشده' +
                   (has(s.no_checkin_minutes) ? ' (' + fa(s.no_checkin_minutes) + ' دقیقه)' : '');
        } else if (s.state === 'ON_LEAVE') {
            line = '<i class="bi bi-calendar-x"></i> ' + esc(s.leave_type || 'مرخصی');
        } else {
            line = '<i class="bi bi-clock"></i> ' + (s.shift ? 'شیفت امروز: ' + fa(s.shift) : 'امروز شیفتی ندارد');
        }

        var initial = String(s.name || '').trim().charAt(0);
        return '<div class="pc ' + m[1] + '" data-staff="' + s.id + '">' +
            '<div class="pt2">' +
                '<div class="pav" style="background:linear-gradient(135deg,' + esc(s.color || '#384381') + ',var(--accent))">' + esc(initial) + '</div>' +
                '<div class="pi" style="flex:1;min-width:0"><h4>' + esc(s.name) + '</h4><p>' + esc(s.job_title || '') + '</p></div>' +
                '<span class="bs ' + m[0] + '">' + esc(s.state_label) + '</span>' +
            '</div>' +
            '<div class="pc-line">' + line + '</div>' +
            '<div class="ps">' +
                '<div class="si"><div class="sv mr-num">' + fa(s.done_today) + '</div><div class="sl">انجام‌شده</div></div>' +
                '<div class="si"><div class="sv mr-num">' + fa(s.total_today) + '</div><div class="sl">نوبت امروز</div></div>' +
                '<div class="si"><div class="sv mr-num">' + (s.check_in ? fa(s.check_in) : '—') + '</div><div class="sl">ورود</div></div>' +
            '</div>' +
        '</div>';
    }

    var ALERT_STYLE = {
        CHAIR_FREED: ['success', 'bi-check-circle'],
        OVERRUN:     ['danger',  'bi-stopwatch'],
        NO_CHECKIN:  ['danger',  'bi-person-x'],
        WAITING:     ['warning', 'bi-hourglass-split'],
        STAFF_IDLE:  ['warning', 'bi-cup-hot']
    };

    function alertRow(a) {
        var s = ALERT_STYLE[a.type] || ['info', 'bi-info-circle'];
        return '<a class="ai" href="' + esc(href(a.link)) + '">' +
            '<div class="aic ' + s[0] + '"><i class="bi ' + s[1] + '"></i></div>' +
            '<div class="aic2"><div class="ait">' + esc(a.title) + '</div><div class="atm">' + esc(a.detail) + '</div></div>' +
        '</a>';
    }

    /* ------------------------------------------------------------ render -- */

    function render(board) {
        var k = board.kpis || {};
        if (el.kpis) {
            el.kpis.innerHTML =
                kpi('bi-check-circle', 'صندلی آزاد', k.chairs_free, 'از ' + fa(k.chairs_total) + ' منبع', 's') +
                kpi('bi-people-fill', 'اشغال', k.chairs_busy, fa(k.chairs_offline) + ' مورد خارج از سرویس', '') +
                kpi('bi-percent', 'نرخ اشغال امروز', fa(k.occupancy) + '٪', 'بر اساس ظرفیت منابع فعال', 'a') +
                kpi('bi-scissors', 'پرسنل در حال کار', k.staff_working, fa(k.staff_idle) + ' نفر بیکار', '') +
                kpi('bi-cup-hot', 'پرسنل بیکار', k.staff_idle, fa(k.staff_absent) + ' نفر حاضر نشده', 'w') +
                kpi('bi-stopwatch', 'فراتر از زمان', k.overrun_count, 'نوبت در حال انجام', 'd');
        }
        if (el.resources) {
            el.resources.innerHTML = board.resources.length
                ? board.resources.map(resourceCard).join('')
                : emptyState('bi-diagram-3', 'هنوز صندلی یا اتاقی ثبت نشده است',
                    'برای دیدن وضعیت زنده، ابتدا صندلی‌ها و اتاق‌های سالن را تعریف کنید.', ['/admin/resources', 'افزودن منبع']);
        }
        if (el.staff) {
            el.staff.innerHTML = board.staff.length
                ? board.staff.map(staffCard).join('')
                : emptyState('bi-people', 'پرسنلی برای امروز ثبت نشده است', '', ['/admin/staff', 'پرسنل']);
        }
        if (el.alerts) {
            el.alerts.innerHTML = board.alerts.length
                ? board.alerts.map(alertRow).join('')
                : emptyState('bi-emoji-smile', 'همه چیز مرتب است', 'در این لحظه موردی نیاز به رسیدگی ندارد.');
        }
        if (el.alertCount) {
            el.alertCount.textContent = fa(board.alerts.length);
            el.alertCount.hidden = board.alerts.length === 0;
        }
    }

    /* -------------------------------------------------------- transitions -- */

    function announceFreed(board, silent) {
        board.resources.forEach(function (r) {
            var previous = lastStates[r.id];
            if (!silent && previous === 'BUSY' && r.state === 'FREE') {
                toast(r.type_label + ' «' + r.name + '» آزاد شد');
                var node = el.resources && el.resources.querySelector('[data-resource="' + r.id + '"]');
                if (node) { node.classList.add('is-flash'); }
            }
            lastStates[r.id] = r.state;
        });
    }

    function toast(message) {
        var host = document.querySelector('.mr-toasts');
        if (!host) {
            host = document.createElement('div');
            host.className = 'mr-toasts';
            document.body.appendChild(host);
        }
        var node = document.createElement('div');
        node.className = 'mr-toast mr-toast--success';
        node.setAttribute('role', 'status');
        node.textContent = message;
        host.appendChild(node);
        window.setTimeout(function () { node.remove(); }, 8000);
    }

    /* -------------------------------------------------------------- poll -- */

    function setIndicator(state, stamp) {
        if (!el.indicator) { return; }
        el.indicator.classList.remove('is-stale', 'is-syncing');
        if (state === 'stale')   { el.indicator.classList.add('is-stale'); }
        if (state === 'syncing') { el.indicator.classList.add('is-syncing'); }
        if (stamp && el.stamp)   { el.stamp.textContent = fa(stamp); }
        if (el.note) {
            el.note.textContent = state === 'stale' ? 'اتصال برقرار نشد — آخرین وضعیت نمایش داده می‌شود' : '';
        }
    }

    function poll() {
        setIndicator('syncing');
        fetch(feedUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'no-store'
        })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.json();
            })
            .then(function (payload) {
                if (!payload || !payload.success || !payload.data) { throw new Error('bad payload'); }
                var board = payload.data;
                render(board);
                announceFreed(board, false);
                setIndicator('ok', board.generated_at_fa);
            })
            .catch(function () { setIndicator('stale'); });
    }

    // First paint from the embedded snapshot.
    var seed = document.getElementById('lbInitial');
    if (seed) {
        try {
            var initial = JSON.parse(seed.textContent || '{}');
            if (initial && initial.resources) {
                render(initial);
                announceFreed(initial, true);
            }
        } catch (e) { /* the first poll will draw the board */ }
    }

    window.setInterval(function () { if (!document.hidden) { poll(); } }, interval);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { poll(); }
    });
}());
