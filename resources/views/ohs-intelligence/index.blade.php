<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>OHS Intelligence Center</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102d36">
    <style>
        :root {
            --bg: #f0f4f5; --panel: #fff; --ink: #172f37; --muted: #60767d; --line: #dce6e8;
            --teal: #087d70; --tealbg: #e3f3ef; --amber: #9a580a; --amberbg: #fff2db;
            --red: #b53339; --redbg: #fdebed; --nav: #102d36; --shadow: 0 2px 12px #122f3608; --r: 15px;
        }
        body.dark {
            --bg: #0d1c24; --panel: #142b35; --ink: #e4f0f2; --muted: #a5bfc5; --line: #2d4852;
            --teal: #79dbbf; --tealbg: #1c473f; --amber: #ffcd8a; --amberbg: #493822;
            --red: #ffb2b3; --redbg: #502e34; --nav: #0c232d;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.48 system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: var(--bg); color: var(--ink); }
        .shell { max-width: 1320px; margin: 0 auto; padding: 0 24px; }
        button, select, input { font: inherit; }
        button:focus-visible, select:focus-visible, input:focus-visible { outline: 3px solid #41b8a7; }

        header.top { background: var(--nav); color: #fff; border-bottom: 3px solid #42baa4; }
        header.top .shell { display: flex; align-items: center; justify-content: space-between; padding: 14px 24px; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand .mark { width: 44px; height: 44px; border-radius: 13px; background: linear-gradient(135deg, #0c2b33, #1c5248); display: flex; align-items: center; justify-content: center; flex: none; }
        .brand h1 { margin: 0; font-size: 21px; }
        .brand .sub { font-size: 12px; opacity: .75; }
        .tools { display: flex; gap: 8px; align-items: center; }
        .tools button { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.25); color: #fff; border-radius: 9px; padding: 8px 14px; cursor: pointer; }
        .tools button:hover { border-color: #42baa4; }
        .tools .iconbtn { padding: 8px 11px; font-size: 16px; }

        .topmeta { background: var(--nav); color: #cfe3e6; }
        .topmeta .shell { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; padding: 0 24px 10px; font-size: 12px; }
        .tag { background: rgba(255,255,255,.1); border-radius: 20px; padding: 3px 12px; }

        nav.navigation { position: sticky; top: 0; z-index: 20; background: var(--bg); padding: 14px 0; border-bottom: 1px solid var(--line); }
        .switch { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid var(--line); border-radius: 13px; overflow: hidden; background: var(--panel); box-shadow: var(--shadow); max-width: 640px; margin: 0 auto 12px; }
        .switch button { border: 0; background: transparent; padding: 12px; cursor: pointer; color: var(--ink); text-align: center; }
        .switch button b { display: block; font-size: 14px; }
        .switch button span { display: block; font-size: 11px; color: var(--muted); }
        .switch button.active { background: var(--nav); color: #fff; }
        .switch button.active span { color: #cfe3e6; }

        .panel { background: var(--panel); border: 1px solid var(--line); border-radius: var(--r); box-shadow: var(--shadow); padding: 16px; }
        .snapshotbar { max-width: 900px; margin: 0 auto; }
        .snapshotbar h3 { margin: 0 0 2px; font-size: 14px; }
        .snapshotbar .caption { font-size: 12px; color: var(--muted); margin-bottom: 10px; }
        .snapshotgrid { display: grid; grid-template-columns: 2fr 1fr; gap: 10px; }
        .snapshotgrid label { display: block; font-size: 11px; color: var(--muted); margin-bottom: 3px; }
        .snapshotgrid select { width: 100%; padding: 8px; border: 1px solid var(--line); border-radius: 8px; background: var(--panel); color: var(--ink); }

        main#main { padding: 24px 0 60px; }
        h2.intro { font-size: 24px; letter-spacing: -.6px; margin: 0 0 4px; }
        .introsub { color: var(--muted); font-size: 13px; margin: 0 0 18px; }

        .kpis { display: grid; grid-template-columns: repeat(6, minmax(0,1fr)); gap: 10px; margin-bottom: 20px; }
        .kpi { border: 1px solid var(--line); border-radius: 13px; padding: 12px; background: var(--panel); box-shadow: var(--shadow); min-height: 112px; display: flex; flex-direction: column; gap: 5px; cursor: pointer; text-align: left; }
        .kpi.active { border: 2px solid var(--teal); padding: 11px; }
        .kpi .label { font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
        .kpi .num { font-size: 27px; font-weight: 760; letter-spacing: -1px; font-variant-numeric: tabular-nums; }
        .kpi .num.teal { color: var(--teal); } .kpi .num.amber { color: var(--amber); } .kpi .num.red { color: var(--red); }
        .kpi .desc { font-size: 11px; font-weight: 450; color: var(--muted); }
        .kpi .linkline { margin-top: auto; font-size: 11px; color: var(--teal); }

        .chips { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px; }
        .chip { border: 1px solid var(--line); background: var(--panel); border-radius: 20px; padding: 6px 13px; font-size: 12px; cursor: pointer; color: var(--ink); }
        .chip.active { background: var(--nav); color: #fff; border-color: var(--nav); }

        table { width: 100%; border-collapse: collapse; background: var(--panel); font-size: 12px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid var(--line); text-align: left; }
        th { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; font-weight: 750; background: var(--bg); color: var(--muted); }
        .tablewrap { overflow-x: auto; border: 1px solid var(--line); border-radius: var(--r); box-shadow: var(--shadow); }

        .heat { display: inline-block; padding: 2px 9px; border-radius: 5px; font-size: 11px; font-weight: 700; background: var(--tealbg); color: var(--teal); }
        .heat.warn { background: var(--amberbg); color: var(--amber); }
        .heat.bad { background: var(--redbg); color: var(--red); }
        .heat.na { background: var(--line); color: var(--muted); }

        .prioritystrip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 16px; }
        .priocard { border: 1px solid var(--line); border-radius: 13px; padding: 12px; background: var(--panel); box-shadow: var(--shadow); }
        .priocard .num { font-size: 26px; font-weight: 760; color: var(--red); }
        .priocard.p2 .num { color: var(--amber); } .priocard.p3 .num { color: var(--muted); } .priocard.total .num { color: var(--ink); }
        .priocard .label { font-size: 11px; color: var(--muted); text-transform: uppercase; }

        .actiongroup { border: 1px solid var(--line); border-radius: var(--r); background: var(--panel); box-shadow: var(--shadow); margin-bottom: 10px; overflow: hidden; }
        .actiongroup summary { cursor: pointer; list-style: none; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; font-weight: 700; font-size: 13px; }
        .actiongroup summary::-webkit-details-marker { display: none; }
        .actiongroup summary::after { content: '+'; color: var(--muted); font-weight: 400; }
        .actiongroup[open] summary::after { content: '\2212'; }
        .actiongroup .gcount { background: var(--redbg); color: var(--red); border-radius: 20px; padding: 2px 10px; font-size: 11px; margin-left: 8px; }

        .actionrow { display: grid; grid-template-columns: 124px 1.4fr 1.4fr 110px; gap: 10px; align-items: center; padding: 10px 16px; border-left: 3px solid var(--amber); border-top: 1px solid var(--line); background: var(--panel); }
        .actionrow.p1 { border-left-color: var(--red); }
        .actionrow .module { font-size: 10px; text-transform: uppercase; color: var(--muted); font-weight: 700; }
        .actionrow .title { font-weight: 650; }
        .actionrow .req { color: var(--muted); font-size: 12px; }
        .actionrow .deadline { font-size: 12px; text-align: right; color: var(--muted); }

        .recordtable td[data-label] { white-space: nowrap; }

        @media (max-width: 900px) {
            .kpis { grid-template-columns: repeat(3, minmax(0,1fr)); }
            .snapshotgrid { grid-template-columns: 1fr; }
            .actionrow { grid-template-columns: 1fr; }
            .actionrow .deadline { text-align: left; }
        }
        @media (max-width: 600px) {
            body { font-size: 13px; }
            .kpis { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .kpi .num { font-size: 25px; }
            .recordtable thead { display: none; }
            .recordtable, .recordtable tbody, .recordtable tr, .recordtable td { display: block; width: 100%; }
            .recordtable tr { border: 1px solid var(--line); border-radius: 10px; margin-bottom: 8px; padding: 4px 0; }
            .recordtable td { display: grid; grid-template-columns: 91px 1fr; gap: 8px; border-bottom: 0; padding: 4px 10px; }
            .recordtable td::before { content: attr(data-label); color: var(--muted); font-size: 11px; }
        }

        .overlay { position: fixed; inset: 0; background: rgba(0,0,0,.4); display: none; justify-content: flex-end; z-index: 50; }
        .overlay.show { display: flex; }
        .drawer { width: min(560px,100%); height: 100%; background: var(--panel); padding: 20px; overflow: auto; }
        @media (max-width: 600px) {
            .overlay.show { align-items: flex-end; }
            .drawer { width: 100%; height: auto; max-height: 85%; border-radius: 18px 18px 0 0; }
        }
        .drawer h3 { margin-top: 0; }
        textarea.wa { width: 100%; min-height: 340px; font-family: ui-monospace, monospace; background: var(--bg); color: var(--ink); border: 1px solid var(--line); border-radius: 10px; padding: 10px; white-space: pre-wrap; resize: vertical; }
        .drawer .drawerbtns { display: flex; gap: 8px; margin-top: 10px; }
        .drawer .drawerbtns button { flex: 1; padding: 10px; border-radius: 9px; border: 1px solid var(--line); background: var(--panel); color: var(--ink); cursor: pointer; }
        .drawer .drawerbtns button.primary { background: var(--teal); color: #fff; border-color: var(--teal); }

        .toast { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) translateY(20px); background: var(--nav); color: #fff; padding: 10px 18px; border-radius: 30px; font-size: 13px; opacity: 0; transition: opacity .2s, transform .2s; pointer-events: none; z-index: 60; }
        .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

        .scopenote { font-size: 11px; color: var(--muted); margin-top: 6px; }
        .bottomnote { max-width: 1320px; margin: 0 auto; padding: 0 24px 30px; font-size: 11px; color: var(--muted); }

        @media print {
            nav.navigation, .tools, .drawer, .overlay, .chips { display: none !important; }
            body { background: #fff; }
        }
    </style>
</head>
<body>
    <header class="top">
        <div class="shell">
            <div class="brand">
                <div class="mark">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 2L4 5v6c0 5 3.4 8.4 8 9 4.6-.6 8-4 8-9V5l-8-3z" stroke="#79dbbf" stroke-width="1.6"/><path d="M8.5 12l2.4 2.4L15.5 9.5" stroke="#79dbbf" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div>
                    <h1>OHS Intelligence Center</h1>
                    <div class="sub">Monitoring lintas domain — read-only ClickHouse</div>
                </div>
            </div>
            <div class="tools">
                <button type="button" id="btnWaBrief">WA Brief</button>
                <button type="button" id="btnTheme" class="iconbtn" title="Ganti tema" aria-label="Ganti tema">&#9681;</button>
            </div>
        </div>
    </header>
    <div class="topmeta">
        <div class="shell">
            <span id="topmetaLeft">Memuat snapshot…</span>
            <span class="tag" id="topmetaTag">—</span>
        </div>
    </div>

    <div class="shell">
        <nav class="navigation">
            <div class="switch" role="tablist">
                <button type="button" id="modeExecutive" class="active" role="tab">
                    <b>Executive Summary</b><span>Performance &amp; detail</span>
                </button>
                <button type="button" id="modeAction" role="tab">
                    <b>Action &amp; Gap</b><span>Operational follow-up</span>
                </button>
            </div>
            <div class="panel snapshotbar">
                <h3>Periode monitoring</h3>
                <div class="caption" id="snapshotCaption">—</div>
                <div class="snapshotgrid">
                    <div>
                        <label for="snapshotSelect">Snapshot</label>
                        <select id="snapshotSelect"><option value="">Terbaru (auto)</option></select>
                    </div>
                    <div>
                        <label>&nbsp;</label>
                        <button type="button" id="btnRefresh" style="width:100%;padding:8px;border:1px solid var(--line);border-radius:8px;background:var(--panel);color:var(--ink);cursor:pointer;">Muat ulang</button>
                    </div>
                </div>
            </div>
        </nav>

        <main id="main">
            <p class="introsub">Memuat data…</p>
        </main>
    </div>

    <div class="bottomnote">
        Data bersifat baseline (tanpa rekayasa aturan bisnis tambahan). Nilai <b>N/A</b> berarti data belum tersedia/tervalidasi, bukan nol. Lihat <code>docs/monitoring.md</code> untuk definisi tiap parameter.
    </div>

    <div class="overlay" id="overlay">
        <div class="drawer">
            <h3>WA Brief</h3>
            <p class="scopenote">Ringkasan otomatis sederhana dari data saat ini — bukan generator resmi legacy v0.9.</p>
            <textarea class="wa" id="waText" readonly></textarea>
            <div class="drawerbtns">
                <button type="button" id="btnCopyWa" class="primary">Salin ke clipboard</button>
                <button type="button" id="btnCloseWa">Tutup</button>
            </div>
        </div>
    </div>
    <div class="toast" id="toast"></div>

    <script>
    (function () {
        'use strict';

        var BASE = '/ohs-intelligence-center';

        // Module order per notifwa.md §12.3: DMS -> IKK -> Coverage -> Project -> Rekomendasi -> Insiden -> BeARC -> Line Up
        var DOMAINS = {
            dms:      { label: 'DMS Fatigue',      order: 1, endpoint: BASE + '/data/dms',      kpiKey: 'dms_alert_count',            kpiLabel: 'Alert Fatigue',            kpiFmt: 'num',
                        columns: [['driver_name','Driver'],['site','Site'],['vehicle_no','Unit'],['alert_name','Alert'],['event_wita','Waktu'],['is_fallback','Histori']] },
            ikk:      { label: 'IKK / IPK / OKK',   order: 2, endpoint: BASE + '/data/ikk',      kpiKey: 'ikk_gap_verifikasi',          kpiLabel: 'Gap Verifikasi IKK',       kpiFmt: 'num',
                        columns: [['permit_code','Permit'],['site','Site'],['job','Job'],['ipk_count','IPK'],['okk_count','OKK'],['complete','Lengkap']] },
            coverage: { label: 'Coverage Area',     order: 3, endpoint: BASE + '/data/coverage', kpiKey: 'coverage_gap_critical_daily', kpiLabel: 'Gap Kritis Harian',        kpiFmt: 'num',
                        columns: [['detail','Lokasi'],['site','Site'],['critical','Kritis'],['sap_wtd','SAP WTD'],['sap_daily','SAP Daily'],['wgap','Gap WTD'],['dgap','Gap Daily']] },
            project:  { label: 'Project Tracker',   order: 4, endpoint: BASE + '/data/project',  kpiKey: 'project_overdue',            kpiLabel: 'Project Overdue',          kpiFmt: 'num',
                        columns: [['title','Project'],['site','Site'],['pic','PIC'],['state','Status'],['progress','Progress'],['due_date','Due']] },
            rec:      { label: 'Rekomendasi',       order: 5, endpoint: BASE + '/data/rec',      kpiKey: 'rec_due',                    kpiLabel: 'Rekomendasi Due',          kpiFmt: 'num',
                        columns: [['description','Temuan'],['site','Site'],['pic','PIC'],['status','Status'],['due_date','Due']] },
            inc:      { label: 'Insiden Rekomendasi', order: 6, endpoint: BASE + '/data/inc',    kpiKey: 'inc_open_overdue',            kpiLabel: 'Insiden OPEN Overdue',     kpiFmt: 'num',
                        columns: [['no_kecelakaan','No Kecelakaan'],['site','Site'],['pic','PIC'],['classification','Klasifikasi'],['target_waktu','Target'],['status','Status Sumber']] },
            ban:      { label: 'Potential Banned',  order: 7, endpoint: BASE + '/data/ban',      kpiKey: 'bearc_daily_count',           kpiLabel: 'Potensi Banned Harian',    kpiFmt: 'num',
                        columns: [['sid','SID'],['nama','Nama'],['source_site','Site'],['daily','Daily'],['weekly','Weekly'],['repeat','Repeat']] },
            line:     { label: 'Line Up',           order: 8, endpoint: BASE + '/data/line',     kpiKey: 'attendance_pct',              kpiLabel: 'Attendance % Roster',      kpiFmt: 'pct',
                        columns: [['sid','SID'],['nama','Nama'],['site_evaluasi','Site'],['effective_roster','Roster Efektif'],['status','Status'],['transit','Transit'],['verify','Perlu Verifikasi']] },
        };
        var DOMAIN_ORDER = Object.keys(DOMAINS).sort(function (a, b) { return DOMAINS[a].order - DOMAINS[b].order; });

        // Action & Gap: title/requirement/priority per domain. Line Up is intentionally excluded here —
        // its per-SID status already lives in the Line Up detail table; folding it into a flat Action
        // Register would need a site-level aligned/planned ratio, which is a separate siteInsights
        // computation monitoring.md keeps distinct from the Action Register (not built yet).
        var ACTION_RULES = {
            dms: {
                title: function (r) { return (r.driver_name || r.driver_sid || '-') + ' · ' + (r.vehicle_no || '-'); },
                req: function (r) { return r.alert_name || '-'; },
                deadline: function () { return null; },
                priority: function () { return 2; },
            },
            ikk: {
                title: function (r) { return r.permit_code || r.permit_id; },
                req: function (r) { return (r.job || '-') + ' · OKK ' + r.okk_count + '/' + r.ipk_count + ' IPK'; },
                deadline: function () { return null; },
                priority: function () { return 1; },
            },
            coverage: {
                title: function (r) { return r.detail || r.detail_id; },
                req: function (r) { return (r.critical ? 'Kritis' : 'Non-kritis') + ' · SAP WTD ' + r.sap_wtd + ' · Daily ' + r.sap_daily; },
                deadline: function () { return null; },
                priority: function (r) { return r.dgap ? 1 : (r.critical ? 2 : 3); },
            },
            project: {
                title: function (r) { return r.title || r.tracker_id; },
                req: function (r) { return 'PIC ' + (r.pic || '-') + ' · Progress ' + (r.progress ?? '-') + '%'; },
                deadline: function (r) { return r.due_date; },
                priority: function (r) { return r.state === 'overdue' ? 2 : 3; },
            },
            rec: {
                title: function (r) { return r.description || r.jenis_laporan || r.report_id; },
                req: function (r) { return 'PIC ' + (r.pic || '-') + ' · ' + (r.department || '-'); },
                deadline: function (r) { return r.due_date; },
                priority: function () { return 3; },
            },
            ban: {
                title: function (r) { return r.nama || r.sid; },
                req: function (r) { return 'Gap: ' + ((r.gaps || []).join(', ') || '-'); },
                deadline: function () { return null; },
                priority: function (r) { return r.daily ? 2 : 3; },
            },
            inc: {
                title: function (r) { return r.no_kecelakaan || '-'; },
                req: function (r) { return (r.classification || '-') + ' · PIC ' + (r.pic || '-'); },
                deadline: function (r) { return r.target_waktu; },
                priority: function (r) { return r.is_overdue ? 1 : (r.classification === 'OPEN Due <3 hari' ? 2 : 3); },
            },
        };

        var STATE = { mode: 'executive', activeDomain: 'line', data: {}, snapshotId: '', snapshots: [] };

        var MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];

        function fmtDate(iso) {
            if (!iso) return '-';
            var parts = String(iso).slice(0, 10).split('-');
            if (parts.length !== 3) return iso;
            return parseInt(parts[2], 10) + ' ' + MONTHS_ID[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
        }

        function fmtTime(iso) {
            if (!iso) return '-';
            var d = new Date(iso);
            if (isNaN(d.getTime())) return iso;
            return String(d.getHours()).padStart(2, '0') + '.' + String(d.getMinutes()).padStart(2, '0');
        }

        function isoWeek(dateStr) {
            var d = new Date(dateStr + 'T00:00:00');
            d.setHours(0, 0, 0, 0);
            d.setDate(d.getDate() + 3 - ((d.getDay() + 6) % 7));
            var week1 = new Date(d.getFullYear(), 0, 4);
            return 1 + Math.round(((d - week1) / 86400000 - 3 + ((week1.getDay() + 6) % 7)) / 7);
        }

        function fmtKpi(v, kind) {
            if (v === null || v === undefined) return 'N/A';
            if (kind === 'pct') return v + '%';
            return v;
        }

        // Boolean fields don't all mean the same thing when true: for most (daily/weekly/repeat/
        // wgap/dgap) true marks a gap (bad); for "complete" true means fully verified (good); for
        // "critical"/"is_fallback" true is just a classification, not a problem (neutral).
        var BOOL_POSITIVE = ['complete'];
        var BOOL_NEUTRAL = ['critical', 'is_fallback', 'transit'];

        function boolHeatClass(key, value) {
            if (BOOL_NEUTRAL.indexOf(key) >= 0) return 'heat na';
            if (BOOL_POSITIVE.indexOf(key) >= 0) return value ? 'heat' : 'heat bad';
            return value ? 'heat bad' : 'heat';
        }

        function cellHtml(domain, key, value) {
            if (key === 'status' && domain === 'line') {
                var cls = value === 'aligned' ? 'heat' : (value === 'mismatch' || value === 'outside' || value === 'uncertain' ? 'heat warn' : 'heat bad');
                return '<span class="' + cls + '">' + (value || '-') + '</span>';
            }
            if (key === 'state') {
                var m = { closed: 'heat', ongoing: 'heat', due_lt3: 'heat warn', overdue: 'heat bad', unknown_due: 'heat na' };
                return '<span class="' + (m[value] || 'heat na') + '">' + (value || '-') + '</span>';
            }
            if (key === 'status' && domain === 'rec') {
                var isDue = ['OPEN', 'PROGRESS', 'REJECT 2', 'REJECT 3'].indexOf(value) >= 0;
                var cls2 = value === 'DONE' ? 'heat warn' : (isDue ? 'heat bad' : 'heat na');
                return '<span class="' + cls2 + '">' + (value || '-') + '</span>';
            }
            if (key === 'classification' && domain === 'inc') {
                var cls3 = (value || '').indexOf('Overdue') >= 0 ? 'heat bad'
                    : ((value === 'OPEN Due <3 hari' || value === 'Reject — Verifikasi' || value === 'OPEN / target missing DQ') ? 'heat warn'
                    : ((value || '').indexOf('Closed') >= 0 || value === 'OPEN future' ? 'heat' : 'heat na'));
                return '<span class="' + cls3 + '">' + (value || '-') + '</span>';
            }
            if (typeof value === 'boolean') {
                return '<span class="' + boolHeatClass(key, value) + '">' + (value ? 'Ya' : 'Tidak') + '</span>';
            }
            if (value === null || value === undefined || value === '') return '<span class="heat na">N/A</span>';
            if (key === 'due_date' || key === 'event_wita') return String(value);
            return String(value);
        }

        function fetchJson(url) {
            var withSnapshot = url + (STATE.snapshotId ? (url.indexOf('?') >= 0 ? '&' : '?') + 'snapshot_id=' + STATE.snapshotId : '');
            return fetch(withSnapshot).then(function (r) { return r.json(); });
        }

        function loadAll() {
            var keys = Object.keys(DOMAINS);
            return Promise.all(keys.map(function (k) { return fetchJson(DOMAINS[k].endpoint).then(function (json) { STATE.data[k] = json; }); }))
                .then(renderTopmeta);
        }

        function renderTopmeta() {
            var ref = STATE.data.line || STATE.data[STATE.activeDomain];
            var snap = ref && ref.snapshot;
            var left = document.getElementById('topmetaLeft');
            var tag = document.getElementById('topmetaTag');
            if (!snap) { left.textContent = 'Belum ada snapshot tersedia.'; tag.textContent = '—'; return; }
            var week = isoWeek(snap.work_date);
            left.innerHTML = '<b>W' + week + '</b> · ' + fmtDate(snap.work_date) + ' · Cut-off ' + fmtTime(snap.captured_at) + ' WITA';
            tag.textContent = 'OBDS snapshot rev ' + (snap.revision || 1) + ' · Shift ' + snap.shift + ' · ' + snap.window;
            document.getElementById('snapshotCaption').textContent = fmtDate(snap.work_date) + ' · Shift ' + snap.shift + ' (' + snap.window + ') · captured ' + fmtTime(snap.captured_at) + ' WITA';
        }

        function renderExecutive() {
            var main = document.getElementById('main');
            var html = '<h2 class="intro">Executive Summary</h2><p class="introsub">Ringkasan KPI lintas 8 domain pada snapshot aktif.</p>';

            html += '<div class="kpis">';
            DOMAIN_ORDER.forEach(function (key) {
                var d = DOMAINS[key];
                var res = STATE.data[key] || {};
                var metrics = (res.metrics && res.metrics.ALL) || {};
                var available = !res.status || res.status.status === 'available';
                var val = available ? fmtKpi(metrics[d.kpiKey], d.kpiFmt) : 'N/A';
                var valClass = !available ? '' : (val === 'N/A' ? '' : (key === 'line' ? 'teal' : (Number(val) > 0 ? 'red' : 'teal')));
                html += '<button type="button" class="kpi' + (STATE.activeDomain === key ? ' active' : '') + '" data-domain="' + key + '">' +
                    '<span class="label">' + d.label + '</span>' +
                    '<span class="num ' + valClass + '">' + val + '</span>' +
                    '<span class="desc">' + d.kpiLabel + '</span>' +
                    (!available ? '<span class="linkline">' + (res.status && res.status.note ? res.status.note : 'belum tersedia') + '</span>' : '') +
                    '</button>';
            });
            html += '</div>';

            html += '<div class="chips">';
            DOMAIN_ORDER.forEach(function (key) {
                html += '<button type="button" class="chip' + (STATE.activeDomain === key ? ' active' : '') + '" data-domain="' + key + '">' + DOMAINS[key].label + '</button>';
            });
            html += '</div>';

            var active = DOMAINS[STATE.activeDomain];
            var activeRes = STATE.data[STATE.activeDomain] || {};
            var records = activeRes.records || [];
            html += '<div class="tablewrap"><table class="recordtable"><thead><tr>';
            active.columns.forEach(function (c) { html += '<th>' + c[1] + '</th>'; });
            html += '</tr></thead><tbody>';
            if (records.length === 0) {
                html += '<tr><td colspan="' + active.columns.length + '" data-label="">Tidak ada data pada snapshot ini.</td></tr>';
            }
            records.forEach(function (r) {
                html += '<tr>';
                active.columns.forEach(function (c) {
                    html += '<td data-label="' + c[1] + '">' + cellHtml(STATE.activeDomain, c[0], r[c[0]]) + '</td>';
                });
                html += '</tr>';
            });
            html += '</tbody></table></div>';

            main.innerHTML = html;

            main.querySelectorAll('[data-domain]').forEach(function (el) {
                el.addEventListener('click', function () {
                    STATE.activeDomain = el.getAttribute('data-domain');
                    renderExecutive();
                });
            });
        }

        function collectActionItems() {
            var items = [];
            Object.keys(ACTION_RULES).forEach(function (domainKey) {
                var res = STATE.data[domainKey];
                if (!res || !res.records) return;
                var rule = ACTION_RULES[domainKey];
                res.records.forEach(function (r) {
                    if (!r.is_action) return;
                    items.push({
                        domain: domainKey,
                        label: DOMAINS[domainKey].label,
                        order: DOMAINS[domainKey].order,
                        title: rule.title(r),
                        req: rule.req(r),
                        deadline: rule.deadline(r),
                        priority: rule.priority(r),
                    });
                });
            });
            items.sort(function (a, b) { return (a.priority - b.priority) || (a.order - b.order); });
            return items;
        }

        function renderAction() {
            var main = document.getElementById('main');
            var items = collectActionItems();
            var counts = { 1: 0, 2: 0, 3: 0 };
            items.forEach(function (i) { counts[i.priority] = (counts[i.priority] || 0) + 1; });

            var html = '<h2 class="intro">Action &amp; Gap</h2><p class="introsub">Daftar gap lintas domain (DMS → IKK → Coverage → Project → Rekomendasi → Potential Banned). Line Up tidak difold ke sini — lihat tab Executive Summary.</p>';

            html += '<div class="prioritystrip">' +
                '<div class="priocard p1"><div class="num">' + counts[1] + '</div><div class="label">Priority 1</div></div>' +
                '<div class="priocard p2"><div class="num">' + counts[2] + '</div><div class="label">Priority 2</div></div>' +
                '<div class="priocard p3"><div class="num">' + counts[3] + '</div><div class="label">Priority 3</div></div>' +
                '<div class="priocard total"><div class="num">' + items.length + '</div><div class="label">Total item</div></div>' +
                '</div>';

            if (items.length === 0) {
                html += '<div class="panel">Tidak ada gap tercatat pada snapshot ini.</div>';
            } else {
                var byModule = {};
                items.forEach(function (i) { (byModule[i.domain] = byModule[i.domain] || []).push(i); });
                DOMAIN_ORDER.forEach(function (key) {
                    var rows = byModule[key];
                    if (!rows || rows.length === 0) return;
                    html += '<details class="actiongroup" open><summary>' + DOMAINS[key].label + '<span class="gcount">' + rows.length + '</span></summary>';
                    rows.forEach(function (r) {
                        html += '<div class="actionrow p' + r.priority + '">' +
                            '<div class="module">P' + r.priority + '</div>' +
                            '<div class="title">' + (r.title || '-') + '</div>' +
                            '<div class="req">' + (r.req || '-') + '</div>' +
                            '<div class="deadline">' + (r.deadline ? fmtDate(r.deadline) : '-') + '</div>' +
                            '</div>';
                    });
                    html += '</details>';
                });
            }

            main.innerHTML = html;
        }

        function render() {
            if (STATE.mode === 'executive') renderExecutive(); else renderAction();
        }

        function setMode(mode) {
            STATE.mode = mode;
            document.getElementById('modeExecutive').classList.toggle('active', mode === 'executive');
            document.getElementById('modeAction').classList.toggle('active', mode === 'action');
            render();
        }

        function showToast(msg) {
            var t = document.getElementById('toast');
            t.textContent = msg;
            t.classList.add('show');
            setTimeout(function () { t.classList.remove('show'); }, 2200);
        }

        function generateBrief() {
            var snap = STATE.data.line && STATE.data.line.snapshot;
            var lines = [];
            lines.push('OHS INTELLIGENCE CENTER');
            if (snap) lines.push(fmtDate(snap.work_date) + ' · Shift ' + snap.shift + ' (' + snap.window + ') · cut-off ' + fmtTime(snap.captured_at) + ' WITA');
            lines.push('');
            if (STATE.mode === 'executive') {
                lines.push('RINGKASAN EXECUTIVE:');
                DOMAIN_ORDER.forEach(function (key) {
                    var d = DOMAINS[key];
                    var res = STATE.data[key] || {};
                    var metrics = (res.metrics && res.metrics.ALL) || {};
                    var val = fmtKpi(metrics[d.kpiKey], d.kpiFmt);
                    lines.push('- ' + d.label + ': ' + val + ' (' + d.kpiLabel + ')');
                });
            } else {
                var items = collectActionItems();
                lines.push('ACTION & GAP (' + items.length + ' item):');
                var shown = {};
                items.forEach(function (i) {
                    if (shown[i.domain]) return;
                    shown[i.domain] = true;
                    lines.push('- [' + i.label + '] ' + i.title + ' — ' + i.req);
                });
                var remaining = items.length - Object.keys(shown).length;
                if (remaining > 0) lines.push('(+' + remaining + ' item lainnya per domain)');
            }
            return lines.join('\n');
        }

        function openWaBrief() {
            document.getElementById('waText').value = generateBrief();
            document.getElementById('overlay').classList.add('show');
        }

        function closeWaBrief() {
            document.getElementById('overlay').classList.remove('show');
        }

        function populateSnapshotPicker() {
            return fetch(BASE + '/snapshots').then(function (r) { return r.json(); }).then(function (rows) {
                STATE.snapshots = rows || [];
                var sel = document.getElementById('snapshotSelect');
                sel.innerHTML = '<option value="">Terbaru (auto)</option>';
                STATE.snapshots.forEach(function (s) {
                    var opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = fmtDate(s.work_date) + ' · Shift ' + s.shift + ' (' + s.window + ') · rev ' + s.revision + ' · ' + s.status;
                    sel.appendChild(opt);
                });
            }).catch(function () { /* snapshot list is informational only */ });
        }

        function initTheme() {
            var saved = localStorage.getItem('ohsic-theme');
            if (saved === 'dark') document.body.classList.add('dark');
            document.getElementById('btnTheme').addEventListener('click', function () {
                document.body.classList.toggle('dark');
                localStorage.setItem('ohsic-theme', document.body.classList.contains('dark') ? 'dark' : 'light');
            });
        }

        function boot() {
            initTheme();
            document.getElementById('modeExecutive').addEventListener('click', function () { setMode('executive'); });
            document.getElementById('modeAction').addEventListener('click', function () { setMode('action'); });
            document.getElementById('btnWaBrief').addEventListener('click', openWaBrief);
            document.getElementById('btnCloseWa').addEventListener('click', closeWaBrief);
            document.getElementById('overlay').addEventListener('click', function (e) { if (e.target.id === 'overlay') closeWaBrief(); });
            document.getElementById('btnCopyWa').addEventListener('click', function () {
                var text = document.getElementById('waText').value;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(function () { showToast('Disalin ke clipboard.'); });
                } else {
                    showToast('Clipboard tidak didukung di browser ini.');
                }
            });
            document.getElementById('snapshotSelect').addEventListener('change', function (e) {
                STATE.snapshotId = e.target.value;
                loadAll().then(render);
            });
            document.getElementById('btnRefresh').addEventListener('click', function () { loadAll().then(render); });

            populateSnapshotPicker();
            loadAll().then(render);
        }

        document.addEventListener('DOMContentLoaded', boot);
    })();
    </script>
</body>
</html>
