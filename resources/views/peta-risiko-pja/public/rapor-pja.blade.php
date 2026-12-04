<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="utf-8"/>
   <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
   <title>Rapor PJA — PT Berau Coal</title>
   <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
   <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
   <style>
      /* Gaya mengikuti /form/pengajuan-treatment-banned supaya form publik terasa satu keluarga. */
      :root {
         --brand: #3952bc; --brand-dark: #2b45af; --brand-soft: rgba(57, 82, 188, 0.08);
         --ok: #059669; --ok-soft: #ecfdf5; --part: #d97706; --part-soft: #fffbeb;
         --bm: #dc2626; --bm-soft: #fef2f2; --none: #94a3b8; --none-soft: #f1f5f9;
         --ink: #1e293b; --muted: #64748b; --line: #e2e8f0; --surface: #ffffff;
         --bg: linear-gradient(160deg, #eef2ff 0%, #f8fafc 45%, #f1f5f9 100%);
      }
      * { box-sizing: border-box; }
      body { margin: 0; min-height: 100dvh; font-family: 'Inter', system-ui, sans-serif; color: var(--ink); background: var(--bg); -webkit-font-smoothing: antialiased; }
      .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 500, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
      .wrap { max-width: 760px; margin: 0 auto; padding: 1.25rem max(1rem, env(safe-area-inset-left)) 3rem max(1rem, env(safe-area-inset-right)); }
      .hero { border-radius: 20px; overflow: hidden; background: var(--surface); box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 16px 40px -12px rgba(57,82,188,.18); margin-bottom: 1rem; }
      .hero-top { height: 6px; background: linear-gradient(90deg, var(--brand), #72479e); }
      .hero-body { padding: 1.75rem 1.5rem 1.5rem; }
      .badge { display: inline-flex; align-items: center; gap: .35rem; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--brand); background: var(--brand-soft); border-radius: 999px; padding: .35rem .75rem; }
      h1 { margin: .85rem 0 0; font-size: clamp(1.5rem, 4vw, 1.85rem); line-height: 1.2; font-weight: 800; }
      .lead { margin: .65rem 0 0; color: var(--muted); font-size: .95rem; line-height: 1.55; }
      .steps { display: flex; gap: .5rem; margin: 1.25rem 0 1rem; }
      .step-dot { flex: 1; height: 4px; border-radius: 999px; background: #e2e8f0; transition: background .35s ease; }
      .step-dot.is-active { background: var(--brand); }
      .card { background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 1.35rem 1.25rem; box-shadow: 0 8px 24px -16px rgba(15,23,42,.12); margin-bottom: .85rem; }
      .card-title { display: flex; align-items: center; gap: .5rem; font-size: .95rem; font-weight: 700; margin: 0 0 1rem; }
      .card-title small { margin-left: auto; font-size: .75rem; font-weight: 600; color: var(--muted); }
      .num { width: 1.65rem; height: 1.65rem; flex: none; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; background: var(--brand-soft); color: var(--brand); font-size: .75rem; font-weight: 800; }
      label { display: block; font-size: .82rem; font-weight: 600; margin-bottom: .4rem; color: #334155; }
      .req { color: var(--bm); }
      .hint { font-size: .78rem; color: var(--muted); margin-top: .35rem; line-height: 1.45; }
      .input { width: 100%; border: 1.5px solid var(--line); border-radius: 12px; background: #fafbfc; padding: .85rem 1rem; font: inherit; font-size: .95rem; transition: border-color .2s, box-shadow .2s; }
      .input:focus { outline: none; border-color: rgba(57,82,188,.45); box-shadow: 0 0 0 4px rgba(57,82,188,.12); background: #fff; }
      .input-mono { font-family: ui-monospace, monospace; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
      .row { display: flex; gap: .65rem; align-items: stretch; }
      .row .input { flex: 1; }
      .btn { border: 0; border-radius: 12px; cursor: pointer; font: inherit; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; transition: transform .15s ease, opacity .15s ease; }
      .btn:active { transform: scale(.98); }
      .btn:disabled { opacity: .6; cursor: progress; }
      .btn-secondary { background: #f1f5f9; color: #475569; padding: .85rem 1rem; border: 1px solid var(--line); }
      .btn:focus-visible, .input:focus-visible, summary:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }

      .preview-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .65rem; font-size: .86rem; }
      .preview-grid span { display: block; color: var(--muted); font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
      .preview-grid strong { display: block; margin-top: .15rem; font-weight: 600; color: var(--ink); overflow-wrap: anywhere; }
      .pja-pilih { margin-top: 1rem; }

      /* Ringkasan risiko */
      .skor { display: flex; align-items: flex-end; gap: 1rem; flex-wrap: wrap; }
      .skor-angka { font-size: 2.6rem; font-weight: 800; line-height: 1; letter-spacing: -.02em; }
      .skor-ket { color: var(--muted); font-size: .85rem; line-height: 1.45; padding-bottom: .2rem; }
      .bar { display: flex; height: 14px; border-radius: 999px; overflow: hidden; background: var(--none-soft); margin: 1rem 0 .75rem; }
      .bar i { display: block; height: 100%; transition: width .5s ease; }
      .legenda { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; }
      .chips { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .65rem; }
      .c-laten { --c: #7e3fb3; --c-soft: #f5effb; }
      /* Ringkasan coverage & personil */
      .ringkas { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .5rem; margin-bottom: .9rem; }
      .ringkas div { border-radius: 12px; padding: .65rem .75rem; background: #f8fafc; border: 1px solid var(--line); }
      .ringkas span { display: block; font-size: .7rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
      .ringkas b { display: block; margin-top: .2rem; font-size: 1.2rem; font-weight: 800; font-variant-numeric: tabular-nums; }
      .ringkas em { font-style: normal; font-size: .74rem; color: var(--muted); }
      .mini { display: flex; height: 8px; min-width: 80px; border-radius: 999px; overflow: hidden; background: var(--none-soft); }
      .mini i { display: block; height: 100%; }
      tr.saya td { background: var(--brand-soft); }
      tbody.tutup tr.lebih { display: none; }
      /* Kelompok personil: PJA BC lalu PJA Mitra Kerja, judul PJA Mitra Kerja bisa diklik untuk membuka personilnya. */
      tr.grp td { background: #f8fafc; border-bottom: 1px solid var(--line); padding: 0; }
      tr.grp.utama td { background: var(--brand-soft); }
      .grp-btn { width: 100%; border: 0; background: transparent; font: inherit; color: inherit; text-align: left; padding: .6rem .5rem; display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; cursor: pointer; }
      .grp-btn:disabled { cursor: default; }
      .grp-btn b { font-size: .86rem; }
      .grp-btn em { font-style: normal; font-size: .75rem; color: var(--muted); }
      .grp-btn .material-symbols-outlined { margin-left: auto; color: var(--muted); font-size: 20px; transition: transform .2s; }
      .grp-btn[aria-expanded="true"] .material-symbols-outlined { transform: rotate(180deg); }
      .grp-btn:focus-visible { outline: 2px solid var(--brand); outline-offset: -2px; }
      .btn-lihat[hidden] { display: none; }
      .btn-lihat { width: 100%; margin-top: .65rem; padding: .65rem 1rem; font-size: .85rem; color: var(--brand); }
      td small { display: block; color: var(--muted); font-size: .74rem; }
      .pecah { font-size: .74rem; color: var(--muted); white-space: nowrap; }
      .leg { border-radius: 12px; padding: .65rem .75rem; background: var(--c-soft); }
      .leg span { display: flex; align-items: center; gap: .35rem; font-size: .72rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
      .leg span::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--c); flex: none; }
      .leg b { display: block; margin-top: .2rem; font-size: 1.25rem; font-weight: 800; font-variant-numeric: tabular-nums; }
      .leg em { font-style: normal; font-size: .75rem; color: var(--muted); }
      .legenda.dua { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .leg-klik { border: 2px solid transparent; text-align: left; font: inherit; color: inherit; cursor: pointer; transition: border-color .2s, box-shadow .2s; }
      .leg-klik:hover { border-color: var(--c); }
      .leg-klik[aria-expanded="true"] { border-color: var(--c); box-shadow: 0 6px 18px -10px var(--c); }
      .leg-klik:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
      .leg-klik i { display: flex; align-items: center; gap: .2rem; margin-top: .35rem; font-style: normal; font-size: .74rem; font-weight: 700; color: var(--c); }
      .c-ok { --c: var(--ok); --c-soft: var(--ok-soft); } .c-part { --c: var(--part); --c-soft: var(--part-soft); }
      .c-bm { --c: var(--bm); --c-soft: var(--bm-soft); } .c-none { --c: var(--none); --c-soft: var(--none-soft); }
      .sub-h { margin: 1.25rem 0 .55rem; font-size: .78rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }
      .tbl-wrap { overflow-x: auto; }
      table { width: 100%; border-collapse: collapse; font-size: .85rem; }
      th { text-align: left; font-size: .7rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; padding: .5rem .5rem; border-bottom: 1px solid var(--line); white-space: nowrap; }
      td { padding: .55rem .5rem; border-bottom: 1px solid #f1f5f9; font-variant-numeric: tabular-nums; }
      td.r, th.r { text-align: right; }
      .lv { display: inline-block; padding: .1rem .5rem; border-radius: 999px; font-size: .72rem; font-weight: 700; color: #fff; background: var(--lv); white-space: nowrap; }
      .lv-Significant { --lv: #b3261e; } .lv-High { --lv: #d0640c; } .lv-Medium { --lv: #c28f12; } .lv-Low { --lv: #2f7d4f; }

      /* Personal */
      .chip { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 700; }
      .chip-ok { background: var(--ok-soft); color: #047857; } .chip-bm { background: var(--bm-soft); color: #b91c1c; }
      .chip-muted { background: var(--none-soft); color: #475569; } .chip-brand { background: var(--brand-soft); color: var(--brand); }

      /* Temuan & belum ditemukan */
      .list { display: grid; gap: .6rem; }
      .item { border: 1px solid var(--line); border-radius: 14px; padding: .8rem .9rem; display: grid; gap: .3rem; }
      .item-top { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; font-size: .75rem; color: var(--muted); font-weight: 600; }
      .item-judul { font-weight: 700; font-size: .9rem; line-height: 1.35; }
      .item-sub { font-size: .82rem; color: #475569; line-height: 1.45; }
      details.akt { border: 1px solid var(--line); border-radius: 14px; overflow: hidden; }
      details.akt + details.akt { margin-top: .5rem; }
      details.akt summary { list-style: none; cursor: pointer; padding: .75rem .9rem; display: flex; gap: .5rem; align-items: center; font-weight: 700; font-size: .88rem; background: #fafbfc; }
      details.akt summary::-webkit-details-marker { display: none; }
      details.akt summary::after { content: "expand_more"; font-family: 'Material Symbols Outlined'; margin-left: auto; color: var(--muted); transition: transform .25s ease; }
      details.akt[open] summary::after { transform: rotate(180deg); }
      details.akt summary em { font-style: normal; font-weight: 700; font-size: .72rem; color: var(--muted); background: #fff; border: 1px solid var(--line); border-radius: 999px; padding: .1rem .5rem; flex: none; }
      details.akt ul { margin: 0; padding: .35rem .9rem .75rem 2rem; display: grid; gap: .45rem; font-size: .84rem; line-height: 1.45; }
      .kosong { padding: 1rem; border-radius: 12px; background: var(--ok-soft); color: #047857; font-size: .86rem; font-weight: 600; }
      .alert { border-radius: 12px; padding: .85rem 1rem; font-size: .86rem; line-height: 1.45; }
      .alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
      .msg { margin-top: .5rem; font-size: .8rem; }
      .msg.err { color: var(--bm); } .msg.ok { color: var(--ok); } .msg.wait { color: var(--muted); }
      .more { margin-top: .6rem; font-size: .78rem; color: var(--muted); }
      .footer-note { text-align: center; color: var(--muted); font-size: .78rem; margin-top: 1.25rem; line-height: 1.5; }
      #hasil { display: none; }
      #hasil.is-visible { display: block; animation: naik .4s ease both; }
      @keyframes naik { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
      @media (prefers-reduced-motion: reduce) { #hasil.is-visible { animation: none; } .bar i, .step-dot { transition: none; } }
      @media (max-width: 560px) {
         .preview-grid { grid-template-columns: 1fr; }
         .row { flex-direction: column; }
         .legenda { grid-template-columns: 1fr; }
         .hero-body { padding: 1.4rem 1.15rem 1.2rem; }
         .card { padding: 1.1rem .9rem; }
         .ringkas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
         .ringkas b { font-size: 1.05rem; }
         /* Tabel jadi kartu per baris: label di kiri (data-label), nilai di kanan; tanpa geser ke samping. */
         .tbl-wrap { overflow: visible; }
         .tbl-kartu thead { display: none; }
         .tbl-kartu, .tbl-kartu tbody, .tbl-kartu tr, .tbl-kartu td { display: block; width: 100%; }
         .tbl-kartu tr[hidden], tbody.tutup tr.lebih { display: none; }
         .tbl-kartu tr:not(.grp) { border: 1px solid var(--line); border-radius: 12px; padding: .55rem .75rem; margin-bottom: .5rem; }
         .tbl-kartu tr.saya { border-color: rgba(57, 82, 188, .35); background: var(--brand-soft); }
         .tbl-kartu tr.saya td { background: transparent; }
         .tbl-kartu td { border: 0; padding: .2rem 0; text-align: left; overflow-wrap: anywhere; }
         .tbl-kartu td[data-label] { position: relative; padding-left: 46%; text-align: right; min-height: 1.5rem; }
         .tbl-kartu td[data-label]::before { content: attr(data-label); position: absolute; left: 0; top: .3rem; width: 44%; text-align: left;
            font-size: .68rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
         .tbl-kartu td:first-child:not([data-label]) { padding-bottom: .35rem; margin-bottom: .2rem; border-bottom: 1px dashed var(--line); }
         .tbl-kartu td .mini { margin-left: auto; margin-top: .35rem; }
         .tbl-kartu tr.grp { margin: .85rem 0 .5rem; }
         .tbl-kartu tr.grp td { border-radius: 12px; }
         .tbl-kartu .pecah { white-space: normal; }
      }
   </style>
</head>
<body>
<div class="wrap">
   <div class="hero">
      <div class="hero-top"></div>
      <div class="hero-body">
         <span class="badge"><span class="material-symbols-outlined" style="font-size:15px">lock_open</span> Tanpa login</span>
         <h1>Rapor PJA</h1>
         <p class="lead">Masukkan SID Anda untuk melihat performa PJA tempat Anda ditugaskan: berapa bahaya-risiko yang sudah teridentifikasi &amp; terkontrol, coverage SAP di area PJA, pencapaian SAP personil PJA, temuan yang masih open, dan bahaya-risiko yang belum ditemukan lewat SAP.</p>
      </div>
   </div>

   <div class="steps" aria-hidden="true">
      <div class="step-dot is-active" id="dot-1"></div>
      <div class="step-dot" id="dot-2"></div>
      <div class="step-dot" id="dot-3"></div>
   </div>

   <section class="card">
      <h2 class="card-title"><span class="num">1</span> Cari SID Anda</h2>
      <form id="form-cari" novalidate>
         <label for="sid">Nomor SID <span class="req">*</span></label>
         <div class="row">
            <input class="input input-mono" type="text" id="sid" name="sid" value="{{ $prefillSid }}" placeholder="Contoh: U8WAP" required maxlength="20" autocomplete="off" autocapitalize="characters"/>
            <button type="submit" class="btn btn-secondary" id="btn-cari" style="white-space:nowrap"><span class="material-symbols-outlined">search</span> Cari</button>
         </div>
         <p class="hint">Ketik SID persis seperti di kartu identitas / SAP, lalu tekan <strong>Cari</strong>.</p>
         <p id="msg" class="msg" role="status" aria-live="polite"></p>
      </form>
      <div id="identitas" style="display:none;margin-top:1rem">
         <div class="preview-grid">
            <div><span>Nama</span><strong id="pv-nama">—</strong></div>
            <div><span>Perusahaan</span><strong id="pv-perusahaan">—</strong></div>
            <div><span>PJA</span><strong id="pv-pja">—</strong></div>
            <div><span>Data sampai</span><strong id="pv-sampai">—</strong></div>
         </div>
         <div class="pja-pilih" id="pja-pilih-wrap" style="display:none">
            <label for="pja-pilih">Anda terdaftar di beberapa PJA, pilih salah satu</label>
            <select class="input" id="pja-pilih"></select>
         </div>
      </div>
   </section>

   <div id="hasil" aria-live="polite">
      <section class="card">
         <h2 class="card-title"><span class="num">2</span> Performa PJA <small id="periode"></small></h2>
         <div class="skor">
            <div class="skor-angka" id="skor">–</div>
            <div class="skor-ket" id="skor-ket"></div>
         </div>
         <div class="bar" id="bar" role="img"></div>
         <div class="legenda" id="legenda"></div>

         <p class="sub-h">Rincian per tingkat risiko awal</p>
         <div class="tbl-wrap"><table class="tbl-kartu">
            <thead><tr><th>Risiko awal</th><th class="r">Bahaya</th><th class="r">Terkontrol</th><th class="r">Ada Gap</th><th class="r">Open Risk</th></tr></thead>
            <tbody id="tbl-level"></tbody>
         </table></div>
      </section>

      <section class="card">
         <h2 class="card-title"><span class="num">3</span> Coverage area <small id="cov-n"></small></h2>
         <div class="ringkas" id="cov-ringkas"></div>
         <div class="tbl-wrap"><table class="tbl-kartu">
            <thead><tr><th>Lokasi · detail lokasi</th><th class="r">Laporan</th><th class="r">Oleh tim PJA</th><th>Porsi</th></tr></thead>
            <tbody id="cov-tbl" class="tutup"></tbody>
         </table></div>
         <button type="button" class="btn btn-secondary btn-lihat" id="cov-lihat" aria-controls="cov-tbl" aria-expanded="false" hidden></button>
         <p class="more" id="cov-more"></p>
      </section>

      <section class="card">
         <h2 class="card-title"><span class="num">4</span> Pencapaian SAP personil PJA <small id="ps-n"></small></h2>
         <div class="ringkas" id="ps-ringkas"></div>
         <div class="tbl-wrap"><table class="tbl-kartu">
            <thead><tr><th>Personil</th><th class="r">SAP 14 hari</th><th class="r">7 hari</th><th class="r">%SAP BeARC</th><th>Target vs realisasi</th><th>Status</th></tr></thead>
            <tbody id="ps-tbl"></tbody>
         </table></div>
         <button type="button" class="btn btn-secondary btn-lihat" id="ps-lihat" aria-controls="ps-tbl" aria-expanded="false" hidden></button>
         <p class="more">SAP 14 hari = laporan Hazard, Inspeksi, OBS, OAK, dan Coaching. %SAP dan target dari BeARC minggu terakhir (Coaching · OBS/OAK · Inspeksi · Hazard).</p>
      </section>

      <!-- Ada Gap (+ temuan SAP open) dan Open Risk digabung: klik salah satu kartu untuk menampilkan rinciannya. -->
      <section class="card">
         <h2 class="card-title"><span class="num">5</span> Bahaya-risiko perlu tindakan <small>Significant + High</small></h2>
         <div class="legenda dua" role="group" aria-label="Pilih rincian">
            <button type="button" class="leg leg-klik c-part" id="st-gap" data-panel="panel-gap" aria-expanded="false" aria-controls="panel-gap"></button>
            <button type="button" class="leg leg-klik c-bm" id="st-open" data-panel="panel-open" aria-expanded="false" aria-controls="panel-open"></button>
         </div>
         <p class="more" id="st-hint">Klik salah satu kartu untuk melihat rinciannya.</p>

         <div class="panel-st" id="panel-gap" hidden>
            <p class="sub-h">Teridentifikasi tetapi ada gap (belum closed / berulang / OAK Stop)</p>
            <div id="gap"></div>
            <p class="sub-h">Temuan SAP open di area PJA <span id="temuan-n" style="text-transform:none;letter-spacing:0"></span></p>
            <div class="list" id="temuan"></div>
            <p class="more" id="temuan-more"></p>
         </div>

         <div class="panel-st" id="panel-open" hidden>
            <div id="belum"></div>
            <p class="more" id="belum-more"></p>
         </div>
      </section>
   </div>

   <p class="footer-note">PT Berau Coal · Safety App<br/>Data dari snapshot Peta Risiko PJA (DRM 2.1); hanya ditampilkan, tidak disimpan.</p>
</div>

<script>
(function () {
   var URL_CARI = @json(route('peta-risiko-pja.rapor-publik.cari'));
   var $ = function (id) { return document.getElementById(id); };
   var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
   var fmt = function (n) { return Number(n || 0).toLocaleString('id-ID'); };
   var pct = function (a, b) { return b ? (100 * a / b).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%' : '–'; };
   var tgl = function (s) { return s ? new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '–'; };
   var tglPendek = function (s) { return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }); };
   // Tanggal lokal (bukan toISOString/UTC: di WITA tengah malam lokal = hari sebelumnya di UTC, akhir minggu jadi Jumat).
   var geser = function (s, n) {
      var d = new Date(s + 'T00:00:00'); d.setDate(d.getDate() + n);
      return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
   };
   var lv = function (l) { return '<span class="lv lv-' + esc(l) + '">' + esc(l) + '</span>'; };
   var sidAktif = '';

   function pesan(teks, jenis) { var m = $('msg'); m.textContent = teks; m.className = 'msg ' + (jenis || ''); }
   function langkah(n) { [1, 2, 3].forEach(function (i) { $('dot-' + i).classList.toggle('is-active', i <= n); }); }

   function cari(pja) {
      var sid = $('sid').value.trim().toUpperCase();
      if (!sid) { pesan('Masukkan SID terlebih dahulu.', 'err'); $('sid').focus(); return; }
      pesan('Mencari data…', 'wait');
      $('btn-cari').disabled = true;
      var q = { sid: sid };
      if (pja) q.pja = pja;
      fetch(URL_CARI + '?' + new URLSearchParams(q), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
         .then(function (r) {
            if (r.status === 429) throw new Error('Terlalu banyak pencarian. Tunggu satu menit lalu coba lagi.');
            return r.json();
         })
         .then(function (p) {
            $('btn-cari').disabled = false;
            if (!p.found) {
               pesan(p.message || 'SID tidak ditemukan.', 'err');
               $('identitas').style.display = 'none';
               $('hasil').classList.remove('is-visible');
               langkah(1);
               return;
            }
            sidAktif = sid;
            pesan('Data ditemukan ✓', 'ok');
            tampil(p);
         })
         .catch(function (e) {
            $('btn-cari').disabled = false;
            pesan(e && e.message && e.message.indexOf('Terlalu') === 0 ? e.message : 'Koneksi gagal. Periksa internet lalu coba lagi.', 'err');
         });
   }

   function tampil(p) {
      var r = p.rapor, o = r.orang;
      $('pv-nama').textContent = o.nama || p.orang.nama || '—';
      $('pv-perusahaan').textContent = o.perusahaan || p.orang.perusahaan || '—';
      $('pv-pja').textContent = r.pja.nama + (r.pja.site ? ' · ' + r.pja.site : '');
      $('pv-sampai').textContent = tgl(r.periode.sampai);
      var sel = $('pja-pilih');
      if (p.daftarPja.length > 1) {
         sel.innerHTML = p.daftarPja.map(function (x) { return '<option value="' + esc(x.id) + '"' + (String(x.id) === String(r.pja.id) ? ' selected' : '') + '>' + esc(x.nama + (x.site ? ' · ' + x.site : '')) + '</option>'; }).join('');
         $('pja-pilih-wrap').style.display = '';
      } else {
         $('pja-pilih-wrap').style.display = 'none';
      }
      $('identitas').style.display = '';
      performa(r);
      coverage(r.coverage);
      personilPja(r.personilPja);
      temuan(r.temuan);
      belum(r);
      $('hasil').classList.add('is-visible');
      langkah(3);
   }

   function performa(r) {
      // Status sama dengan kartu Beranda PJA (gabungan antar detail lokasi): Terkontrol / Ada Gap / Open Risk.
      var u = r.ringkas.utama;
      var awal = r.periode.minggu;
      $('periode').textContent = 'Minggu ' + tglPendek(awal) + ' – ' + tglPendek(geser(awal, 6)) + (r.periode.berjalan ? ' (berjalan)' : '');
      $('skor').textContent = pct(u.idk, u.tot);
      $('skor').style.color = !u.tot ? 'var(--muted)' : u.idk / u.tot >= 0.6 ? 'var(--ok)' : u.idk / u.tot >= 0.3 ? 'var(--part)' : 'var(--bm)';
      $('skor-ket').innerHTML = 'bahaya-risiko <b>Significant + High</b> teridentifikasi &amp; terkontrol menurut SAP<br>'
         + fmt(u.idk) + ' dari ' + fmt(u.tot) + ' bahaya · ' + fmt(r.pja.dl) + ' detail lokasi · ' + fmt(r.pja.personil) + ' personil';
      var bagian = [['ok', u.idk, 'Teridentifikasi & Terkontrol', 'terdeteksi SAP, tidak bermasalah'], ['part', u.idg, 'Teridentifikasi - Ada Gap', 'belum closed / berulang / OAK Stop'], ['bm', u.tid, 'Tidak Teridentifikasi (Open Risk)', 'tanpa laporan SAP']];
      $('bar').innerHTML = bagian.map(function (b) { return '<i style="width:' + (u.tot ? (100 * b[1] / u.tot).toFixed(2) : 0) + '%;background:var(--' + b[0] + ')"></i>'; }).join('');
      $('bar').setAttribute('aria-label', bagian.map(function (b) { return b[2] + ' ' + pct(b[1], u.tot); }).join(', '));
      $('legenda').innerHTML = bagian.map(function (b) { return '<div class="leg c-' + b[0] + '"><span>' + esc(b[2]) + '</span><b>' + fmt(b[1]) + '</b><em>' + pct(b[1], u.tot) + ' · ' + b[3] + '</em></div>'; }).join('')
         + '<div class="chips" style="grid-column:1/-1"><span class="chip" style="background:#f5effb;color:#7e3fb3" title="Tidak teridentifikasi, tetapi pernah terkait insiden 12 bulan terakhir">Risiko laten: ' + fmt(u.laten) + '</span>'
         + '<span class="chip chip-ok" title="Teridentifikasi & terkontrol dan risiko residual HIRA lebih rendah dari risiko awal">Risiko turun kategori: ' + fmt(u.turun) + '</span></div>';

      $('tbl-level').innerHTML = ['Significant', 'High', 'Medium', 'Low'].map(function (l) {
         var x = r.ringkas[l];
         if (!x || !x.tot) return '';
         return '<tr><td>' + lv(l) + '</td><td class="r" data-label="Bahaya">' + fmt(x.tot) + '</td><td class="r" data-label="Terkontrol"><b>' + fmt(x.idk) + '</b> <span style="color:var(--muted)">' + pct(x.idk, x.tot) + '</span></td><td class="r" data-label="Ada Gap">' + fmt(x.idg) + '</td><td class="r" data-label="Open Risk">' + fmt(x.tid) + '</td></tr>';
      }).join('') || '<tr><td colspan="5" style="color:var(--muted)">Belum ada baris baseline untuk PJA ini.</td></tr>';
   }

   // Tabel panjang (coverage, personil) dilipat: hanya BARIS_RINGKAS baris teratas, tombol untuk menampilkan semua.
   var BARIS_RINGKAS = 5;
   var kelasLipat = function (i) { return i >= BARIS_RINGKAS ? ' class="lebih"' : ''; };
   var teksLipat = function (buka, n, satuan) {
      return buka ? '<span class="material-symbols-outlined">expand_less</span> Sembunyikan, tampilkan ' + BARIS_RINGKAS + ' teratas'
         : '<span class="material-symbols-outlined">expand_more</span> Lihat semua ' + fmt(n) + ' ' + satuan;
   };
   /** Setelah tabel diisi: lipat lagi, tombol hanya muncul bila baris > BARIS_RINGKAS. */
   function lipat(tbodyId, btnId, n, satuan) {
      var btn = $(btnId);
      $(tbodyId).classList.add('tutup');
      btn.hidden = n <= BARIS_RINGKAS;
      btn.dataset.n = n;
      btn.dataset.satuan = satuan;
      btn.setAttribute('aria-expanded', 'false');
      btn.innerHTML = teksLipat(false, n, satuan);
   }
   function pasangLipat(btnId, tbodyId) {
      $(btnId).addEventListener('click', function () {
         var buka = $(tbodyId).classList.toggle('tutup') === false;
         this.setAttribute('aria-expanded', String(buka));
         this.innerHTML = teksLipat(buka, +this.dataset.n, this.dataset.satuan);
      });
   }
   function ringkas(id, isi) {
      $(id).innerHTML = isi.map(function (x) { return '<div><span>' + x[0] + '</span><b>' + x[1] + '</b><em>' + x[2] + '</em></div>'; }).join('');
   }

   /** Coverage area: detail lokasi PJA yang dilaporkan SAP (jendela hari) dan porsi laporan oleh tim PJA sendiri. */
   function coverage(c) {
      if (!c) { $('cov-ringkas').innerHTML = ''; $('cov-tbl').innerHTML = ''; return; }
      // Per minggu Minggu–Sabtu (sama dengan Performa PJA); snapshot lama: jendela hari.
      $('cov-n').textContent = c.perMinggu ? 'Minggu ' + tglPendek(c.minggu) + ' – ' + tglPendek(geser(c.minggu, 6)) : c.jendela + ' hari terakhir';
      ringkas('cov-ringkas', [
         ['Detail lokasi terlapor', pct(c.dlAda, c.dl), fmt(c.dlAda) + ' dari ' + fmt(c.dl) + ' detail lokasi ada laporan SAP'],
         ['Dilaporkan tim PJA', pct(c.dlTim, c.dl), fmt(c.dlTim) + ' detail lokasi dilaporkan personil PJA ini'],
         ['Laporan di area PJA', fmt(c.laporan), fmt(c.laporanTim) + ' oleh tim PJA (' + pct(c.laporanTim, c.laporan) + ')'],
         ['Tanpa laporan', fmt(c.dl - c.dlAda), 'detail lokasi perlu dikunjungi'],
      ]);
      $('cov-tbl').innerHTML = c.daftar.map(function (d, i) {
         var porsi = d.semua ? '<div class="mini" title="Tim PJA ' + pct(d.tim, d.semua) + ' · luar PJA ' + pct(d.semua - d.tim, d.semua) + '"><i style="width:' + (100 * d.tim / d.semua).toFixed(1) + '%;background:var(--ok)"></i><i style="width:' + (100 * (d.semua - d.tim) / d.semua).toFixed(1) + '%;background:#93c5fd"></i></div>' : '<span class="chip chip-bm">tanpa laporan</span>';
         return '<tr' + kelasLipat(i) + '><td>' + esc(d.detlok || '–') + '<small>' + esc(d.lokasi) + (d.grup ? ' · ' + esc(d.grup) : '') + '</small></td><td class="r" data-label="Laporan">' + fmt(d.semua) + '</td><td class="r" data-label="Oleh tim PJA">' + fmt(d.tim) + (d.semua ? ' <span class="pecah">' + pct(d.tim, d.semua) + '</span>' : '') + '</td><td data-label="Porsi">' + porsi + '</td></tr>';
      }).join('') || '<tr><td colspan="4" style="color:var(--muted)">Belum ada detail lokasi untuk PJA ini.</td></tr>';
      lipat('cov-tbl', 'cov-lihat', c.daftar.length, 'detail lokasi');
      $('cov-more').innerHTML = (c.daftar.length > BARIS_RINGKAS ? 'Ditampilkan ' + BARIS_RINGKAS + ' detail lokasi yang paling perlu perhatian (tanpa laporan / tanpa laporan tim PJA didahulukan). ' : '')
         + 'Porsi: <span style="color:var(--ok);font-weight:700">■</span> oleh tim PJA (personil PJA ini + PJA Mitra-nya) · <span style="color:#93c5fd;font-weight:700">■</span> dari luar PJA.';
   }

   var JENIS = [['coach', 'Coaching'], ['obs', 'OBS/OAK'], ['ins', 'Inspeksi'], ['hzr', 'Hazard']];
   /** Pencapaian SAP personil PJA: laporan 14 hari + BeARC minggu terakhir (target vs realisasi). */
   function personilPja(p) {
      if (!p) { $('ps-ringkas').innerHTML = ''; $('ps-tbl').innerHTML = ''; return; }
      $('ps-n').textContent = fmt(p.total) + ' personil';
      ringkas('ps-ringkas', [
         ['Personil PJA', fmt(p.total), fmt(p.bc) + ' BC · ' + fmt(p.total - p.bc) + ' Mitra'],
         ['Aktif lapor 7 hari', fmt(p.aktif7), fmt(p.tanpaLaporan) + ' tanpa laporan 14 hari'],
         ['Rata-rata %SAP', p.rataPersen == null ? '–' : p.rataPersen.toLocaleString('id-ID') + '%', fmt(p.capai) + ' dari ' + fmt(p.adaBearc) + ' mencapai 100%'],
         ['Banned SAP', fmt(p.banned), 'minggu BeARC terakhir'],
      ]);
      // Kelompok: PJA BC (selalu terbuka) → tiap PJA Mitra Kerja + personilnya (tertutup, kecuali yang memuat "Anda").
      var grup = p.grup || [{ nama: '', utama: true }], idxGrup = {}, grupLama = null, html = '';
      grup.forEach(function (g, i) { idxGrup[g.utama ? '' : g.nama] = i; });
      var bukaAwal = {};
      p.daftar.forEach(function (o) { if (o.saya) bukaAwal[idxGrup[o.grup || ''] || 0] = true; });
      var judul = function (g, i) {
         var buka = g.utama || !!bukaAwal[i];
         return '<tr class="grp' + (g.utama ? ' utama' : '') + '"><td colspan="6"><button type="button" class="grp-btn" data-g="' + i + '" aria-expanded="' + buka + '"' + (g.utama ? ' disabled' : '') + '>'
            + '<span class="chip ' + (g.utama ? 'chip-brand' : 'chip-muted') + '">' + (g.utama ? 'PJA BC' : 'PJA Mitra Kerja') + '</span><b>' + esc(g.nama) + '</b>'
            + '<em>' + fmt(g.n) + ' personil · ' + fmt(g.laporan) + ' laporan 14 hari · ' + fmt(g.aktif7) + ' aktif 7 hari</em>'
            + (g.utama ? '' : '<span class="material-symbols-outlined">expand_more</span>') + '</button></td></tr>';
      };
      p.daftar.forEach(function (o) {
         var gi = idxGrup[o.grup || ''] || 0;
         if (gi !== grupLama) { html += judul(grup[gi], gi); grupLama = gi; }
         html += baris(o, gi, !grup[gi].utama && !bukaAwal[gi]);
      });
      $('ps-tbl').innerHTML = html || '<tr><td colspan="6" style="color:var(--muted)">Tidak ada personil terdaftar.</td></tr>';
      var nChild = grup.filter(function (g) { return !g.utama; }).length, btn = $('ps-lihat');
      btn.hidden = nChild === 0;
      btn.dataset.nChild = nChild;
      teksSemuaChild();
   }

   function baris(o, gi, sembunyi) {
         var b = o.bearc;
         var tr = !b ? '<span class="pecah">–</span>' : JENIS.filter(function (j) { return b.target[j[0]] || b.real[j[0]]; }).map(function (j) {
            var ok = b.real[j[0]] >= b.target[j[0]];
            return '<span class="pecah" style="color:' + (ok ? '#047857' : '#b91c1c') + '">' + j[1] + ' ' + fmt(b.real[j[0]]) + '/' + fmt(b.target[j[0]]) + '</span>';
         }).join('<br>') || '<span class="pecah">tanpa target</span>';
         var status = !b ? '<span class="chip chip-muted">Tidak ada data</span>' : b.banned ? '<span class="chip chip-bm">Banned SAP</span>'
            : b.persen != null && b.persen >= 100 ? '<span class="chip chip-ok">Tercapai</span>' : '<span class="chip chip-muted">Belum tercapai</span>';
         var info = [o.perusahaan, o.bc ? 'BC' : 'Mitra' + (o.pjaMitra ? ' · ' + o.pjaMitra : ''), o.peran].filter(Boolean).join(' · ');
         return '<tr class="' + (o.saya ? 'saya' : '') + '" data-g="' + gi + '"' + (sembunyi ? ' hidden' : '') + '><td><b>' + esc(o.nama || '–') + '</b>' + (o.saya ? ' <span class="chip chip-brand">Anda</span>' : '') + '<small>' + esc(info) + '</small></td>'
            + '<td class="r" data-label="SAP 14 hari"><b>' + fmt(o.tot) + '</b><small>' + o.aktif + '/14 hari aktif</small></td><td class="r" data-label="7 hari">' + (o.tot7 ? fmt(o.tot7) : '<span style="color:var(--bm)">0</span>') + '</td>'
            + '<td class="r" data-label="%SAP BeARC">' + (!b || b.persen == null ? '–' : Math.round(b.persen) + '%') + '</td><td data-label="Target vs realisasi">' + tr + '</td><td data-label="Status">' + status + '</td></tr>';
   }

   /** Buka / tutup personil satu PJA Mitra Kerja. */
   function bukaGrup(gi, buka) {
      var tb = $('ps-tbl'), btn = tb.querySelector('.grp-btn[data-g="' + gi + '"]');
      if (!btn || btn.disabled) return;
      btn.setAttribute('aria-expanded', String(buka));
      tb.querySelectorAll('tr[data-g="' + gi + '"]').forEach(function (tr) { tr.hidden = !buka; });
   }
   function teksSemuaChild() {
      var btn = $('ps-lihat'), semuaBuka = ![].some.call($('ps-tbl').querySelectorAll('.grp-btn:not([disabled])'), function (b) { return b.getAttribute('aria-expanded') !== 'true'; });
      btn.setAttribute('aria-expanded', String(semuaBuka));
      btn.innerHTML = semuaBuka ? '<span class="material-symbols-outlined">expand_less</span> Tutup semua PJA Mitra Kerja'
         : '<span class="material-symbols-outlined">expand_more</span> Buka semua ' + fmt(+btn.dataset.nChild) + ' PJA Mitra Kerja';
   }

   function temuan(t) {
      $('temuan-n').textContent = fmt(t.total) + ' open';
      $('temuan').innerHTML = t.daftar.length ? t.daftar.map(function (x) {
         return '<div class="item"><div class="item-top"><span class="chip chip-muted">' + esc(x.jenis) + '</span><span>' + tgl(x.tanggal) + '</span>'
            + (x.milikSaya ? '<span class="chip chip-brand">Laporan Anda</span>' : '')
            + (x.task ? '<span class="chip chip-brand" title="Nomor tasklist SAP">Task ' + esc(x.task) + '</span>' : '')
            + (x.janji ? (x.lewat ? '<span class="chip chip-bm">Lewat janji ' + tglPendek(x.janji) + '</span>' : '<span>janji ' + tglPendek(x.janji) + '</span>') : '')
            + '<span style="margin-left:auto">' + esc(x.status) + '</span></div>'
            + '<div class="item-judul">' + esc(x.ket) + (x.subket ? ' · ' + esc(x.subket) : '') + '</div>'
            + (x.deskripsi ? '<div class="item-sub">' + esc(x.deskripsi) + '</div>' : '')
            + '<div class="item-top"><span class="material-symbols-outlined" style="font-size:16px">location_on</span>' + esc(x.lokasi || '–') + '</div></div>';
      }).join('') : '<div class="kosong">Tidak ada temuan Hazard/Inspeksi yang masih open di area PJA ini.</div>';
      $('temuan-more').textContent = t.total > t.daftar.length ? 'Menampilkan ' + t.daftar.length + ' temuan terbaru dari ' + fmt(t.total) + '.' : '';
   }

   function daftarAkt(data, kosong, masalah) {
      if (!data.total) return '<div class="kosong">' + kosong + '</div>';
      return data.aktivitas.map(function (a, i) {
         return '<details class="akt"' + (i === 0 ? ' open' : '') + '><summary><span>' + esc(a.nama || 'Aktivitas tanpa nama') + '</span><em>' + a.baris.length + ' bahaya</em></summary><ul>'
            + a.baris.map(function (b) {
               return '<li>' + lv(b.level) + ' ' + esc(b.bahaya) + (b.sub && b.sub !== a.nama ? ' <span style="color:var(--muted)">· ' + esc(b.sub) + '</span>' : '')
                  + (b.insiden ? ' <span class="chip chip-bm">pernah insiden</span>' : '')
                  + (masalah && b.masalah.length ? ' <span class="chip chip-muted">' + esc(b.masalah.join(', ')) + '</span>' : '') + '</li>';
            }).join('') + '</ul></details>';
      }).join('');
   }

   /** Daftar label master (satu jenis: Observasi/OAK/Ketidaksesuaian) jadi isi satu sel kolom "Item Sumber ...". */
   function itemSumber(daftar) {
      return daftar && daftar.length
         ? daftar.map(function (x) { return '• ' + esc(x); }).join('<br>')
         : '<span style="color:var(--muted)">–</span>';
   }

   /**
    * Open Risk: tabel rinci per bahaya-risiko — KHUSUS tabel ini (keputusan user 4 Des 2026), baris TIDAK
    * dikelompokkan per Aktivitas HIRA lagi (aktivitas/sub aktivitas tidak ditampilkan sama sekali): yang
    * mau dilihat orang di sini adalah lewat mana bahaya ini bisa dilaporkan (Item Sumber Observasi/OAK/
    * Ketidaksesuaian), bukan ada di aktivitas HIRA mana. data.aktivitas (dari DrmRaporPja::barisStatus,
    * dikelompokkan per aktivitas untuk tabel lain yang masih pakai pengelompokan itu) diratakan di sini jadi
    * satu daftar baris saja.
    */
   function tabelBelumAkt(data, kosong) {
      if (!data.total) return '<div class="kosong">' + kosong + '</div>';
      var baris = [].concat.apply([], data.aktivitas.map(function (a) { return a.baris; }));
      return '<div class="tbl-wrap" style="padding:.5rem .9rem .85rem"><table class="tbl-kartu"><thead><tr>'
         + '<th style="min-width:200px">Bahaya-risiko</th><th>Risiko awal</th><th>Risiko residual</th><th>Risiko menurut identifikasi SAP</th><th style="min-width:220px">Pengendalian yang ada</th>'
         + '<th style="min-width:180px">Item Sumber Observasi <small>(label master)</small></th><th style="min-width:180px">Item Sumber OAK <small>(label master)</small></th><th style="min-width:180px">Item Sumber Ketidaksesuaian <small>(label master)</small></th>'
         + '</tr></thead><tbody>' + baris.map(function (b) {
            var lapor = b.lapor || { obs: [], oak: [], ket: [] };
            return '<tr>'
               + '<td data-label="Bahaya-risiko"><b>' + esc(b.bahaya) + '</b>' + (b.potensi ? '<small>' + esc(b.potensi) + '</small>' : '')
               + (b.insiden ? '<br><span class="chip chip-bm" style="margin-top:.25rem">pernah insiden</span>' : '') + '</td>'
               + '<td data-label="Risiko awal">' + lv(b.n1 || b.level) + '<small>' + esc(b.k1) + ' × ' + esc(b.c1) + '</small></td>'
               + '<td data-label="Risiko residual">' + (b.n2 ? lv(b.n2) + '<small>' + esc(b.k2) + ' × ' + esc(b.c2) + '</small>' : '<span style="color:var(--muted)">–</span>') + '</td>'
               + '<td data-label="Risiko menurut identifikasi SAP">' + lv(b.n1 || b.level) + ' <span class="chip chip-bm">Tidak teridentifikasi</span></td>'
               + '<td data-label="Pengendalian yang ada">' + (b.kontrol.length ? b.kontrol.map(function (x) { return '• ' + esc(x); }).join('<br>') : '<span style="color:var(--muted)">tidak tercatat di HIRA</span>') + '</td>'
               + '<td data-label="Item Sumber Observasi (label master)">' + itemSumber(lapor.obs) + '</td>'
               + '<td data-label="Item Sumber OAK (label master)">' + itemSumber(lapor.oak) + '</td>'
               + '<td data-label="Item Sumber Ketidaksesuaian (label master)">' + itemSumber(lapor.ket) + '</td>'
               + '</tr>';
         }).join('') + '</tbody></table></div>';
   }

   /** Kartu gabungan Ada Gap (+ temuan SAP open) & Open Risk; rincian tampil saat kartunya diklik. */
   function belum(r) {
      var u = r.ringkas.utama, tutupIkon = '<i><span class="material-symbols-outlined" style="font-size:16px">expand_more</span> Lihat rincian</i>';
      $('st-gap').innerHTML = '<span>Teridentifikasi - Ada Gap</span><b>' + fmt(r.gap.total) + '</b><em>' + pct(r.gap.total, u.tot) + ' · belum closed / berulang / OAK Stop · ' + fmt(r.temuan.total) + ' temuan open</em>' + tutupIkon;
      $('st-open').innerHTML = '<span>Tidak Teridentifikasi (Open Risk)</span><b>' + fmt(r.belum.total) + '</b><em>' + pct(r.belum.total, u.tot) + ' · tanpa laporan SAP</em>' + tutupIkon;
      var tampilBelum = r.belum.aktivitas.reduce(function (s, a) { return s + a.baris.length; }, 0);
      $('belum').innerHTML = tabelBelumAkt(r.belum, 'Semua bahaya-risiko Significant/High sudah teridentifikasi laporan SAP minggu ini.');
      $('belum-more').textContent = r.belum.total > tampilBelum ? 'Menampilkan ' + tampilBelum + ' dari ' + fmt(r.belum.total) + ' baris (prioritas: Significant dan yang pernah insiden).' : '';
      $('gap').innerHTML = daftarAkt(r.gap, 'Tidak ada bahaya-risiko Significant/High yang ada gap minggu ini.', true);
      pilihStatus(null);
   }

   /** Buka satu panel rincian (null = tutup semua). Klik kartu yang sedang terbuka menutupnya. */
   function pilihStatus(id) {
      ['st-gap', 'st-open'].forEach(function (k) {
         var btn = $(k), buka = k === id;
         btn.setAttribute('aria-expanded', String(buka));
         $(btn.dataset.panel).hidden = !buka;
         var ikon = btn.querySelector('i');
         if (ikon) ikon.innerHTML = '<span class="material-symbols-outlined" style="font-size:16px">' + (buka ? 'expand_less' : 'expand_more') + '</span> ' + (buka ? 'Tutup rincian' : 'Lihat rincian');
      });
      $('st-hint').hidden = id !== null;
   }

   pasangLipat('cov-lihat', 'cov-tbl');
   $('ps-tbl').addEventListener('click', function (e) {
      var btn = e.target.closest('.grp-btn');
      if (!btn || btn.disabled) return;
      bukaGrup(btn.dataset.g, btn.getAttribute('aria-expanded') !== 'true');
      teksSemuaChild();
   });
   $('ps-lihat').addEventListener('click', function () {
      var buka = this.getAttribute('aria-expanded') !== 'true';
      $('ps-tbl').querySelectorAll('.grp-btn:not([disabled])').forEach(function (b) { bukaGrup(b.dataset.g, buka); });
      teksSemuaChild();
   });
   ['st-gap', 'st-open'].forEach(function (k) {
      $(k).addEventListener('click', function () { pilihStatus(this.getAttribute('aria-expanded') === 'true' ? null : k); });
   });
   $('form-cari').addEventListener('submit', function (e) { e.preventDefault(); cari(); });
   $('pja-pilih').addEventListener('change', function (e) { if (sidAktif) cari(e.target.value); });
   if ($('sid').value.trim()) cari();
})();
</script>
</body>
</html>
