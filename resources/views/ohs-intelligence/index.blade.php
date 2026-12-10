<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>OHS Intelligence Center</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        :root {
            --nav: #102d36;
            --teal: #087d70;
            --amber: #9a580a;
            --red: #b53339;
            --bg: #f0f4f5;
            --panel: #fff;
            --ink: #172f37;
            --muted: #60767d;
            --line: #dce6e8;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: var(--bg); color: var(--ink); }
        header { background: var(--nav); color: #fff; padding: 16px 24px; }
        header h1 { margin: 0; font-size: 18px; }
        main { padding: 24px; max-width: 1100px; margin: 0 auto; }
        .kpis { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; margin-bottom: 24px; }
        .kpi { background: var(--panel); border: 1px solid var(--line); border-radius: 8px; padding: 12px; }
        .kpi .label { font-size: 12px; color: var(--muted); }
        .kpi .value { font-size: 22px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; background: var(--panel); }
        th, td { padding: 8px 10px; border-bottom: 1px solid var(--line); text-align: left; font-size: 14px; }
        th { background: #eef3f3; }
        .status-aligned { color: var(--teal); }
        .status-mismatch, .status-missing, .status-outside { color: var(--amber); }
        .status-unknown { color: var(--red); }
    </style>
</head>
<body>
    <header><h1>OHS Intelligence Center — Line Up</h1></header>
    <main>
        <div class="kpis" id="kpis"></div>
        <table>
            <thead>
                <tr><th>SID</th><th>Nama</th><th>Site</th><th>Status</th></tr>
            </thead>
            <tbody id="records"></tbody>
        </table>
    </main>
    <script>
        fetch('/ohs-intelligence-center/data/line').then(r => r.json()).then(data => {
            const keys = ['total_checkin_rfid', 'personel_roster', 'hadir_sesuai_roster', 'attendance_pct', 'belum_sesuai_roster', 'roster_belum_tersedia'];
            const labels = {
                total_checkin_rfid: 'Total Check-in RFID',
                personel_roster: 'Personel Roster',
                hadir_sesuai_roster: 'Hadir Sesuai Roster',
                attendance_pct: 'Attendance %',
                belum_sesuai_roster: 'Belum Sesuai Roster',
                roster_belum_tersedia: 'Roster Belum Tersedia',
            };
            const all = (data.metrics && data.metrics.ALL) || {};
            const kpis = document.getElementById('kpis');
            keys.forEach(k => {
                const v = all[k];
                const el = document.createElement('div');
                el.className = 'kpi';
                el.innerHTML = '<div class="label">' + labels[k] + '</div><div class="value">' + (v === null || v === undefined ? 'N/A' : v) + '</div>';
                kpis.appendChild(el);
            });

            const tbody = document.getElementById('records');
            (data.records || []).forEach(r => {
                const tr = document.createElement('tr');
                tr.innerHTML = '<td>' + r.sid + '</td><td>' + (r.nama || '') + '</td><td>' + (r.site_evaluasi || '') + '</td><td class="status-' + r.status + '">' + r.status + '</td>';
                tbody.appendChild(tr);
            });
        });
    </script>
</body>
</html>
