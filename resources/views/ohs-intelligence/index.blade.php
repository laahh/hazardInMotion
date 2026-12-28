<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#102d36"><title>OHS Intelligence Center</title><style>
:root{--bg:#f0f4f5;--panel:#fff;--ink:#172f37;--muted:#60767d;--line:#dce6e8;--teal:#087d70;--tealbg:#e3f3ef;--amber:#9a580a;--amberbg:#fff2db;--red:#b53339;--redbg:#fdebed;--nav:#102d36;--shadow:0 2px 12px #122f3608;--r:15px;color-scheme:light}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.48 system-ui,-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif}body.dark{--bg:#0d1c24;--panel:#142b35;--ink:#e4f0f2;--muted:#a5bfc5;--line:#2d4852;--teal:#79dbbf;--tealbg:#1c473f;--amber:#ffcd8a;--amberbg:#493822;--red:#ffb2b3;--redbg:#502e34;--nav:#0c232d;color-scheme:dark}button,select,input{font:inherit;color:inherit}button{cursor:pointer}button:focus-visible,select:focus-visible,input:focus-visible{outline:3px solid #41b8a7;outline-offset:2px}button{border:1px solid var(--line);background:var(--panel);border-radius:10px;padding:9px 12px;font-weight:650;min-height:40px}button:hover{border-color:var(--teal)}button.primary{background:var(--teal);color:white;border-color:var(--teal)}body.dark button.primary{color:#102d36}.shell{max-width:1320px;margin:auto;padding:0 24px}.top{background:var(--bg);padding:20px 0 4px}.headcard{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);padding:20px 22px}.accesspill{display:inline-flex;align-items:center;gap:6px;background:var(--tealbg);color:var(--teal);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.05em;padding:6px 12px;border-radius:20px;margin-bottom:14px}.brand{display:flex;gap:12px;align-items:center}.mark{width:44px;height:44px;flex:none;background:var(--tealbg);border-radius:13px;display:grid;place-items:center;color:var(--teal)}.mark svg{width:25px;height:25px}.brand h1{margin:0;font-size:25px;letter-spacing:-.6px;line-height:1.15;color:var(--ink)}.tools{display:flex;align-items:center;gap:7px}.tools .iconbtn{width:42px;padding:0;font-size:17px}.headdesc{color:var(--muted);font-size:13px;line-height:1.6;margin:14px 0 0;max-width:760px}.navigation{position:sticky;top:0;z-index:12;background:var(--bg);padding:12px 0 8px}.switch{display:grid;grid-template-columns:1fr 1fr;gap:5px;background:var(--panel);border:1px solid var(--line);border-radius:13px;padding:5px;box-shadow:var(--shadow)}.switch button{border:0;background:transparent;color:var(--muted);text-align:center;padding:10px 6px;min-height:45px}.switch button.active{background:var(--nav);color:white}.switch small{display:block;font-weight:400;font-size:11px;opacity:.8}.main{padding-top:12px;padding-bottom:42px}.intro{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}.intro h2{margin:0;font-size:24px;letter-spacing:-.6px}.intro p{margin:3px 0 0;color:var(--muted);font-size:12px}.filters{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.field{display:flex;flex-direction:column;gap:4px;min-width:0}.field label{font-size:10px;text-transform:uppercase;letter-spacing:.065em;color:var(--muted);font-weight:700}.field select,.field input{border:1px solid var(--line);background:var(--panel);padding:9px 10px;border-radius:9px;min-height:41px;min-width:0;max-width:100%}.field input{width:220px}.panel{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);min-width:0;padding:16px;margin-bottom:12px}#workspace{scroll-margin-top:78px}.panel h3{font-size:16px;margin:0;letter-spacing:-.2px}.panelhead{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:13px}.caption,.muted{color:var(--muted);font-size:12px}.small{font-size:11px}.kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:12px}.kpi{position:relative;min-width:0;min-height:112px;border:1px solid var(--line);background:var(--panel);border-radius:13px;text-align:left;padding:12px;display:flex;flex-direction:column;gap:5px;box-shadow:var(--shadow)}.kpi.active{border:2px solid var(--teal);padding:11px}.kpi .label{font-size:11px;color:var(--muted);font-weight:700}.kpi .num{font-size:27px;font-weight:760;letter-spacing:-1px;line-height:1.1;font-variant-numeric:tabular-nums}.kpi .desc{font-size:11px;color:var(--muted);font-weight:450;line-height:1.25}.kpi .link{margin-top:auto;font-size:10px;color:var(--teal)}.teal{color:var(--teal)}.red{color:var(--red)}.amber{color:var(--amber)}.split{display:grid;grid-template-columns:1.4fr 1fr;gap:12px;align-items:start}.mini-bars{display:grid;gap:9px}.barrow{display:grid;grid-template-columns:54px 1fr 56px;gap:8px;align-items:center;font-size:12px}.barrow button{border:0;padding:0;min-height:24px;background:none;text-align:left;font-size:12px;color:var(--teal)}.track{height:8px;border-radius:8px;background:var(--line);overflow:hidden}.track i{display:block;height:100%;background:var(--teal);border-radius:8px}.track i.low{background:#d18941}.matrix,.tablewrap{overflow-x:auto;max-width:100%;border:1px solid var(--line);border-radius:11px}.matrix th{text-align:center;vertical-align:middle}.matrix th.grouphead{font-size:11px;color:var(--teal);background:var(--tealbg);font-weight:800}.matrix td{text-align:center}.matrix td:first-child{text-align:left}.matrix th[colspan]{border-left:1px solid var(--line)}.matrix td:nth-child(2),.matrix td:nth-child(6),.matrix td:nth-child(9),.matrix td:nth-child(12),.matrix td:nth-child(15),.matrix td:nth-child(16),.matrix td:nth-child(17){border-left:1px solid var(--line)}.matrix tbody tr:nth-child(even) td{background:var(--bg)}.matrix tbody tr:hover td{background:var(--tealbg)}.matrix tbody tr td:first-child{background:var(--panel)!important;font-weight:700}.matrix tbody tr{transition:background .12s}table{border-collapse:collapse;width:100%;font-size:12px;text-align:left}th{color:var(--muted);background:var(--bg);font-size:10px;text-transform:uppercase;letter-spacing:.04em;font-weight:750;white-space:nowrap}td,th{padding:10px 11px;border-bottom:1px solid var(--line);vertical-align:top}tr:last-child td{border:0}td.num{text-align:right;font-variant-numeric:tabular-nums}td button.textbtn{padding:0;min-height:0;border:0;background:transparent;text-align:left;color:var(--teal);font-size:inherit;overflow-wrap:anywhere}td strong{font-weight:700}td .cellnote{display:block;color:var(--muted);font-size:11px;margin-top:2px}.heat{display:inline-block;min-width:48px;border-radius:5px;padding:3px 5px;text-align:center;background:var(--tealbg);color:var(--teal);font-weight:700}.heat.warn{background:var(--amberbg);color:var(--amber)}.heat.bad{background:var(--redbg);color:var(--red)}.heat.na{background:var(--bg);color:var(--muted)}.chips{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.chip{font-size:12px;border-radius:9px;padding:8px 10px;min-height:38px;font-weight:600}.chip.active{background:var(--tealbg);border-color:var(--teal);color:var(--teal)}.chip em{font-style:normal;margin-left:5px;font-size:10px;opacity:.8}.note{padding:9px 12px;border-radius:9px;background:var(--bg);color:var(--muted);font-size:12px;margin:10px 0}.summarygrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin-bottom:12px;align-items:stretch}.stat{padding:10px;border:1px solid var(--line);border-radius:10px;min-width:0;display:flex;flex-direction:column;gap:6px}.stat b{font-size:22px;line-height:1.25;letter-spacing:-.5px;margin-top:auto}.stat span{font-size:11px;color:var(--muted);line-height:1.3;min-height:2.6em}.status{display:inline-flex;align-items:center;gap:4px;white-space:nowrap;overflow-wrap:normal;font-size:10px;font-weight:700;border-radius:6px;padding:4px 7px;background:var(--tealbg);color:var(--teal)}.status.alert{background:var(--redbg);color:var(--red)}.status.warn{background:var(--amberbg);color:var(--amber)}.pager{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:12px;font-size:12px;color:var(--muted)}.pager .buttons{display:flex;gap:6px}.pager button{font-size:12px;padding:6px 10px;min-height:34px}.pager button:disabled{opacity:.4;cursor:default}.prioritystrip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}.prio{border:1px solid var(--line);background:var(--panel);border-radius:12px;padding:12px;text-align:left;min-width:0}.prio b{font-size:25px;display:block;color:var(--red);line-height:1.2}.prio span{font-size:12px;color:var(--muted)}.actionfilters{display:grid;grid-template-columns:1fr 1fr 1.4fr auto;gap:8px;align-items:end;margin-bottom:12px}.actionfilters .field input{width:100%}.queue{display:grid;gap:8px}.actionrow{display:grid;grid-template-columns:124px minmax(0,1fr) minmax(0,1fr) 140px 32px;align-items:center;gap:12px;border:1px solid var(--line);border-left:3px solid var(--amber);border-radius:10px;padding:11px 12px;background:var(--panel);cursor:pointer}.actionrow.p1{border-left-color:var(--red)}.actionrow .title{font-weight:730;overflow-wrap:anywhere}.actionrow .req{font-weight:620;font-size:12px;overflow-wrap:anywhere}.actionrow .due{font-size:11px;color:var(--muted);overflow-wrap:anywhere}.actionrow .site{font-size:12px;font-weight:750}.actionrow .module{font-size:10px;color:var(--muted)}.actionrow .arrow{border:0;background:var(--bg);border-radius:8px;padding:5px;min-height:32px}.actionrow:focus-visible{outline:2px solid var(--teal)}.empty{text-align:center;padding:28px 12px;color:var(--muted)}.bottomnote{color:var(--muted);font-size:11px;margin:12px 0;line-height:1.5}.overlay{position:fixed;inset:0;background:#07191f80;z-index:50;display:none;justify-content:flex-end}.overlay.open{display:flex}.drawer{width:min(560px,100%);height:100%;overflow:auto;background:var(--panel);padding:22px;box-shadow:-8px 0 30px #0002}.drawerheader{display:flex;gap:12px;align-items:start;justify-content:space-between;margin-bottom:15px}.drawerheader h2{font-size:20px;margin:5px 0;overflow-wrap:anywhere}.drawerheader button{flex:none}.detailgrid{display:grid;grid-template-columns:1fr 1fr;gap:9px}.detailgrid div{background:var(--bg);border-radius:9px;padding:10px;min-width:0;overflow-wrap:anywhere}.detailgrid label{display:block;font-size:10px;color:var(--muted);text-transform:uppercase;margin-bottom:3px}.detailgrid b{font-size:13px}.callout{padding:12px;background:var(--tealbg);border-left:3px solid var(--teal);border-radius:8px;margin:14px 0;font-size:13px}.wa{width:100%;min-height:340px;resize:vertical;border:1px solid var(--line);border-radius:9px;background:var(--bg);color:var(--ink);font:12px/1.5 ui-monospace,monospace;padding:12px;white-space:pre-wrap}.toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);padding:10px 16px;background:var(--nav);color:white;border-radius:10px;z-index:100;display:none;font-size:12px}.toast.show{display:block}.loadingstate{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;padding:70px 20px;color:var(--muted);font-size:13px;text-align:center}.spinner{width:38px;height:38px;border:4px solid var(--line);border-top-color:var(--teal);border-radius:50%;animation:ohsspin .8s linear infinite}@keyframes ohsspin{to{transform:rotate(360deg)}}.mobileonly{display:none}.advancedtoggle{display:none}
@media(max-width:900px){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.split{grid-template-columns:1fr}.actionrow{grid-template-columns:100px 1fr 1fr 100px 28px;gap:8px}.actionfilters{grid-template-columns:1fr 1fr}.actionfilters .field:nth-child(3){grid-column:1/-1}.actionfilters>button{grid-column:1/-1}}
@media(max-width:600px){body{font-size:13px}.shell{padding:0 12px}.top{padding:14px 0 4px}.headcard{padding:16px}.accesspill{margin-bottom:10px}.mark{width:35px;height:35px;border-radius:10px}.mark svg{width:21px;height:21px}.brand{gap:8px}.brand h1{font-size:18px}.tools{gap:4px}.tools button{padding:7px 8px;min-height:36px;font-size:11px}.tools .iconbtn{width:34px}.headdesc{font-size:12px;margin-top:10px}.navigation{padding:8px 0 5px}.switch button{font-size:12px;padding:8px 3px;min-height:40px}.switch small{font-size:10px}.main{padding-top:8px}.intro h2{font-size:20px}.intro p{font-size:11px}.intro{gap:8px}.intro .filters{width:100%}.intro .field{flex:1}.kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.kpi{min-height:95px;padding:10px}.kpi.active{padding:9px}.kpi .num{font-size:25px}.kpi .label{font-size:11px}.kpi .desc{font-size:10px}.panel{padding:12px;margin-bottom:9px;border-radius:12px}.panel h3{font-size:15px}.panelhead{margin-bottom:10px}.prioritystrip{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.prio{padding:10px}.prio b{font-size:23px}.prio span{font-size:11px}.matrix{overflow-x:auto}.matrix table{min-width:610px}.matrix{display:none}.sitecards{display:grid!important;grid-template-columns:1fr 1fr;gap:7px}.sitecard{border:1px solid var(--line);border-radius:9px;padding:9px;min-width:0;display:grid;gap:4px}.sitecard button{min-height:28px;background:transparent;border:0;padding:0;text-align:left;color:var(--teal);font-size:13px}.sitecard .pair{display:flex;justify-content:space-between;gap:4px;font-size:10px;color:var(--muted)}.sitecard .pair b{color:var(--ink);font-size:11px}.sitecard .pair b.red{color:var(--red)}.mobileonly{display:block}.tablewrap:not(.matrix){border:0;overflow:visible}.recordtable thead{display:none}.recordtable,.recordtable tbody,.recordtable tr,.recordtable td{display:block;width:100%}.recordtable tr{border:1px solid var(--line);border-radius:10px;margin-bottom:7px;padding:7px 10px;background:var(--panel)}.recordtable td{display:grid;grid-template-columns:91px minmax(0,1fr);gap:6px;border:0;padding:4px 0;text-align:left!important;overflow-wrap:anywhere}.recordtable td:before{content:attr(data-label);font-size:10px;font-weight:650;color:var(--muted);align-self:start}.recordtable td:first-child{font-size:13px}.recordtable td button{min-height:24px}.recordtable td>div,.recordtable td>span{min-width:0}.actionrow{grid-template-columns:1fr 36px;gap:5px 8px;padding:10px 11px}.actionrow .meta{grid-column:1/-1;display:flex;align-items:center;gap:6px;flex-wrap:wrap}.actionrow .meta .module{border-left:1px solid var(--line);padding-left:6px}.actionrow .titlebox{grid-column:1}.actionrow .req{grid-column:1/-1;background:var(--bg);border-radius:6px;padding:7px 8px;margin-top:2px}.actionrow .due{grid-column:1/-1;font-size:11px}.actionrow .arrow{grid-column:2;grid-row:2;min-height:34px}.actionrow .title{font-size:13px}.actionfilters{gap:7px;margin-bottom:8px}.actionfilters:not(.advanced) .advancedfield{display:none}.advancedtoggle{display:block;grid-column:1/-1;min-height:34px;padding:5px;font-size:11px}.actionfilters .field:nth-child(3){grid-column:1/-1}.chips{flex-wrap:nowrap;overflow-x:auto;padding-bottom:5px;scrollbar-width:thin}.chip{flex:none}.intro:has(#reset){align-items:center}.intro:has(#reset)>div{flex:1;min-width:0}.intro:has(#reset) #reset{font-size:11px;padding:6px 8px;min-height:34px}.prio{padding:8px 10px}.prio b{font-size:22px}.prio span{font-size:10.5px}.panelhead:has(#export)>div{flex:1;min-width:0}.panelhead:has(#export)>button{flex:none}.actionfilters .field select,.actionfilters input{width:100%;font-size:13px}.drawer{padding:16px;height:94%;align-self:flex-end;border-radius:18px 18px 0 0}.overlay{align-items:flex-end}.detailgrid{gap:6px}.detailgrid div{padding:9px}.summarygrid{grid-template-columns:repeat(2,minmax(0,1fr))}.chips{gap:5px}.chip{font-size:11px;padding:7px 9px}.pager{font-size:11px}.field input{width:100%}.panelhead .field{width:100%}.hidephone{display:none}.bottomnote{font-size:10px}.metricstack.four,.metricstack.three{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media print{.top,.navigation,.filters,.chips,.tools,.pager,.actionfilters,.overlay,.noprint{display:none!important}.panel,.kpi{break-inside:avoid;box-shadow:none}.shell{max-width:none;padding:0}.kpis{grid-template-columns:repeat(3,1fr)}body{background:white;color:black}}

.matrix table{table-layout:auto;width:100%;min-width:1180px}.matrix th{white-space:normal;text-transform:none;letter-spacing:0;font-size:12px;line-height:1.35;text-align:center;padding:9px 8px}.matrix th:first-child{width:76px;text-align:left}.matrix td{vertical-align:middle;padding:0;border-bottom:0}.matrix td:first-child{padding:7px 10px 7px 12px;white-space:nowrap}.matrix .heat{display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;height:100%;min-height:42px;white-space:normal;font-size:12px;padding:6px 7px;border-radius:0;line-height:1.35;margin:0}.metricstack{display:grid;gap:8px}.metricstack.two{grid-template-columns:repeat(2,minmax(0,1fr))}.metricstack.three{grid-template-columns:repeat(3,minmax(0,1fr))}.metricstack.four{grid-template-columns:repeat(4,minmax(0,1fr))}.metricstack .heat{border-radius:9px;padding:14px 10px}.metricstack .heat small{display:block;font-size:10px;font-weight:600}.heat .subval{display:block;font-size:10px;font-weight:500}.matrix .metricstack.three{grid-template-columns:1fr 1fr 1fr}.matrix .metricstack.two{grid-template-columns:1fr 1fr}.matrix .metricstack.three .heat{padding:6px 3px}.legend{display:flex;gap:7px;align-items:center;flex-wrap:wrap;margin-top:10px}.legend .heat{font-size:10px;padding:4px 7px}.insightlist{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.insight{border:1px solid var(--line);border-radius:10px;padding:11px;min-width:0}.insighthead{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:5px}.insighthead b{font-size:14px}.insight p{margin:5px 0;font-size:12px;overflow-wrap:anywhere}.insight .recommend{border-top:1px solid var(--line);padding-top:7px;margin-top:7px}.insight button{font-size:11px;min-height:32px;padding:5px 7px;margin-top:5px;color:var(--teal)}.matrix .textbtn{min-height:36px}.inlineinfo{margin-top:6px;font-size:11px;color:var(--muted)}.inlineinfo summary{cursor:pointer;color:var(--teal);font-weight:650;line-height:1.5}.inlineinfo p{margin:5px 0;overflow-wrap:anywhere}.flat-section{margin:0 0 12px}.flat-section .panelhead{margin-bottom:9px}.sitecard summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:5px 0;font-weight:750;font-size:14px}.sitecard summary::-webkit-details-marker{display:none}.sitecard summary:after{content:'+';color:var(--teal)}.sitecard[open] summary:after{content:'−'}.sitecard .metricsmobile{display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-top:8px}.sitecard .metricsmobile>div{min-width:0}.sitecard .metricsmobile label{font-size:11px;color:var(--muted);display:block;margin-bottom:4px}.sitecard .metricsmobile .heat{display:block;font-size:12px;padding:6px;white-space:normal}.sitecard .metricsmobile .metricstack.three{grid-template-columns:1fr 1fr 1fr}.sitecard .metricsmobile small,.sitecard .metricsmobile .subval{font-size:10px;display:block}.sitecard .metricsmobile .wide{grid-column:1/-1}.sitecard .metricsmobile .metricstack.two{grid-template-columns:1fr 1fr}
@media(max-width:1050px){.insightlist{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.matrix{display:none}.sitecards{display:grid!important;grid-template-columns:1fr;gap:7px}.sitecard{display:block;padding:10px 12px}.insightlist{grid-template-columns:1fr}.insight{padding:10px}.actionrow{grid-template-columns:1fr;gap:5px}.actionrow .meta,.actionrow .titlebox,.actionrow .req,.actionrow .due{grid-column:1/-1}.actionrow .meta{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.actionrow .req{padding:7px 8px;border-radius:6px;background:var(--bg)}.matrix .heat{font-size:12px}}@media(min-width:701px) and (max-width:900px){.actionrow{grid-template-columns:100px 1fr 1fr 110px}}

.sitepicker{display:grid;grid-template-columns:repeat(10,minmax(0,1fr));gap:6px;margin-top:8px}.sitepick{padding:10px 4px;text-align:center;min-height:44px;font-size:12px;overflow-wrap:anywhere}.sitepick.active{background:var(--nav);border-color:var(--nav);color:#fff}.sitepick small{display:block;font-size:10px;font-weight:500;opacity:.8}.sitepick:not(.active) small{color:var(--muted)}.actiontoolbar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:10px 0}.actiontoolbar .toolbarbuttons{display:flex;gap:6px;flex-wrap:wrap}.actiontoolbar button{font-size:12px;min-height:36px}.actionfilterflat{display:grid;grid-template-columns:1fr 1.4fr 1fr;gap:8px;margin-bottom:12px}.actionfilterflat .field input,.actionfilterflat select{width:100%}.flat-section .module-note{font-size:12px;color:var(--muted);margin:0 0 10px}.actiontable{table-layout:auto}.actiontable th{white-space:normal;font-size:11px;letter-spacing:0;text-transform:none}.actiontable td{font-size:12px;overflow-wrap:break-word}.actiontable td:first-child{font-weight:650}.actiontable td .subline{display:block;color:var(--muted);font-size:11px;font-weight:450;margin-top:4px}.flat-section .tablewrap{margin-bottom:0!important}.actioncount{font-size:12px;font-weight:650;color:var(--muted)}.actioncount.hot{color:var(--red)}.flat-section .empty{padding:9px 0;text-align:left;font-size:12px}.prioritystrip .prio.active{outline:2px solid var(--teal)}.prioritystrip .prio b.teal{color:var(--teal)}.actionheading{display:flex;align-items:center;justify-content:space-between;gap:8px}.actionheading h3{margin:0}.filter-hint{font-size:11px;color:var(--muted)}
@media(max-width:900px){.sitepicker{grid-template-columns:repeat(5,minmax(0,1fr))}.actionfilterflat{grid-template-columns:1fr 1fr}.actionfilterflat .field:nth-child(2){grid-row:2;grid-column:1/-1}}
@media(max-width:600px){.sitepicker{grid-template-columns:repeat(5,minmax(0,1fr));gap:5px}.sitepick{padding:7px 2px;font-size:11px;min-height:44px}.sitepick small{font-size:9px}.actiontoolbar{gap:6px}.actiontoolbar .toolbarbuttons{gap:5px}.actiontoolbar button{font-size:11px;padding:7px 9px}.actionfilterflat{gap:7px}.flat-section .panelhead{margin-bottom:7px}.flat-section .module-note{font-size:11px}.actioncount{font-size:11px}.actionheading h3{font-size:15px}}
.snapshotfields{display:grid;grid-template-columns:1fr;gap:8px}.snapshotfields select{width:100%}.headmeta{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid var(--line)}.headmeta .caption{line-height:1.45}.datefilter{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-left:auto}.datefilter input,.datefilter select{border:1px solid var(--line);background:var(--panel);padding:7px 10px;border-radius:10px;min-height:40px}.datefilter [hidden]{display:none}.datenotice{margin:0 0 12px;padding:11px 14px;border-radius:11px;background:var(--amberbg);color:var(--amber);font-size:12.5px;line-height:1.5}
@media(max-width:700px){.datefilter{width:100%;margin-left:0}.datefilter input{flex:1;min-width:150px}}
@media(min-width:1200px){.kpis{grid-template-columns:repeat(7,minmax(0,1fr))}}
</style></head><body>
<header class="top"><div class="shell"><div class="headcard"><span class="accesspill">&#128274; Tanpa Login</span><div class="brand"><div class="mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6Z"/><path d="m8 12 3 3 5-6"/></svg></div><h1>OHS Intelligence Center</h1></div><p class="headdesc">Ringkasan performa OHS terintegrasi lintas Line Up, Coverage Area, IKK &amp; OKK, Potential Banned, Closing SAP dan Rekomendasi Insiden.</p><div class="headmeta"><div class="caption" id="snapshotCaption">Menarik data langsung dari ClickHouse&hellip;</div><div class="datefilter noprint"><input type="date" id="dateSel" aria-label="Tanggal kerja" required min="{{ $earliestDate }}" max="{{ $workDate }}" value="{{ $workDate }}"><select id="shiftSel" aria-label="Shift"><option value="1" @selected($shift === 1)>Shift 1</option><option value="2" @selected($shift === 2)>Shift 2</option></select><button id="liveBtn" hidden>Kembali ke hari ini</button></div><div class="tools"><button class="noprint" id="refreshNow">Refresh Data</button><button id="waBtn">WA Brief</button><button class="iconbtn" id="theme" aria-label="Ubah tema">&#9680;</button></div></div></div></div></header>
<div class="shell"><nav class="navigation"><div class="switch"><button data-mode="executive" class="active">Executive Summary<small>Performance &amp; detail</small></button><button data-mode="action">Action &amp; Gap<small>Operational follow-up</small></button></div></nav><div class="datenotice" id="dateNotice" role="status" hidden></div><main class="main" id="main"></main><footer class="bottomnote">OHS Intelligence Center &middot; Snapshot ekstraksi OBDS read-only; cakupan dan freshness berbeda per sumber. Bukan live feed. Tidak terhubung ke OBDS/WhatsApp API. Tidak ada perubahan status yang dikirim ke sistem sumber. Lihat <code>docs/notifwa.md</code> untuk definisi tiap parameter.</footer></div>
<div class="overlay" id="overlay" aria-hidden="true"><aside class="drawer" role="dialog" aria-modal="true" aria-label="Detail"><div id="drawerContent"></div></aside></div><div class="toast" id="toast" role="status"></div>
<script>
(function () {
    'use strict';

    var BASE = '/ohs-intelligence-center';
    var SITES = ['BMO1', 'BMO2', 'BMO3', 'GMO', 'LMO', 'SMO', 'MARINE', 'HO', 'EKS'];
    var NAMES = { line: 'Line Up', ban: 'Potential Banned', project: 'Project Tracker', coverage: 'Coverage Area', ikk: 'IKK & OKK', rec: 'Closing SAP', inc: 'Rekomendasi Insiden', dms: 'True Alert DMS' };
    var MODS = Object.keys(NAMES);
    var EXEC_MODS = MODS.filter(function (m) { return m !== 'dms'; });
    var ACTION_ORDER = ['dms', 'ikk', 'coverage', 'project', 'rec', 'inc', 'ban', 'line'];
    var ACTION_NAMES = { dms: 'True Alert Fatigue DMS', ikk: 'IKK Aktivitas & OKK tercatat', coverage: 'Coverage Area', project: 'Project Tracker', rec: 'Tindak Lanjut Closing SAP', inc: 'Rekomendasi Insiden — OPEN Only', ban: 'Potential Banned — BeARC', line: 'Line Up Personnel' };
    var ACTION_GUIDE = { dms: 'Verifikasi histori penanganan fatigue pada shift sumber.', ikk: 'Verifikasi requirement OKK dan status rekaman sesuai tahapan pekerjaan; bukan kesimpulan noncompliance.', coverage: 'Penuhi SAP valid pada detail lokasi yang belum tercover; prioritaskan area kritis aktif Daily.', project: 'Selesaikan overdue dan percepat pekerjaan yang mendekati due date.', rec: 'Selesaikan rekomendasi SAP dan unggah bukti tindak lanjut sebelum due date.', inc: 'Tindak lanjuti hanya rekomendasi insiden OPEN yang overdue atau mendekati target; pending approval dipantau terpisah sebagai closed operasional.', ban: 'Penuhi kekurangan SAP/TBC sebelum cut-off sesuai periode dan eligibility.', line: 'Rekonsiliasi roster, RFID, offsite dan penugasan aktual.' };
    var RECORD_HEADERS = {
        line: ['Personel', 'Site roster', 'Roster', 'Check-in', 'RFID site', 'Offsite', 'Status'],
        ban: ['Personel', 'Site', 'Kekurangan SAP/TBC', 'Status'],
        coverage: ['Detail lokasi', 'Site', 'Kategori', 'Weekly', 'Daily', 'PIC'],
        ikk: ['Pekerjaan', 'Site', 'Nomor IKK', 'PIC', 'OKK'],
        inc: ['Rekomendasi insiden', 'Site', 'No. Kecelakaan', 'PIC', 'Target', 'Status sumber'],
        project: ['Project', 'Site', 'PIC', 'Due date', 'Progress', 'Status'],
        rec: ['Rekomendasi', 'Site', 'PIC', 'Due date', 'Department', 'Status'],
        dms: ['Driver', 'Site', 'Alert', 'PIC'],
    };
    var LINE_LABELS = { aligned: 'Hadir sesuai roster', mismatch: 'Check-in beda site', missing: 'Belum check-in valid', outside: 'Indikasi check-in di luar roster', unknown: 'Roster belum tersedia', uncertain: 'Perlu verifikasi mobilisasi', not_scheduled: 'Tidak dijadwalkan' };
    var PROJECT_STATE_LABEL = { overdue: 'Overdue', due_lt3: 'Due <3 hari', closed: 'Closed', ongoing: 'Ongoing', unknown_due: 'Unknown' };

    var FILTER_DEFS = {
        line: [
            ['all', 'Semua detail status', function () { return true; }],
            ['gap', 'Belum sesuai roster', function (r) { return r.planned && !r.aligned; }],
            ['missing', 'Belum check-in valid', function (r) { return r.missing; }],
            ['mismatch', 'Beda site RFID', function (r) { return r.mismatch; }],
            ['outside', 'Check-in di luar roster', function (r) { return r.outside; }],
            ['comply', 'Hadir sesuai roster', function (r) { return r.aligned; }],
            ['notplanned', 'Tidak terjadwal', function (r) { return !r.planned && !r.present && !r.unknown; }],
            ['unknown', 'Roster belum tersedia', function (r) { return r.unknown; }],
            ['ricpresent', 'Hadir sesuai RIC HO', function (r) { return r.ric && r.aligned; }],
            ['othershift', 'Indikasi aktual shift berbeda', function (r) { return r.otherShift; }],
            ['ric', 'Penugasan RIC HO', function (r) { return r.ric; }],
            ['transit', 'Transit HO', function (r) { return r.transit; }],
            ['verify', 'Perlu verifikasi', function (r) { return r.verify; }],
        ],
        ban: [
            ['all', 'Kandidat & status tersedia', function () { return true; }],
            ['daily', 'Daily gap', function (r) { return r.daily; }],
            ['weekly', 'Weekly gap', function (r) { return r.weekly; }],
            ['repeat', 'Repeat Banned', function (r) { return r.repeat; }],
            ['notcandidate', 'Bukan kandidat', function (r) { return !r.daily && !r.weekly; }],
        ],
        coverage: [
            ['all', 'Semua gap', function () { return true; }],
            ['critwtd', 'Kritis WTD', function (r) { return r.critical && r.wgap; }],
            ['critdaily', 'Kritis Daily', function (r) { return r.critical && r.dgap; }],
            ['noncritwtd', 'Non Kritis WTD', function (r) { return !r.critical && r.wgap; }],
            ['noncritdaily', 'Non Kritis Daily', function (r) { return !r.critical && r.dgap; }],
        ],
        project: [
            ['all', 'Semua status', function () { return true; }],
            ['overdue', 'Overdue', function (r) { return r.state === 'Overdue'; }],
            ['due', 'Due <3 hari', function (r) { return r.state === 'Due <3 hari'; }],
            ['closed', 'Closed', function (r) { return r.state === 'Closed'; }],
        ],
        ikk: [
            ['all', 'Semua IKK', function () { return true; }],
            ['gap', 'Belum ada OKK', function (r) { return !r.okk; }],
            ['comply', 'OKK tercatat', function (r) { return r.okk; }],
        ],
        rec: [
            ['all', 'Semua status', function () { return true; }],
            ['due', 'Due', function (r) { return !!r.action; }],
            ['pending', 'Pending DONE', function (r) { return r.status === 'DONE'; }],
        ],
        inc: [
            ['all', 'Semua detail prioritas', function () { return true; }],
            ['overdue', 'OPEN Overdue', function (r) { return r.overdue; }],
            ['due', 'OPEN Due <3 hari', function (r) { return r.dueSoon; }],
            ['incopen', 'OPEN', function (r) { return r.sourceStatus === 'OPEN'; }],
            ['incpending', 'Pending Approval (Closed)', function (r) { return r.sourceStatus === 'PENDING APPROVAL'; }],
            ['increject', 'REJECT', function (r) { return r.sourceStatus === 'REJECT'; }],
        ],
        dms: [['all', 'Semua alert', function () { return true; }]],
    };

    // Sources without history: they keep showing current data when a past date is selected.
    var CURRENT_ONLY = ['project', 'inc'];
    var RAW = {}, D = {};
    var SELECTED = null; // { date, shift } of a past shift; null = running shift
    var LOAD_ID = 0, LOADING = true;
    var STATE = { mode: 'executive', site: 'all', mod: 'line', amod: 'all', page: 0, pageSize: 25, search: '', pic: 'all', detailFilter: 'all', gapFilter: 'all', advanced: false, waMode: 'executive' };

    var $ = function (s) { return document.querySelector(s); };
    function esc(v) { return String(v === null || v === undefined || v === '' ? '—' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function n(v) { return new Intl.NumberFormat('id-ID').format(v || 0); }
    function pct(a, b) { return b ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1, minimumFractionDigits: 1 }).format(a / b * 100) + '%' : '—'; }
    function cnt(rows, f) { return rows.filter(f).length; }
    function fmtDate(iso) {
        if (!iso) return '-';
        var parts = String(iso).slice(0, 10).split('-');
        if (parts.length !== 3) return iso;
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
        return parseInt(parts[2], 10) + ' ' + months[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
    }
    function fmtTime(iso) {
        if (!iso) return '—';
        var d = new Date(String(iso).replace(' ', 'T'));
        if (isNaN(d.getTime())) return String(iso);
        return String(d.getHours()).padStart(2, '0') + '.' + String(d.getMinutes()).padStart(2, '0');
    }
    function fmtDateTime(iso) { return iso ? (fmtDate(iso) + ' ' + fmtTime(iso)) : '—'; }

    // --- normalize raw backend record payloads into the UI's record shape ---
    function normLine(r) {
        var state = LINE_LABELS[r.status] || r.status || '-';
        var gap = ['missing', 'mismatch', 'outside', 'unknown', 'uncertain'].indexOf(r.status) >= 0;
        return {
            id: 'line-' + r.sid, module: 'line', sid: r.sid, site: r.site_evaluasi, masterSite: r.site_final,
            title: r.nama || r.sid, pic: 'Belum terpetakan',
            roster: (r.roster_codes && r.roster_codes[0]) || '-', effectiveRoster: r.effective_roster || '-',
            rfid: r.rfid_site || '—', checkin: r.checkin_time ? fmtTime(r.checkin_time) : '—',
            offsite: r.offsite_reason || 'Tidak ditemukan record',
            planned: !!r.planned, present: !!r.checkin_time, aligned: r.status === 'aligned',
            mismatch: r.status === 'mismatch', outside: r.status === 'outside', missing: r.status === 'missing',
            unknown: r.status === 'unknown', ric: !!r.ric, ricOther: !!r.ric_other, ricAtt: !!r.ric_att,
            transit: !!r.transit, verify: !!r.verify, otherShift: !!r.other_shift,
            state: state, summary: state, action: gap ? 'Verifikasi roster dan kehadiran' : '',
            priority: r.planned && r.status !== 'aligned' ? 2 : 3, deadline: 'Shift ini',
            expectedSite: r.site_final || r.site_evaluasi,
        };
    }
    function normBan(r) {
        var gaps = r.gaps || {};
        var gapText = Object.keys(gaps).filter(function (k) { return gaps[k] > 0; }).map(function (k) { return k.toUpperCase() + ' +' + gaps[k]; }).join(', ');
        var state = r.repeat ? 'Repeat Banned' : (r.daily ? 'Daily gap' : (r.weekly ? 'Weekly gap' : 'Kandidat'));
        return {
            id: 'ban-' + r.sid, module: 'ban', sid: r.sid, site: r.source_site, title: r.nama || r.sid,
            pic: r.department || 'Belum terpetakan', department: r.department,
            daily: !!r.daily, weekly: !!r.weekly, repeat: !!r.repeat, repeatExcluded: !!r.department_excluded && !!r.repeat_raw,
            gapText: gapText || '—', state: state, summary: state,
            action: (r.daily || r.weekly) ? ('Penuhi kekurangan: ' + (gapText || '—')) : '',
            priority: r.daily ? 2 : 3, deadline: 'Cut-off berjalan',
        };
    }
    function normProject(r) {
        var state = PROJECT_STATE_LABEL[r.state] || r.state;
        return {
            id: 'project-' + r.tracker_id, module: 'project', site: r.site, title: r.title || ('Project #' + r.tracker_id),
            pic: r.pic || 'Belum terpetakan', deadline: r.due_date || '-', progress: r.progress === null || r.progress === undefined ? '-' : r.progress,
            closed: !!r.closed, state: state, summary: state, description: r.title || '-',
            action: (r.state === 'overdue' || r.state === 'due_lt3') ? 'Percepat penyelesaian dan update progress PIC' : '',
            priority: r.state === 'overdue' ? 2 : 3,
        };
    }
    function normCoverage(r) {
        return {
            id: 'coverage-' + r.detail_id, module: 'coverage', site: r.site, title: r.detail || ('Lokasi #' + r.detail_id),
            detailId: r.detail_id, critical: !!r.critical, pic: r.pic || 'Belum terpetakan',
            sapWtd: r.sap_wtd, sapDaily: r.sap_daily, lastSAP: r.last_sap ? fmtDateTime(r.last_sap) : '—',
            wgap: !!r.wgap, dgap: !!r.dgap,
            action: (r.wgap || r.dgap) ? 'Prioritaskan coverage SAP valid' : '',
            priority: r.dgap ? 1 : (r.critical ? 2 : 3), deadline: 'Minggu berjalan',
        };
    }
    function normIkk(r) {
        return {
            id: 'ikk-' + r.permit_id, module: 'ikk', site: r.site, title: r.permit_code || ('IKK #' + r.permit_id),
            permit: r.permit_code || r.permit_id, pic: r.company || 'Belum terpetakan', worksite: r.detail_lokasi || '-',
            requirement: r.job || '-', okk: !!r.complete, okkCount: r.okk_count, activity: r.job || '-',
            action: r.complete ? '' : 'Verifikasi record OKK', priority: 1, deadline: 'IPK berjalan',
        };
    }
    function normRec(r) {
        return {
            id: 'rec-' + r.report_id, module: 'rec', site: r.site, title: r.description || r.jenis_laporan || ('Rekomendasi #' + r.report_id),
            pic: r.pic || 'Belum terpetakan', department: r.department, source: r.jenis_laporan || '-',
            status: r.status, state: r.status || '-', summary: r.status || '-', deadline: r.due_date || '-',
            description: r.description || r.jenis_laporan || '-',
            action: r.is_due ? 'Follow-up PIC berdasarkan due date' : '', priority: 3,
        };
    }
    function normInc(r) {
        return {
            id: 'inc-' + (r.record_key || r.no_kecelakaan), module: 'inc', site: r.site, title: r.no_kecelakaan || '-',
            incidentNo: r.no_kecelakaan || '-', pic: r.pic || 'Belum terpetakan', sourceStatus: r.status,
            classification: r.classification, state: r.classification || '-', summary: r.classification || '-',
            deadline: r.target_waktu || '-', description: r.corrective_action || r.classification || '-',
            overdue: !!r.is_overdue, dueSoon: r.classification === 'OPEN Due <3 hari',
            action: r.is_action ? (r.is_overdue ? 'Tindak lanjuti OPEN Overdue' : 'Follow-up OPEN due') : '',
            priority: r.is_overdue ? 1 : (r.classification === 'OPEN Due <3 hari' ? 2 : 3),
        };
    }
    function normDms(r) {
        return {
            id: 'dms-' + r.alert_id, module: 'dms', site: r.site, title: r.driver_name || r.driver_sid || '-',
            unit: r.vehicle_no || '-', eventTime: r.event_wita ? fmtDateTime(r.event_wita) : '-', alert: r.alert_name || '-',
            pic: 'Belum terpetakan', isFallback: !!r.is_fallback,
            action: 'Verifikasi histori penanganan', priority: 2, deadline: 'Shift sumber',
            state: 'True alert', summary: 'True alert',
        };
    }
    var NORMALIZERS = { line: normLine, ban: normBan, project: normProject, coverage: normCoverage, ikk: normIkk, rec: normRec, inc: normInc, dms: normDms };

    function fetchJson(url) {
        return fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) {
            if (r.ok) return r.json();
            if (r.status === 429) throw new Error('Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.');
            return r.json().catch(function () { return {}; }).then(function (j) { throw new Error(r.status === 422 && j.message ? j.message : 'Gagal memuat data dari server. Coba muat ulang halaman.'); });
        });
    }
    function loadAll() {
        // Every call hits ClickHouse live, right now — no snapshot id to carry between them.
        var query = SELECTED ? '?date=' + encodeURIComponent(SELECTED.date) + '&shift=' + encodeURIComponent(SELECTED.shift) : '';
        var raw = {}, d = {};
        return Promise.all(MODS.map(function (k) {
            return fetchJson(BASE + '/data/' + k + query).then(function (json) {
                raw[k] = json;
                d[k] = (json.records || []).map(NORMALIZERS[k]);
            });
        })).then(function () { return { raw: raw, d: d }; });
    }
    function lineSnapshot() { return RAW.line && RAW.line.snapshot; }
    function isBackdate() { var snap = lineSnapshot(); return Boolean(snap && snap.is_backdate); }
    function currentOnly(m) { return isBackdate() && CURRENT_ONLY.indexOf(m) >= 0; }

    function scope(m, st) {
        st = st === undefined ? STATE.site : st;
        return (D[m] || []).filter(function (x) { return st === 'all' || x.site === st; });
    }
    function all() { return MODS.reduce(function (acc, m) { return acc.concat(D[m] || []); }, []); }
    function isGap(r) { return Boolean(r.action); }
    function siteMetrics(m, st) {
        var raw = RAW[m];
        if (!raw || !raw.metrics) return null;
        var key = st === 'all' ? 'ALL' : st;
        return raw.metrics[key] || null;
    }
    function available(m, s) {
        s = s === undefined ? STATE.site : s;
        var raw = RAW[m];
        // A domain whose live build threw (ClickHouse error, etc.) is marked unavailable by
        // the backend; treating 'all' as unconditionally available hid that behind a false "0".
        var domainOk = !raw || !raw.status || raw.status.status === 'available';
        if (!domainOk) return false;
        if (s === 'all') return true;
        if (m === 'ban' || m === 'dms') return true;
        return siteMetrics(m, s) !== null;
    }
    function calc(m, st) {
        st = st === undefined ? STATE.site : st;
        var r = scope(m, st);
        if (m === 'line') {
            var sm = siteMetrics('line', st) || {};
            return [sm.hadir_sesuai_roster || 0, sm.personel_roster || 0, sm.belum_sesuai_roster || 0, sm.checkin_beda_site || 0,
                sm.hadir_sesuai_roster || 0, sm.total_checkin_rfid || 0, sm.checkin_luar_roster || 0, sm.belum_checkin_valid || 0,
                sm.master_total || 0, sm.roster_belum_tersedia || 0, sm.checkin_dengan_roster_belum_tersedia || 0];
        }
        if (m === 'ban') return [cnt(r, function (x) { return x.weekly; }), cnt(r, function (x) { return x.daily; }), cnt(r, function (x) { return x.repeat; }), r.length];
        if (m === 'project') {
            var pm = siteMetrics('project', st) || {};
            return [pm.project_overdue || 0, pm.project_due_lt3 || 0, pm.project_closed || 0, pm.project_total || 0];
        }
        if (m === 'coverage') {
            var cm = siteMetrics('coverage', st) || {};
            return [cm.coverage_critical_covered_wtd || 0, cm.coverage_critical_total || 0, cm.coverage_noncritical_covered_wtd || 0,
                cm.coverage_noncritical_total || 0, cm.coverage_gap_critical_daily || 0, cm.coverage_gap_noncritical_daily || 0, 0];
        }
        if (m === 'ikk') {
            var im = siteMetrics('ikk', st) || {};
            return [im.ikk_beraktivitas || 0, im.ikk_semua_ipk_ada_okk || 0, im.ikk_running || 0, im.ipk_total || 0];
        }
        if (m === 'inc') {
            var ic = siteMetrics('inc', st) || {};
            return ['inc_open_total', 'inc_open_overdue', 'inc_open_due', 'inc_closed_op', 'inc_pending_approval', 'inc_reject', 'inc_closed_overdue', 'inc_open_missing_target', 'inc_unknown_status', 'inc_backlog_open_total', 'inc_backlog_open_overdue'].map(function (k) { return ic[k] || 0; });
        }
        if (m === 'rec') {
            var rm = siteMetrics('rec', st) || {};
            return [rm.rec_due || 0, 0, 0, rm.rec_due || 0, rm.rec_pending_verify || 0, rm.rec_total || 0];
        }
        return [r.length, 0, 0];
    }

    function boxval(value, tone, label, sub) {
        tone = tone || 'na';
        return '<span class="heat ' + tone + '">' + (label ? '<small>' + esc(label) + '</small>' : '') + esc(value) + (sub ? '<span class="subval">' + esc(sub) + '</span>' : '') + '</span>';
    }
    function gapbox(v, known, urgent, label) {
        return known ? boxval(v, v === 0 ? '' : (urgent ? 'bad' : 'warn'), label) : boxval('—', 'na', label);
    }
    function tag(r) {
        var gap = isGap(r);
        return '<span class="status' + (gap ? (r.priority === 1 ? ' alert' : ' warn') : '') + '">' + esc(r.state) + '</span>';
    }
    function info(l, v) { return '<div class="stat"><span>' + esc(l) + '</span><b>' + esc(v) + '</b></div>'; }
    function stats(a) { return '<div class="summarygrid">' + a.map(function (x) { return info(x[0], x[1]); }).join('') + '</div>'; }
    function siteOpts() {
        return '<option value="all">All Site</option>' + SITES.map(function (s) { return '<option ' + (STATE.site === s ? 'selected' : '') + '>' + s + '</option>'; }).join('');
    }
    function siteField() { return '<div class="field"><label for="siteSel">Site</label><select id="siteSel">' + siteOpts() + '</select></div>'; }

    function kpis() {
        return '<div class="kpis">' + EXEC_MODS.map(function (m) {
            var v = calc(m), val = '', desc = '';
            if (m === 'line') { val = pct(v[0], v[1]); desc = v[0] + '/' + v[1] + ' sesuai roster · ' + v[5] + ' check-in RFID'; }
            if (m === 'ban') { val = v[3]; desc = v[0] + ' Weekly · ' + v[1] + ' Daily · ' + v[2] + ' Repeat'; }
            if (m === 'project') { val = v[0]; desc = 'Overdue · ' + v[1] + ' due <3 hari'; }
            if (m === 'coverage') { val = pct(v[1] + v[3] - v[4] - v[5], v[1] + v[3]); desc = 'Daily ' + (v[1] + v[3] - v[4] - v[5]) + '/' + (v[1] + v[3]) + ' · WTD ' + (v[0] + v[2]) + '/' + (v[1] + v[3]); }
            if (m === 'inc') { val = v[0]; desc = v[1] + ' overdue · ' + v[2] + ' due <3 hari · ' + Math.max(0, v[0] - v[1] - v[2]) + ' belum jatuh tempo'; }
            if (m === 'ikk') { val = v[0]; desc = 'IKK aktivitas tanggal terpilih · OKK tercatat ' + pct(v[1], v[0]); }
            if (m === 'rec') { val = v[5]; desc = v[0] + ' belum closing · ' + v[4] + ' DONE'; }
            var avail = available(m);
            var errNote = (!avail && RAW[m] && RAW[m].status && RAW[m].status.note) ? RAW[m].status.note : '';
            return '<button class="kpi ' + (STATE.mod === m ? 'active' : '') + '" data-mod="' + m + '"' + (errNote ? ' title="' + esc(errNote) + '"' : '') + '><span class="label">' + String(EXEC_MODS.indexOf(m) + 1).padStart(2, '0') + ' · ' + NAMES[m] + '</span><span class="num ' + (m === 'project' && v[0] ? 'red' : '') + '">' + (avail ? esc(val) : '—') + '</span><span class="desc">' + (avail ? esc((currentOnly(m) ? 'Data terkini · ' : '') + desc) : (errNote ? esc(errNote) : 'Tidak tercakup')) + '</span><span class="link">Lihat detail &#8599;</span></button>';
        }).join('') + '</div>';
    }

    function coverageBoxes(c) {
        var specs = [['Overall Daily', c[1] + c[3] - c[4] - c[5], c[1] + c[3]], ['Kritis Daily', c[1] - c[4], c[1]], ['Non Kritis Daily', c[3] - c[5], c[3]], ['Overall WTD', c[0] + c[2], c[1] + c[3]], ['Kritis WTD', c[0], c[1]], ['Non Kritis WTD', c[2], c[3]]];
        return '<div class="metricstack three">' + specs.map(function (s) { return s[2] ? boxval(pct(s[1], s[2]), s[1] === s[2] ? '' : 'warn', s[0], s[1] + '/' + s[2] + ' tercover' + (s[2] - s[1] ? ' · ' + (s[2] - s[1]) + ' gap' : '')) : boxval('—', 'na', s[0]); }).join('') + '</div>';
    }
    function siteCells(st) {
        var l = calc('line', st), b = calc('ban', st), c = calc('coverage', st), i = calc('ikk', st), r = calc('rec', st), ic = calc('inc', st);
        return [
            '<div class="metricstack two">' + (l[8] ? boxval(l[5], l[5] ? '' : 'warn', 'Check-in RFID') : boxval('—', 'na', 'Check-in RFID')) + (l[1] ? boxval(pct(l[0], l[1]), l[0] === l[1] ? '' : 'warn', 'Hadir sesuai roster', l[0] + '/' + l[1]) : boxval('—', 'na', 'Hadir sesuai roster')) + (l[1] ? boxval(l[2] + '/' + l[1], l[2] ? 'bad' : '', 'Belum sesuai roster', pct(l[2], l[1])) : boxval('—', 'na', 'Belum sesuai roster')) + (l[8] ? gapbox(l[6], true, false, 'Di luar roster') : boxval('—', 'na', 'Di luar roster')) + '</div>',
            '<div class="metricstack three">' + gapbox(b[0], available('ban', st), false, 'Weekly') + gapbox(b[1], available('ban', st), true, 'Daily') + gapbox(b[2], available('ban', st), true, 'Repeat') + '</div>',
            coverageBoxes(c),
            i[0] ? boxval(pct(i[1], i[0]), i[0] === i[1] ? '' : 'warn', '', i[0] + ' IKK · OKK ' + i[1] + '/' + i[0]) : boxval('—'),
            gapbox(r[0], available('rec', st), false, ''),
            '<div class="metricstack three">' + gapbox(ic[1], true, true, 'OPEN Overdue') + gapbox(ic[2], true, false, 'OPEN Due') + boxval(ic[0], 'na', 'OPEN') + '</div>',
        ];
    }
    function siteFlatCells(st) {
        var l = calc('line', st), b = calc('ban', st), c = calc('coverage', st), i = calc('ikk', st), r = calc('rec', st), ic = calc('inc', st);
        var covSpecs = [[c[1] + c[3] - c[4] - c[5], c[1] + c[3]], [c[1] - c[4], c[1]], [c[3] - c[5], c[3]], [c[0] + c[2], c[1] + c[3]], [c[0], c[1]], [c[2], c[3]]];
        return [
            l[8] ? boxval(l[5], l[5] ? '' : 'warn') : boxval('—', 'na'),
            l[1] ? boxval(pct(l[0], l[1]), l[0] === l[1] ? '' : 'warn', '', l[0] + '/' + l[1]) : boxval('—', 'na'),
            l[1] ? boxval(l[2] + '/' + l[1], l[2] ? 'bad' : '', '', pct(l[2], l[1])) : boxval('—', 'na'),
            l[8] ? gapbox(l[6], true, false) : boxval('—', 'na'),
            gapbox(b[0], available('ban', st), false),
            gapbox(b[1], available('ban', st), true),
            gapbox(b[2], available('ban', st), true),
        ].concat(covSpecs.map(function (s) { return s[1] ? boxval(pct(s[0], s[1]), s[0] === s[1] ? '' : 'warn', '', s[0] + '/' + s[1]) : boxval('—', 'na'); })).concat([
            i[0] ? boxval(pct(i[1], i[0]), i[0] === i[1] ? '' : 'warn', '', i[0] + ' IKK · OKK ' + i[1] + '/' + i[0]) : boxval('—'),
            gapbox(r[0], available('rec', st), false),
            gapbox(ic[1], true, true),
            gapbox(ic[2], true, false),
            boxval(ic[0], 'na'),
        ]);
    }
    function matrixHead() {
        return '<thead>' +
            '<tr><th rowspan="3">Site</th><th class="grouphead" colspan="4">Line Up Personnel</th><th class="grouphead" colspan="3">Potential Banned</th><th class="grouphead" colspan="6">Coverage Area</th><th rowspan="3">IKK Aktivitas &amp; OKK tercatat</th><th rowspan="3">Closing SAP Due &lt;3 Hari</th><th class="grouphead" colspan="3">Rekomendasi Insiden' + (currentOnly('inc') ? ' (data terkini)' : '') + '</th></tr>' +
            '<tr><th rowspan="2">RFID (Org)</th><th rowspan="2">Sesuai Roster</th><th rowspan="2">Belum Sesuai Roster</th><th rowspan="2">Di Luar Roster (Org)</th><th rowspan="2">Weekly</th><th rowspan="2">Daily</th><th rowspan="2">Repeat</th><th colspan="3">Daily</th><th colspan="3">WTD</th><th rowspan="2">Open Overdue</th><th rowspan="2">Open Due</th><th rowspan="2">Open</th></tr>' +
            '<tr><th>Overall</th><th>Kritis</th><th>Non Kritis</th><th>Overall</th><th>Kritis</th><th>Non Kritis</th></tr>' +
            '</thead>';
    }
    function matrix() {
        var heads = ['Line Up Personnel', 'Potential Banned', 'Coverage Area', 'IKK Aktivitas & OKK tercatat', 'Closing SAP Due <3 Hari', 'Rekomendasi Insiden' + (currentOnly('inc') ? ' (data terkini)' : '')];
        return '<div class="panel"><div class="panelhead"><div><h3>Integrated Site Performance</h3><div class="caption">Perbandingan semua parameter per site dalam satu matrix</div></div><button class="noprint" id="allSites">All Site</button></div><div class="matrix"><table>' + matrixHead() + '<tbody>' + SITES.map(function (st) { return '<tr><td><button class="textbtn" data-site="' + st + '">' + st + '</button></td>' + siteFlatCells(st).map(function (x) { return '<td>' + x + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div><div class="sitecards" style="display:none">' + SITES.map(function (st) {
            var cells = siteCells(st), l = calc('line', st), c = calc('coverage', st), i = calc('ikk', st), b = calc('ban', st), r = calc('rec', st);
            var urgent = c[4] > 0 || i[0] > i[1] || b[1] > 0 || (l[1] && l[0] / l[1] < .5);
            var warning = l[2] || l[3] || b[0] || c[1] > c[0] || c[3] > c[2] || r[0];
            return '<details class="sitecard" ' + (STATE.site === st ? 'open' : '') + '><summary>' + st + '<span class="heat ' + (urgent ? 'bad' : (warning ? 'warn' : '')) + '">' + (urgent ? 'Prioritas' : (warning ? 'Ada gap' : 'Tidak ada gap tercatat')) + '</span></summary><div class="metricsmobile">' + heads.map(function (h, j) { return '<div class="' + (j === 1 || j === 2 ? 'wide' : '') + '"><label>' + esc(h) + '</label>' + cells[j] + '</div>'; }).join('') + '</div><button data-site="' + st + '" style="margin-top:8px">Filter detail ' + st + ' &rarr;</button></details>';
        }).join('') + '</div><div class="legend">' + boxval('Sesuai target / zero gap', '') + boxval('Gap / menjelang due', 'warn') + boxval('Prioritas pemenuhan / kehadiran <50%', 'bad') + boxval('Tidak tercakup / N/A') + '<span class="caption">Warna merupakan aturan visual, bukan skor risiko.</span></div></div>';
    }
    function projectPIC() {
        var rows = scope('project'), pics = Array.from(new Set(rows.map(function (x) { return x.pic; })));
        var body = pics.map(function (p) {
            var rr = rows.filter(function (x) { return x.pic === p; });
            return '<tr><td>' + esc(p) + '</td><td>' + gapbox(cnt(rr, function (x) { return x.state === 'Overdue'; }), true, true) + '</td><td>' + gapbox(cnt(rr, function (x) { return x.state === 'Due <3 hari'; }), true, false) + '</td><td>' + rr.length + '</td></tr>';
        }).join('');
        return '<section class="panel"><div class="panelhead"><div><h3>Project Accountability</h3><div class="caption">' + (currentOnly('project') ? 'Data terkini · ' : '') + 'Detail PIC untuk item belum closed · ' + (STATE.site === 'all' ? 'All Site' : STATE.site) + '</div></div><button data-mod="project">Detail project &rarr;</button></div><div class="tablewrap"><table><thead><tr><th>PIC</th><th>Overdue</th><th>Due &lt;3 hari</th><th>Open items</th></tr></thead><tbody>' + (body || '<tr><td colspan="4" class="empty">Tidak ada data project.</td></tr>') + '</tbody></table></div></section>';
    }
    function siteInsights(st) {
        var l = calc('line', st), b = calc('ban', st), c = calc('coverage', st), i = calc('ikk', st), p = calc('project', st), r = calc('rec', st);
        var items = [];
        function add(pr, ob, act) { items.push({ pr: pr, ob: ob, act: act }); }
        if (c[4]) add(1, c[4] + ' detail lokasi kritis belum tercover Daily' + (c[1] - c[0] ? '; ' + (c[1] - c[0]) + ' juga belum tercover WTD' : ''), 'Prioritaskan coverage SAP valid pada detail lokasi kritis aktif hari ini.');
        else if (c[1] > c[0]) add(2, (c[1] - c[0]) + ' detail lokasi kritis belum tercover Weekly', 'Penuhi coverage kritis sebelum akhir periode.');
        if (i[0] > i[1]) add(1, (i[0] - i[1]) + ' dari ' + i[0] + ' IKK tanpa record OKK pada IPK terkait', 'Verifikasi kewajiban dan rekaman OKK sesuai tahapan pekerjaan.');
        if (l[2] || l[6]) add(l[1] && l[0] / l[1] < .5 ? 1 : 2, l[7] + ' belum check-in valid; ' + l[3] + ' beda site; ' + l[6] + ' di luar roster', 'Rekonsiliasi roster, RFID, offsite dan penugasan.');
        if (b[0] || b[1]) add(b[1] ? 2 : 3, b[0] + ' potential banned Weekly, ' + b[1] + ' Daily', 'Penuhi kekurangan SAP Daily dan target Weekly sebelum cut-off.');
        if (p[0] || p[1]) add(p[0] ? 2 : 3, p[0] + ' project overdue, ' + p[1] + ' due <3 hari', 'Percepat penyelesaian dan update progress oleh PIC.');
        if (r[0]) add(r[4] ? 2 : 3, r[0] + ' rekomendasi due <3 hari' + (r[4] ? '; ' + r[4] + ' pending verifikasi' : ''), 'Follow-up seluruh PIC berdasarkan due date.');
        if (c[3] > c[2]) add(3, (c[3] - c[2]) + ' detail lokasi nonkritis belum tercover Weekly', 'Lengkapi coverage nonkritis sebelum akhir minggu.');
        items.sort(function (a, b2) { return a.pr - b2.pr; });
        return items;
    }
    function insights() {
        var list = SITES.filter(function (st) { return STATE.site === 'all' || STATE.site === st; }).map(function (st) {
            var a = siteInsights(st), top = a.slice(0, 2), rest = a.slice(2);
            var badge = boxval(a.some(function (x) { return x.pr === 1; }) ? 'Prioritas' : (a.length ? 'Perlu follow-up' : 'Tidak ada gap tercatat'), a.some(function (x) { return x.pr === 1; }) ? 'bad' : (a.length ? 'warn' : ''));
            var body = top.map(function (x) { return '<p><b>' + esc(x.ob) + '</b></p><p class="muted">&rarr; ' + esc(x.act) + '</p>'; }).join('') || '<p>Belum ada gap pada parameter yang tercakup.</p>';
            var more = rest.length ? ('<details class="inlineinfo"><summary>' + rest.length + ' insight lainnya</summary>' + rest.map(function (x) { return '<p><b>' + esc(x.ob) + '</b><br>&rarr; ' + esc(x.act) + '</p>'; }).join('') + '</details>') : '';
            return '<article class="insight"><div class="insighthead"><b>' + st + '</b>' + badge + '</div>' + body + more + '<button data-siteaction="' + st + '">Lihat kebutuhan tindakan &rarr;</button></article>';
        }).join('');
        return '<section class="panel"><div class="panelhead"><div><h3>Actionable Insight per Site</h3><div class="caption">Temuan utama dan rekomendasi tindakan berdasarkan gap pada snapshot</div></div></div><div class="insightlist">' + list + '</div></section>';
    }

    function lineSummary() {
        var v = calc('line');
        return '<div class="metricstack four" style="margin:12px 0">' + boxval(v[5], 'na', 'Total personel check-in RFID', 'Orang unik') + boxval(v[0] + '/' + v[1], v[2] ? 'warn' : '', 'Personel hadir sesuai roster', pct(v[0], v[1])) + boxval(v[2] + '/' + v[1], v[2] ? 'bad' : '', 'Belum check-in sesuai roster', pct(v[2], v[1])) + gapbox(v[6], true, false, 'Check-in di luar roster') + '</div><div class="caption">Belum sesuai roster: ' + v[7] + ' belum check-in valid &middot; ' + v[3] + ' beda site. Populasi master: ' + v[8] + ' SID &middot; ' + v[9] + ' roster belum tersedia (' + v[10] + ' check-in valid).</div>';
    }
    function incSummary() {
        var v = calc('inc');
        return stats([['OPEN (target ≥2026 / kosong)', v[0]], ['OPEN Overdue', v[1]], ['OPEN Due <3 hari', v[2]], ['Closed operasional', v[3]], ['Pending Approval (bagian Closed)', v[4]], ['Closed Overdue (bagian Closed)', v[6]], ['REJECT · terpisah', v[5]], ['OPEN tanpa target', v[7]], ['Status NULL', v[8]]]) + '<div class="caption">Detail prioritas: ' + scope('inc').length + ' record OPEN/Pending Approval/REJECT; KPI mencakup seluruh scope target.</div><div class="caption">Backlog all-year (tanpa batas tahun target, konteks terpisah): ' + v[9] + ' OPEN &middot; ' + v[10] + ' overdue.</div>';
    }
    var SCOPE_NOTES = {
        line: 'Check-in RFID dicocokkan terhadap roster dan RIC HO; RFID mentah tidak identik dengan hadir bekerja.',
        ban: 'Kandidat dari view SAP/TBC harian dan mingguan; Repeat mengecualikan departemen HSPA/SDCER.',
        project: 'Status dari ProjectIssueTracker; Overdue/Due dihitung dari due date terhadap tanggal snapshot.',
        coverage: 'Master lokasi aktif saat ekstraksi; Daily dan WTD dihitung untuk kategori kritis dan nonkritis.',
        ikk: 'IPK aktivitas kalender; OKK dihitung pada setiap IPK terkait, bukan compliance final.',
        rec: 'Status OPEN/PROGRESS/REJECT 2/REJECT 3 dihitung due; DONE dihitung pending verifikasi.',
        inc: 'KPI utama target ≥2026 atau target kosong; PENDING APPROVAL dihitung closed operasional, bukan verified closed.',
        dms: 'True alert L1 dari shift sumber terpilih; jam tidur/PVT/Speak Up belum terhubung.',
    };
    function categoryChips(m, action) {
        var defs = FILTER_DEFS[m] || [['all', 'Semua', function () { return true; }]];
        var rows = scope(m);
        var active = action ? STATE.gapFilter : STATE.detailFilter;
        var opts = defs.map(function (f) {
            return '<option value="' + f[0] + '"' + (active === f[0] ? ' selected' : '') + '>' + esc(f[1]) + ' (' + cnt(rows, f[2]) + ')</option>';
        }).join('');
        return '<div class="field" style="max-width:320px;margin:12px 0"><label>Filter detail status</label><select style="width:100%" data-category-select="' + m + ':' + (action ? 'action' : 'exec') + '">' + opts + '</select></div>';
    }
    function moduleSummary(m) {
        return (m === 'line' ? lineSummary() : m === 'coverage' ? coverageBoxes(calc('coverage')) : m === 'inc' ? incSummary() : '') + '<div class="note">' + esc(SCOPE_NOTES[m] || '') + '</div>' + ('<div id="moduleCategory">' + categoryChips(m) + '</div>');
    }

    function renderExecutive() {
        $('#main').innerHTML = '<div class="intro"><div><h2>Executive Summary</h2><p>Performance dan actionable insight &middot; ' + (STATE.site === 'all' ? 'All Site' : STATE.site) + '</p></div><div class="filters">' + siteField() + '<button id="print" class="noprint">Print</button></div></div>' + kpis() + matrix() + insights() + projectPIC() + '<section class="panel" id="workspace"><div class="panelhead"><div><h3>' + NAMES[STATE.mod] + ' &middot; Detail data</h3><div class="caption">' + (STATE.site === 'all' ? 'All Site' : STATE.site) + ' &middot; record yang berhasil diekstrak</div></div><button id="goAction">Lihat action &rarr;</button></div>' + moduleSummary(STATE.mod) + '<div id="detailControls"></div><div id="records"></div></section>';
        renderControls();
        renderRecords();
    }

    function makeTable(headers, rows) {
        return '<div class="tablewrap" style="margin-bottom:12px"><table class="recordtable"><thead><tr>' + headers.map(function (x) { return '<th>' + esc(x) + '</th>'; }).join('') + '</tr></thead><tbody>' + rows.map(function (r) { return '<tr>' + r.map(function (x, j) { return '<td data-label="' + esc(headers[j]) + '">' + x + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
    }
    function renderControls() {
        $('#detailControls').innerHTML = '<div class="panelhead" style="margin-top:16px"><div><strong>Record detail</strong><div class="caption">Data langsung tampil &middot; buka informasi tambahan bila tersedia</div></div><button id="export">CSV &darr;</button></div><div class="filters" style="margin-bottom:10px"><div class="field" style="flex:1"><label for="search">Cari detail</label><input id="search" placeholder="Nama, detail lokasi, PIC…" value="' + esc(STATE.search === '—' ? '' : STATE.search) + '"></div></div>';
    }
    function textmatch(r) {
        if (!STATE.search) return true;
        var hay = [r.site, r.title, r.sid, r.pic, r.summary, r.action, r.deadline, r.state].join(' ').toLowerCase();
        return hay.indexOf(STATE.search.toLowerCase()) >= 0;
    }
    function filteredRecords() {
        var defs = FILTER_DEFS[STATE.mod] || [['all', 'Semua', function () { return true; }]];
        var def = defs.filter(function (f) { return f[0] === STATE.detailFilter; })[0] || defs[0];
        return scope(STATE.mod).filter(function (r) { return textmatch(r) && def[2](r); });
    }
    function link(r) { return '<strong>' + esc(r.title) + '</strong>'; }
    function inlineExtra(fields) {
        var rows = fields.filter(function (f) { return f[1] && f[1] !== '-'; });
        return rows.length ? ('<details class="inlineinfo"><summary>Informasi tambahan</summary>' + rows.map(function (f) { return '<p><b>' + esc(f[0]) + ':</b> ' + esc(f[1]) + '</p>'; }).join('') + '</details>') : '';
    }
    function recordRow(r) {
        if (STATE.mod === 'line') return [link(r) + '<span class="cellnote">' + esc(r.sid) + '</span>', esc(r.site) + (r.masterSite && r.masterSite !== r.site ? '<span class="cellnote">Master: ' + esc(r.masterSite) + '</span>' : ''), esc(r.roster) + (r.ric ? '<span class="cellnote">' + esc(r.effectiveRoster) + '</span>' : ''), esc(r.checkin), esc(r.rfid), esc(r.offsite), tag(r)];
        if (STATE.mod === 'ban') return [link(r) + '<span class="cellnote">' + esc(r.sid) + '</span>', esc(r.site), esc(r.gapText) + inlineExtra([['Departemen', r.department]]), tag(r)];
        if (STATE.mod === 'coverage') return [link(r) + inlineExtra([['ID detail lokasi', r.detailId], ['SAP terakhir', r.lastSAP]]), esc(r.site), r.critical ? 'Kritis' : 'Nonkritis', r.wgap ? 'Belum' : 'Tercover', r.dgap ? 'Belum' : 'Tercover', esc(r.pic)];
        if (STATE.mod === 'ikk') return [link(r) + inlineExtra([['Area kerja', r.worksite], ['Requirement', r.requirement]]), esc(r.site), esc(r.permit), esc(r.pic), r.okk ? ('Tercatat (' + r.okkCount + ') · ' + r.activity) : ('Belum tercatat · ' + r.activity)];
        if (STATE.mod === 'inc') return [link(r) + inlineExtra([['Deskripsi', r.description], ['Status sumber', r.sourceStatus]]), esc(r.site), esc(r.incidentNo), esc(r.pic), esc(r.deadline), esc(r.sourceStatus)];
        if (STATE.mod === 'project') return [link(r), esc(r.site), esc(r.pic), esc(r.deadline), (r.progress === '-' ? '-' : r.progress + '%'), tag(r)];
        if (STATE.mod === 'rec') return [link(r) + inlineExtra([['Deskripsi', r.description], ['Sumber', r.source]]), esc(r.site), esc(r.pic), esc(r.deadline), esc(r.department || '-'), tag(r)];
        if (STATE.mod === 'dms') return [link(r) + inlineExtra([['Unit', r.unit], ['Waktu event', r.eventTime]]), esc(r.site), esc(r.alert), esc(r.pic)];
        return [link(r), esc(r.site)];
    }
    function renderRecords() {
        if ($('#moduleCategory')) $('#moduleCategory').innerHTML = categoryChips(STATE.mod);
        var rows = filteredRecords();
        var headers = RECORD_HEADERS[STATE.mod];
        var totalPages = Math.max(1, Math.ceil(rows.length / STATE.pageSize));
        STATE.page = Math.min(STATE.page, totalPages - 1);
        $('#records').innerHTML = (rows.length ? makeTable(headers, rows.slice(STATE.page * STATE.pageSize, (STATE.page + 1) * STATE.pageSize).map(recordRow)) : '<div class="empty">Tidak ada record pada detail yang diekstrak untuk filter ini.</div>') + pager(rows.length);
        wireRecordControls();
    }
    function pager(total) {
        return '<div class="pager"><span>' + (total ? (n(STATE.page * STATE.pageSize + 1) + '–' + n(Math.min(total, (STATE.page + 1) * STATE.pageSize)) + ' dari ' + n(total) + ' record') : '0 record') + '</span><div class="buttons"><label class="caption" for="pagesize">Baris </label><select id="pagesize" style="max-width:100px;border:1px solid var(--line);border-radius:8px;padding:6px;background:var(--panel);color:var(--ink)">' + [[25, '25'], [50, '50'], [2000, 'Semua']].map(function (o) { return '<option value="' + o[0] + '" ' + (STATE.pageSize === o[0] ? 'selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select><button data-page="prev" ' + (STATE.page === 0 ? 'disabled' : '') + '>&lsaquo; Prev</button><button data-page="next" ' + ((STATE.page + 1) * STATE.pageSize >= total ? 'disabled' : '') + '>Next &rsaquo;</button></div></div>';
    }

    function allActions() { return all().filter(isGap); }
    function filteredActions() {
        return allActions().filter(function (r) {
            if (STATE.site !== 'all' && r.site !== STATE.site) return false;
            if (STATE.amod !== 'all' && r.module !== STATE.amod) return false;
            if (STATE.pic !== 'all' && r.pic !== STATE.pic) return false;
            if (!textmatch(r)) return false;
            if (STATE.gapFilter === 'all') return true;
            var defs = FILTER_DEFS[r.module] || [];
            var def = defs.filter(function (f) { return f[0] === STATE.gapFilter; })[0];
            return def ? def[2](r) : true;
        }).sort(function (a, b) {
            return a.priority - b.priority || (ACTION_ORDER.indexOf(a.module) - ACTION_ORDER.indexOf(b.module)) || (SITES.indexOf(a.site) - SITES.indexOf(b.site));
        });
    }
    function renderAction() {
        var c = calc('coverage'), i = calc('ikk'), p = calc('project'), ic = calc('inc');
        var picks = [['coverage', c[4], 'Kritis Daily belum tercover', 'critdaily'], ['inc', ic[1], 'OPEN Overdue insiden', 'overdue'], ['ikk', i[0] - i[1], 'IKK tanpa record OKK pada IPK terkait', 'all'], ['project', p[0], 'Project overdue', 'overdue']];
        var scoped = allActions().filter(function (r) { return STATE.site === 'all' || r.site === STATE.site; });
        var pp = Array.from(new Set(allActions().filter(function (r) { return (STATE.site === 'all' || r.site === STATE.site) && (STATE.amod === 'all' || r.module === STATE.amod); }).map(function (r) { return r.pic; }))).sort();
        if (STATE.pic !== 'all' && pp.indexOf(STATE.pic) < 0) STATE.pic = 'all';
        $('#main').innerHTML = '<div class="intro"><div><h2>Action &amp; Gap Monitoring</h2><p>Pilih site untuk melihat kebutuhan tindak lanjut langsung.</p></div></div><section class="panel"><div class="actionheading"><h3>Pilih site</h3><span class="caption">Jumlah detail tersedia</span></div><div class="sitepicker">' + ['all'].concat(SITES).map(function (st) { return '<button class="sitepick ' + (STATE.site === st ? 'active' : '') + '" data-actionsite="' + st + '">' + (st === 'all' ? 'All Site' : st) + '<small>' + cnt(allActions(), function (r) { return st === 'all' || r.site === st; }) + '</small></button>'; }).join('') + '</div></section><div class="prioritystrip">' + picks.map(function (a) { return '<button class="prio ' + (STATE.amod === a[0] && STATE.gapFilter === a[3] ? 'active' : '') + '" data-priority="' + a[0] + ':' + a[3] + '"><b class="' + (a[1] ? '' : 'teal') + '">' + a[1] + '</b><span>' + a[2] + '</span></button>'; }).join('') + '</div><section class="panel"><div class="actionheading"><h3>' + (STATE.site === 'all' ? 'All Site' : esc(STATE.site)) + ' &middot; Kebutuhan tindakan</h3><span class="actioncount">' + scoped.length + ' record</span></div><div class="actiontoolbar"><div class="caption">Pilih parameter jika ingin fokus.</div><div class="toolbarbuttons"><button id="advanced">' + (STATE.advanced ? 'Tutup filter' : 'Filter PIC & pencarian') + '</button><button id="resetAction">Reset filter</button><button id="export">CSV &darr;</button></div></div>' + (STATE.advanced ? ('<div class="actionfilterflat"><div class="field"><label for="pic">PIC</label><select id="pic"><option value="all">All PIC</option>' + pp.map(function (p2) { return '<option ' + (p2 === STATE.pic ? 'selected' : '') + '>' + esc(p2) + '</option>'; }).join('') + '</select></div><div class="field"><label for="search">Cari detail</label><input id="search" placeholder="Nama, PIC, detail lokasi…" value="' + esc(STATE.search) + '"></div></div>') : '') + '<div class="chips">' + ['all'].concat(MODS).map(function (m) { return '<button class="chip ' + (STATE.amod === m ? 'active' : '') + '" data-amod="' + m + '">' + (m === 'all' ? 'Semua parameter' : NAMES[m]) + '<em>' + cnt(scoped, function (r) { return m === 'all' || r.module === m; }) + '</em></button>'; }).join('') + '</div>' + (STATE.pic !== 'all' || STATE.search ? ('<div class="filter-hint">Filter aktif: ' + esc([STATE.pic !== 'all' ? 'PIC ' + STATE.pic : '', STATE.search ? 'Cari ' + STATE.search : ''].filter(Boolean).join(' · ')) + '</div>') : '') + (['coverage', 'ban', 'inc'].indexOf(STATE.amod) >= 0 ? ('<div id="actionToolbarCategory">' + categoryChips(STATE.amod, true) + '</div>') : '') + '</section><div id="queue"></div><div class="note">Satu record dapat memuat beberapa kebutuhan tindak lanjut. Jumlah record = detail yang berhasil diekstrak, bukan total seluruh gap.</div>';
        renderQueue();
    }
    var cellSub = function (a, b) { return '<strong>' + esc(a) + '</strong>' + (b ? '<span class="cellnote">' + esc(b) + '</span>' : ''); };
    function actionTable(m, rs) {
        var cfg = {
            line: ['Personel', 'Kebutuhan verifikasi', 'Roster / RFID', 'Offsite', 'PIC'],
            ban: ['Personel', 'Kekurangan SAP / TBC', 'Status', 'PIC'],
            project: ['Project', 'Status / progress', 'PIC', 'Due date', 'Deskripsi'],
            coverage: ['Detail lokasi', 'Kategori', 'Daily', 'Weekly', 'PIC', 'SAP terakhir'],
            ikk: ['Pekerjaan / Nomor IKK', 'Status OKK', 'PIC', 'Area kerja'],
            rec: ['Rekomendasi', 'Status', 'PIC / Department', 'Due date'],
            inc: ['Rekomendasi insiden', 'Status', 'PIC', 'Target', 'No. Kecelakaan'],
            dms: ['Driver', 'Alert', 'Unit', 'Waktu event', 'PIC'],
        }[m];
        var headers = cfg.slice();
        var showSite = STATE.site === 'all';
        if (showSite) headers.splice(1, 0, 'Site');
        var rows = rs.map(function (r) {
            var a;
            if (m === 'line') a = [cellSub(r.title, r.sid), esc(r.action), cellSub(r.roster, (r.rfid || '—') + ' · ' + (r.checkin || '—') + ' | Gate sesuai: ' + (r.expectedSite || '—')), esc(r.offsite), esc(r.pic)];
            else if (m === 'ban') a = [cellSub(r.title, r.repeat ? 'Repeat Banned' : (r.repeatExcluded ? 'Repeat dikecualikan HSPA/SDCER' : (r.department || '-'))), esc(r.gapText), tag(r), esc(r.pic)];
            else if (m === 'project') a = [cellSub(r.title), tag(r) + '<span class="cellnote">' + esc(r.summary) + (r.progress !== '-' ? ' · ' + r.progress + '%' : '') + '</span>', esc(r.pic), esc(r.deadline), esc(r.description === r.title ? '—' : r.description)];
            else if (m === 'coverage') a = [cellSub(r.title, 'ID ' + r.detailId), esc(r.critical ? 'Kritis' : 'Nonkritis'), boxval(r.dgap ? 'Belum' : 'Tercover', r.dgap ? (r.critical ? 'bad' : 'warn') : ''), boxval(r.wgap ? 'Belum' : 'Tercover', r.wgap ? 'warn' : ''), esc(r.pic), esc(r.lastSAP)];
            else if (m === 'ikk') a = [cellSub(r.title, r.permit), boxval(r.okk ? 'Tercatat' : 'Belum tercatat', r.okk ? '' : 'bad'), esc(r.pic), esc(r.worksite)];
            else if (m === 'inc') a = [cellSub(r.title), tag(r) + '<span class="cellnote">' + esc(r.sourceStatus) + '</span>', esc(r.pic), esc(r.deadline), esc(r.incidentNo)];
            else if (m === 'rec') a = [cellSub(r.title), tag(r), cellSub(r.pic, r.department), esc(r.deadline)];
            else a = [cellSub(r.title, r.unit + ' · ' + r.eventTime), esc(r.alert), esc(r.unit), esc(r.eventTime), esc(r.pic)];
            if (showSite) a.splice(1, 0, esc(r.site));
            return a;
        });
        return makeTable(headers, rows).replace('class="recordtable"', 'class="recordtable actiontable"');
    }
    function renderQueue() {
        var r = filteredActions();
        var modules = STATE.amod === 'all' ? ACTION_ORDER : [STATE.amod];
        var filtered = STATE.pic !== 'all' || STATE.search || STATE.gapFilter !== 'all';
        $('#queue').innerHTML = (filtered || STATE.amod !== 'all' ? ('<div class="caption" style="margin:0 0 10px">' + n(r.length) + ' record sesuai filter</div>') : '') + modules.map(function (m) {
            var rr = r.filter(function (x) { return x.module === m; });
            if (m === 'coverage') rr.sort(function (a, b) { return (b.dgap - a.dgap) || (Number(b.critical) - Number(a.critical)) || (SITES.indexOf(a.site) - SITES.indexOf(b.site)); });
            var msg = filtered ? 'Tidak ada record yang cocok dengan filter.' : (!available(m) && m !== 'dms' ? 'Parameter tidak tercakup pada snapshot site ini.' : 'Tidak ada record gap pada detail yang diekstrak; lihat cakupan sumber.');
            return '<section class="panel flat-section" id="action-' + m + '"><div class="panelhead"><h3>' + esc(ACTION_NAMES[m] + (currentOnly(m) ? ' (data terkini)' : '')) + '</h3><span class="actioncount ' + (rr.some(function (x) { return x.priority === 1; }) ? 'hot' : '') + '">' + rr.length + ' detail</span></div>' + (m === 'coverage' ? coverageBoxes(calc('coverage')) : m === 'inc' ? incSummary() : '') + (m === 'line' ? lineSummary() : '') + '<p class="module-note">' + esc(SCOPE_NOTES[m] || '') + '</p>' + (STATE.amod === 'all' && ['coverage', 'ban', 'inc'].indexOf(m) >= 0 ? categoryChips(m, true) : '') + (rr.length ? ('<p class="module-note">' + esc(ACTION_GUIDE[m]) + '</p>' + actionTable(m, rr)) : ('<div class="empty">' + esc(msg) + '</div>')) + '</section>';
        }).join('');
        wireRecordControls();
    }

    function reset(keepSite) {
        STATE.page = 0; STATE.search = ''; STATE.pic = 'all'; STATE.gapFilter = 'all'; STATE.detailFilter = 'all';
        if (!keepSite) STATE.site = 'all';
    }
    function changeMode(m) { STATE.mode = m; reset(true); render(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function openDrawer(content) { $('#drawerContent').innerHTML = content; $('#overlay').classList.add('open'); $('#overlay').setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden'; }
    function closeDrawer() { $('#overlay').classList.remove('open'); $('#overlay').setAttribute('aria-hidden', 'true'); document.body.style.overflow = ''; }
    function drawerHead(title, sub) { return '<div class="drawerheader"><div><div class="caption">' + esc(sub) + '</div><h2>' + esc(title) + '</h2></div><button id="closeDrawer" aria-label="Tutup detail">&#10005;</button></div>'; }

    function csv() {
        var rows = STATE.mode === 'action' ? filteredActions() : filteredRecords();
        var keys = Array.from(new Set(rows.flatMap(function (x) { return Object.keys(x); })));
        var quote = function (v) { return '"' + String(v === null || v === undefined ? '' : (typeof v === 'object' ? JSON.stringify(v) : v)).replace(/"/g, '""') + '"'; };
        var body = '﻿' + [keys.map(quote).join(',')].concat(rows.map(function (x) { return keys.map(function (k) { return quote(x[k]); }).join(','); })).join('\r\n');
        var url = URL.createObjectURL(new Blob([body], { type: 'text/csv;charset=utf-8' }));
        var a = document.createElement('a'); a.href = url; a.download = 'OHS_' + STATE.mode + '_' + STATE.site + '_' + (STATE.mode === 'action' ? STATE.amod : STATE.mod) + '.csv'; a.click();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }
    var toastTimer;
    function toast(t) { $('#toast').textContent = t; $('#toast').classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { $('#toast').classList.remove('show'); }, 1800); }
    function copy(t) {
        navigator.clipboard.writeText(t).then(function () { toast('Teks disalin'); }).catch(function () {
            var a = document.createElement('textarea'); a.value = t; document.body.append(a); a.select();
            try { document.execCommand('copy'); toast('Teks disalin'); } catch (e) { toast('Salin manual dari teks.'); }
            a.remove();
        });
    }
    function snapshotLabel() {
        var ref = RAW.line;
        var snap = ref && ref.snapshot;
        return snap ? (fmtDate(snap.work_date) + ' · Shift ' + snap.shift + ' · ' + (snap.is_backdate ? 'selesai' : snap.window)) : 'Belum ada snapshot';
    }
    function brief(m) {
        var l = calc('line', 'all'), r = D.line || [], b = calc('ban', 'all'), pr = calc('project', 'all'), c = calc('coverage', 'all'), i = calc('ikk', 'all'), re = calc('rec', 'all'), inc = calc('inc', 'all');
        var a = [m === 'executive' ? '📊 *OHS PERFORMANCE BRIEF*' : '🎯 *OHS STRATEGIC COMMAND*', snapshotLabel(), '', '*1️⃣ LINE UP PERSONNEL*',
            '• Total personel check-in RFID: ' + l[5] + ' orang', '• Personel hadir sesuai roster: ' + l[0] + '/' + l[1] + ' (' + pct(l[0], l[1]) + ')',
            '• Personel belum sesuai roster: ' + l[2] + '/' + l[1] + ' (' + pct(l[2], l[1]) + ')', '• Indikasi check-in di luar roster: ' + l[6] + ' orang'];
        SITES.forEach(function (st) { var v = calc('line', st); if (v[8]) a.push(st + ': RFID ' + v[5] + ' | sesuai ' + v[0] + '/' + v[1] + ' | luar ' + v[6]); });
        if (m === 'action') SITES.forEach(function (st) { var rr = r.filter(function (x) { return x.site === st && x.action; }); if (rr.length) a.push(st + ': ' + rr.map(function (x) { return x.title + ' (' + x.state + ')'; }).join('; ')); });
        a.push('', '*2️⃣ POTENTIAL BANNED — BeARC*', !available('ban', 'all') ? 'Data tidak tersedia' : b[0] + ' Weekly | ' + b[1] + ' Daily | ' + b[2] + ' Repeat (exclude HSPA/SDCER)');
        SITES.forEach(function (st) { var v = calc('ban', st); if (v[0] || v[1]) a.push(st + ': ' + v[0] + 'W / ' + v[1] + 'D / ' + v[2] + 'R'); });
        a.push('', '*3️⃣ PROJECT TRACKER*' + (currentOnly('project') ? ' (data terkini)' : ''), pr[0] + ' overdue | ' + pr[1] + ' due <3 hari | ' + pr[2] + '/' + pr[3] + ' closed');
        a.push('', '*4️⃣ COVERAGE AREA*', 'Daily Overall ' + pct(c[1] + c[3] - c[4] - c[5], c[1] + c[3]) + ' | Kritis ' + pct(c[1] - c[4], c[1]) + ' | Non Kritis ' + pct(c[3] - c[5], c[3]));
        a.push('WTD Overall ' + pct(c[0] + c[2], c[1] + c[3]) + ' | Kritis ' + pct(c[0], c[1]) + ' | Non Kritis ' + pct(c[2], c[3]));
        SITES.forEach(function (st) { var v = calc('coverage', st); a.push(st + ': Daily O ' + pct(v[1] + v[3] - v[4] - v[5], v[1] + v[3]) + ' | WTD O ' + pct(v[0] + v[2], v[1] + v[3])); });
        a.push('', '*5️⃣ IKK & OKK*', !available('ikk', 'all') ? 'Data tidak tersedia' : i[0] + ' IKK | ' + i[3] + ' IPK | ' + i[1] + ' IPK ada record OKK | ' + (i[0] - i[1]) + ' perlu verifikasi');
        a.push('', '*6️⃣ CLOSING SAP DUE <3 HARI*', re[5] + ' total | ' + re[0] + ' belum closing | ' + re[4] + ' DONE pending verifikasi');
        a.push('', '*7️⃣ REKOMENDASI INSIDEN*' + (currentOnly('inc') ? ' (data terkini)' : ''), inc[0] + ' OPEN | ' + inc[1] + ' OPEN Overdue | ' + inc[2] + ' OPEN due <3 hari | ' + inc[4] + ' Pending Approval | ' + inc[5] + ' Reject');
        if (m === 'action') { a.push('', '*8️⃣ TRUE ALERT FATIGUE*'); (D.dms || []).forEach(function (d) { a.push(d.site + ': ' + d.title + ' | ' + d.unit + ' | ' + d.alert + ' | ' + d.eventTime); }); }
        a.push('', '🔗 Detail: [Link Web App]');
        return a.join('\n');
    }
    function openWA() {
        openDrawer(drawerHead('WhatsApp Brief', snapshotLabel()) + '<div class="switch" style="margin-bottom:10px"><button data-wa="executive" class="' + (STATE.waMode === 'executive' ? 'active' : '') + '">OHS General</button><button data-wa="action" class="' + (STATE.waMode === 'action' ? 'active' : '') + '">Strategic Command</button></div><textarea class="wa" id="waText" readonly>' + esc(brief(STATE.waMode)) + '</textarea><div style="display:flex;gap:8px;margin-top:8px"><button class="primary" id="copyWA">Copy WhatsApp</button><button id="saveWA">Simpan .txt</button></div><div class="note">Format siap salin. Belum terkirim ke WhatsApp.</div>');
    }

    function renderTopmeta() {
        var ref = RAW.line || RAW[STATE.mod];
        var snap = ref && ref.snapshot;
        renderDateFilter(snap);
        if (!snap) { $('#snapshotCaption').textContent = 'Belum ada data dari ClickHouse.'; return; }
        $('#snapshotCaption').innerHTML = '<b>' + esc(fmtDate(snap.work_date)) + '</b> · Shift ' + snap.shift + (snap.is_backdate ? ' · data tanggal lampau' : ' (' + snap.window + ') · Cut-off ' + fmtTime(snap.captured_at) + ' WITA');
    }
    function renderDateFilter(snap) {
        var past = isBackdate(), notice = $('#dateNotice');
        if (snap) {
            // On live data the server's work date is the newest one that can be picked.
            if (!past) { SELECTED = null; $('#dateSel').max = snap.work_date; }
            $('#dateSel').value = snap.work_date;
            $('#shiftSel').value = String(snap.shift);
        }
        $('#liveBtn').hidden = !past;
        notice.hidden = !past;
        notice.textContent = past ? 'Menampilkan ' + fmtDate(snap.work_date) + ', Shift ' + snap.shift + '. Project Tracker dan Rekomendasi Insiden tetap data terkini karena sumbernya tidak menyimpan riwayat. Closing SAP dihitung ulang dari tanggal selesai dan verifikasi. Potential Banned Weekly memakai hasil seluruh minggu itu.' : '';
    }

    function render() {
        document.querySelectorAll('[data-mode]').forEach(function (b) { b.classList.toggle('active', b.dataset.mode === STATE.mode); });
        if (LOADING) return; // keep the spinner or error; the data in memory belongs to the previous selection
        renderTopmeta();
        if (STATE.mode === 'executive') renderExecutive(); else renderAction();
        wireEvents();
    }

    function wireEvents() {
        var main = $('#main');
        main.querySelectorAll('[data-mod]').forEach(function (el) { el.addEventListener('click', function () { STATE.mod = el.getAttribute('data-mod'); reset(true); render(); var w = $('#workspace'); if (w) w.scrollIntoView({ behavior: 'smooth' }); }); });
        main.querySelectorAll('[data-site]').forEach(function (el) { el.addEventListener('click', function () { STATE.site = el.getAttribute('data-site'); reset(true); render(); }); });
        main.querySelectorAll('[data-siteaction]').forEach(function (el) { el.addEventListener('click', function () { STATE.site = el.getAttribute('data-siteaction'); STATE.amod = 'all'; changeMode('action'); }); });
        main.querySelectorAll('[data-actionsite]').forEach(function (el) { el.addEventListener('click', function () { STATE.site = el.getAttribute('data-actionsite'); STATE.amod = 'all'; reset(true); render(); }); });
        main.querySelectorAll('[data-amod]').forEach(function (el) { el.addEventListener('click', function () { STATE.amod = el.getAttribute('data-amod'); STATE.page = 0; STATE.gapFilter = 'all'; render(); }); });
        main.querySelectorAll('[data-priority]').forEach(function (el) { el.addEventListener('click', function () { var parts = el.getAttribute('data-priority').split(':'); STATE.amod = parts[0]; STATE.gapFilter = parts[1]; STATE.page = 0; STATE.pic = 'all'; STATE.search = ''; render(); }); });
        var allBtn = $('#allSites'); if (allBtn) allBtn.addEventListener('click', function () { STATE.site = 'all'; reset(true); render(); });
        var goAction = $('#goAction'); if (goAction) goAction.addEventListener('click', function () { STATE.amod = STATE.mod; changeMode('action'); });
        var advBtn = $('#advanced'); if (advBtn) advBtn.addEventListener('click', function () { STATE.advanced = !STATE.advanced; render(); });
        var resetBtn = $('#resetAction'); if (resetBtn) resetBtn.addEventListener('click', function () { STATE.amod = 'all'; STATE.advanced = false; reset(true); render(); });
        var exportBtn = $('#export'); if (exportBtn) exportBtn.addEventListener('click', csv);
        var printBtn = $('#print'); if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
        var siteSel = $('#siteSel'); if (siteSel) siteSel.addEventListener('change', function () { STATE.site = siteSel.value; STATE.page = 0; STATE.pic = 'all'; render(); });
        var searchInput = $('#search'); if (searchInput) searchInput.addEventListener('input', function () { STATE.search = searchInput.value; STATE.page = 0; STATE.mode === 'executive' ? renderRecords() : renderQueue(); });
        var picSel = $('#pic'); if (picSel) picSel.addEventListener('change', function () { STATE.pic = picSel.value; STATE.page = 0; render(); });
        // The Action & Gap toolbar's own [data-category-select] row (#actionToolbarCategory, shown
        // when a single module is selected) is only ever (re)created by a full renderAction()
        // call, so it's bound once here, not by wireRecordControls() (which would otherwise
        // re-bind it on every renderQueue()-only update — e.g. each search keystroke — stacking
        // up duplicate listeners).
        var toolbarCategory = $('#actionToolbarCategory');
        if (toolbarCategory) toolbarCategory.querySelectorAll('[data-category-select]').forEach(categorySelectHandler);
        // renderExecutive()/renderAction() (called just before this, from render()) always end
        // with renderRecords()/renderQueue(), which already call wireRecordControls()
        // themselves — calling it again here would double-bind listeners onto those same,
        // still-fresh nodes.
    }

    function categorySelectHandler(el) {
        if (!el) return;
        el.addEventListener('change', function () { var parts = el.getAttribute('data-category-select').split(':'); STATE.page = 0; if (parts[1] === 'action') { STATE.amod = parts[0]; STATE.gapFilter = el.value; render(); } else { STATE.detailFilter = el.value; renderRecords(); } });
    }

    // [data-category-select] dropdowns inside #moduleCategory/#queue, the #pagesize select and
    // [data-page] prev/next buttons are all regenerated (fresh DOM nodes) on every
    // renderRecords()/renderQueue() call, not just on a full render() — re-querying and
    // re-binding here each time is therefore always correct and never double-attaches, unlike
    // calling the full wireEvents() would for elements (like #search) that persist unchanged
    // across a partial re-render. The Action & Gap toolbar's OWN [data-category-select] row
    // (outside #queue) is bound once by wireEvents() instead — see there for why.
    function wireRecordControls() {
        document.querySelectorAll('#moduleCategory [data-category-select], #queue [data-category-select]').forEach(categorySelectHandler);
        var pagesizeSel = $('#pagesize'); if (pagesizeSel) pagesizeSel.addEventListener('change', function () { STATE.pageSize = Number(pagesizeSel.value); STATE.page = 0; renderRecords(); });
        $('#main').querySelectorAll('[data-page]').forEach(function (el) { el.addEventListener('click', function () { STATE.page += el.getAttribute('data-page') === 'next' ? 1 : -1; STATE.mode === 'executive' ? renderRecords() : renderQueue(); }); });
    }

    document.querySelectorAll('[data-mode]').forEach(function (b) { b.addEventListener('click', function () { changeMode(b.dataset.mode); }); });
    $('#refreshNow').addEventListener('click', function () { $('#snapshotCaption').textContent = 'Menarik data terbaru dari ClickHouse…'; boot(); });
    function selectDate() {
        // A half-typed or out-of-range date fires "change" too; the browser explains it, nothing is loaded.
        if (!$('#dateSel').reportValidity()) return;
        SELECTED = { date: $('#dateSel').value, shift: $('#shiftSel').value };
        boot();
    }
    $('#dateSel').addEventListener('change', selectDate);
    $('#shiftSel').addEventListener('change', selectDate);
    $('#liveBtn').addEventListener('click', function () { SELECTED = null; boot(); });
    $('#waBtn').addEventListener('click', function () { STATE.waMode = STATE.mode; openWA(); });
    $('#theme').addEventListener('click', function () { document.body.classList.toggle('dark'); });
    $('#overlay').addEventListener('click', function (e) { if (e.target.id === 'overlay') closeDrawer(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(); });
    document.addEventListener('click', function (e) {
        var b = e.target.closest('button,[data-id]');
        if (!b) return;
        var d = b.dataset;
        if (d.wa) { STATE.waMode = d.wa; openWA(); return; }
        if (b.id === 'closeDrawer') { closeDrawer(); return; }
        if (b.id === 'copyWA') { copy($('#waText').value); return; }
        if (b.id === 'saveWA') {
            var url = URL.createObjectURL(new Blob([$('#waText').value], { type: 'text/plain;charset=utf-8' }));
            var a = document.createElement('a'); a.href = url; a.download = 'OHS_' + STATE.waMode + '.txt'; a.click();
            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        }
    });

    function boot() {
        $('#main').innerHTML = '<div class="loadingstate"><div class="spinner" aria-hidden="true"></div><div>Menarik data langsung dari ClickHouse untuk seluruh domain&hellip;<br>proses ini bisa memakan waktu beberapa detik.</div></div>';
        // Only the newest request may draw: a slower, older date must not overwrite the one selected last.
        var id = ++LOAD_ID;
        LOADING = true;
        $('#dateNotice').hidden = true;
        $('#liveBtn').hidden = !SELECTED;
        $('#waBtn').disabled = true;
        loadAll().then(function (result) {
            if (id !== LOAD_ID) return;
            RAW = result.raw; D = result.d; STATE.page = 0; LOADING = false;
            $('#waBtn').disabled = false;
            render();
        }).catch(function (e) {
            if (id !== LOAD_ID) return;
            $('#snapshotCaption').textContent = 'Data belum dimuat.';
            $('#main').innerHTML = '<div class="note">' + esc(e.message) + '</div>';
        });
    }
    boot();
})();
</script>
</body></html>
