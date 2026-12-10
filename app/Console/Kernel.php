<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Sync Telegram messages every minute (monitoring CCTV alerts)
        // This command has built-in lock mechanism to prevent conflicts
        // $schedule->command('telegram:sync --once')
        //     ->everyMinute()
        //     ->withoutOverlapping()
        //     ->runInBackground()
        //     ->appendOutputTo(storage_path('logs/telegram-sync.log'));

        // Screenshot dashboard DOPM & kirim email 3x sehari: pagi, siang, sore
        $schedule->command('dashboard:screenshot-send --slot=pagi')
            ->dailyAt('09:00')
            ->appendOutputTo(storage_path('logs/dashboard-screenshot.log'));
        $schedule->command('dashboard:screenshot-send --slot=siang')
            ->dailyAt('14:00')
            ->appendOutputTo(storage_path('logs/dashboard-screenshot.log'));
        $schedule->command('dashboard:screenshot-send --slot=sore')
            ->dailyAt('17:00')
            ->appendOutputTo(storage_path('logs/dashboard-screenshot.log'));

        // Turunkan label OAK dari master OAK ClickHouse (obds.m_oak_activity/m_oak_sub_activity) tiap pagi SEBELUM
        // sync — keputusan user 29 Nov 2026: dulu cuma dijalankan manual sekali lalu tidak pernah diulang, sampai
        // daftar sub aktivitas OAK di lapangan jauh lebih lengkap dari label di master (47% volume laporan OAK
        // tidak ketangkap — lihat investigasi "Tidak Teridentifikasi (Open Risk)" melonjak). Dijadwalkan rutin
        // supaya drift ini tidak terulang; tetap aman diulang (cuma mengganti label bersumber "kurasi aktivitas OAK").
        $schedule->command('peta-risiko:master-db --turunkan-oak')
            ->timezone('Asia/Makassar')
            ->dailyAt('05:00')
            ->withoutOverlapping(30)
            ->appendOutputTo(storage_path('logs/peta-risiko-turunkan-oak.log'));

        // Peta Risiko PJA (DRM 2.1): hitung ulang dari ClickHouse OBDS setiap 10 menit (keputusan user 29 Nov
        // 2026, menerima risiko beban server/ClickHouse meski proses ini pernah kehabisan memori di produksi dan
        // dashboard-nya sendiri berbasis mingguan — lihat DrmSnapshotBuilder::ringkasUnik). withoutOverlapping(120)
        // tetap dipertahankan: kalau satu proses sync masih berjalan >10 menit, jadwal berikutnya dilewati
        // (bukan ditumpuk), jadi frekuensi efektif mengikuti durasi sync yang sesungguhnya.
        $schedule->command('peta-risiko:sync')
            ->timezone('Asia/Makassar')
            ->everyTenMinutes()
            ->withoutOverlapping(120)
            ->appendOutputTo(storage_path('logs/peta-risiko-sync.log'));

        $schedule->command('ohs-intelligence:sync')
            ->timezone('Asia/Makassar')
            ->everyFifteenMinutes()
            ->withoutOverlapping(120)
            ->appendOutputTo(storage_path('logs/ohs-intelligence-sync.log'));

        // Supervisory alert log: perbarui data alert 3x sehari (pagi, siang, sore) timezone Asia/Makassar
        $schedule->command('supervisory:update-alert-log')
            ->timezone('Asia/Makassar')
            ->dailyAt('06:00')
            ->appendOutputTo(storage_path('logs/supervisory-alert.log'));
        $schedule->command('supervisory:update-alert-log')
            ->timezone('Asia/Makassar')
            ->dailyAt('12:00')
            ->appendOutputTo(storage_path('logs/supervisory-alert.log'));
        $schedule->command('supervisory:update-alert-log')
            ->timezone('Asia/Makassar')
            ->dailyAt('18:00')
            ->appendOutputTo(storage_path('logs/supervisory-alert.log'));

        // DOPM Alert: snapshot + Alert 1/2/3 per IKK (jam ke-1/2/3 sejak start_date, belum IPK). Setiap 30 menit WITA agar Alert 1 tercatat ~30 menit setelah IKK mulai.
        $schedule->command('dopm:alert-snapshot')
            ->timezone('Asia/Makassar')
            ->everyThirtyMinutes()
            ->appendOutputTo(storage_path('logs/dopm-alert-snapshot.log'));

        // DOPM Auto Alert WA: kirim notifikasi WA otomatis setiap jam untuk IKK yang belum ada IPK.
        // Dijalankan setiap jam (pada menit ke-5) setelah dopm:alert-snapshot berjalan.
        // Menggunakan whatsapp-web.js (self-hosted)
        // --limit=10: maksimal 10 pesan per jam untuk menghindari ban
        $schedule->command('dopm:auto-alert-wa --limit=10')
            ->timezone('Asia/Makassar')
            ->hourlyAt(5)
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/dopm-auto-alert-wa.log'));

        // Auto Banned: polling scraping tiap menit untuk deteksi perubahan Pass/Not Pass
        $schedule->command('auto-banned:poll-scrap')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/auto-banned-poll.log'));

        // Auto Banned: email HSECT — Selasa list awal, reminder harian untuk yang belum banned
        $schedule->command('auto-banned:hsct-email')
            ->timezone(config('auto_banned.hsct.timezone', 'Asia/Makassar'))
            ->dailyAt(config('auto_banned.hsct.send_time', '08:00'))
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/auto-banned-hsct-email.log'));

        // Auto Banned: notifikasi daily banned dari scr_daily_banned (ringkasan + Excel)
        $schedule->command('auto-banned:daily-banned-email')
            ->timezone(config('auto_banned.daily_banned.timezone', 'Asia/Makassar'))
            ->dailyAt(config('auto_banned.daily_banned.send_time', '08:00'))
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/auto-banned-daily-banned-email.log'));

        // Auto Banned: email batch pengajuan unban approved (belum pernah dikirim) ke HSECT
        $schedule->command('auto-banned:hsct-unban-email')
            ->timezone(config('auto_banned.hsct.timezone', 'Asia/Makassar'))
            ->dailyAt(config('auto_banned.hsct.send_time', '08:00'))
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/auto-banned-hsct-unban-email.log'));

        // Auto Banned: verifikasi hourly apakah SID terkirim HSECT sudah terbanned di tabel scrape lain
        $schedule->command('auto-banned:verify-banned')
            ->timezone(config('auto_banned.hsct.timezone', 'Asia/Makassar'))
            ->hourlyAt(10)
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/auto-banned-verify.log'));

        // Kepatuhan Roster (/dms/roster-compliance): tarik scan RFID beberapa
        // hari terakhir lalu rakit ulang pola. Mode inkremental memakai indeks
        // tanggal pada bcsid.mv_checkinout_rfid, jadi ringan — backfill satu
        // tahun penuh dijalankan manual sekali dengan --full.
        // Ringkasan jadwal Master Roster untuk halaman (Overview/Approval/Edit):
        // dihitung di latar, hanya bila data berubah — query-nya 20–40 dtk di
        // MySQL dev, terlalu lama untuk request web.
        // Snapshot RFID harian untuk /evaluasi-well/pvt & Pra Operasi: query
        // view RFID dikerjakan di latar, request web hanya membaca cache.
        $schedule->command('evaluasi-well:rfid-hangatkan')
            ->everyTwoMinutes()
            ->withoutOverlapping(10)
            ->runInBackground();

        $schedule->command('dms:master-roster-ringkas')
            ->everyMinute()
            ->withoutOverlapping(15)
            ->runInBackground();

        // Kartu "Total Karyawan" (Ringkasan Roster): jam kerja roster > ambang per SID.
        $schedule->command('dms:master-roster-jam-kerja-ringkas')
            ->everyMinute()
            ->withoutOverlapping(15)
            ->runInBackground();

        $schedule->command('dms:sync-roster-rfid')
            ->timezone('Asia/Makassar')
            ->hourly()
            ->withoutOverlapping(180)
            ->appendOutputTo(storage_path('logs/dms-sync-roster-rfid.log'));

        // Jadwal otomatis Master Roster PT Berau Coal & PT Berau Coal Energy
        // (Sen–Jum D1–D5, Sab/Min OFF) untuk karyawan yang belum punya roster.
        $schedule->command('dms:master-roster-otomatis')
            ->timezone('Asia/Makassar')
            ->dailyAt('05:30')
            ->withoutOverlapping(60)
            ->appendOutputTo(storage_path('logs/dms-master-roster-otomatis.log'));

        // Generate planning roster dari DOP & IKK setiap 10 menit (hari ini). Skip jika job periode yang sama masih pending/processing.
        $schedule->command('roster:generate-planning')
            ->everyMinute()
            ->withoutOverlapping(15)
            ->appendOutputTo(storage_path('logs/roster-generate-planning.log'));

        // HSECM email (midshift + endshift, pagi & malam) DIMATIKAN atas permintaan user 26 Nov 2026 —
        // jangan kirim email lagi untuk project ini. Perintah artisan-nya (hsecm:send-midshift-email,
        // hsecm:send-endshift-email) tetap ada, cuma tidak lagi dijadwalkan di sini.
        // $schedule->command('hsecm:send-midshift-email --shift=night --channel=email')
        //     ->timezone('Asia/Makassar')
        //     ->dailyAt('01:00')
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/hsecm-midshift-email.log'));
        //
        // $schedule->command('hsecm:send-midshift-email --shift=day --channel=email')
        //     ->timezone('Asia/Makassar')
        //     ->dailyAt('13:00')
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/hsecm-midshift-email.log'));
        //
        // $schedule->command('hsecm:send-endshift-email --shift=night --channel=email')
        //     ->timezone('Asia/Makassar')
        //     ->dailyAt('07:30')
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/hsecm-endshift-email.log'));
        //
        // $schedule->command('hsecm:send-endshift-email --shift=day --channel=email')
        //     ->timezone('Asia/Makassar')
        //     ->dailyAt('20:30')
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/hsecm-endshift-email.log'));

        // Pra Operasi: pre-warm cache roster operator tiap 6 jam supaya scan berat
        // m_karyawan (6GB, tanpa index kode_sid/id_jabatan) tidak terjadi sinkron
        // di request HTTP dashboard (penyebab 504 sebelumnya).
        $schedule->command('pra-operasi:sync-operator-roster')
            ->timezone('Asia/Makassar')
            ->everySixHours()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/pra-operasi-sync-roster.log'));

        // Control Room: snapshot Monitoring Pengawas "Semua Site" (±40 query OBDS,
        // terlalu lama untuk request HTTP → 504). Halaman hanya membaca snapshot.
        $schedule->command('control-room:pengawas-warm')
            ->timezone('Asia/Makassar')
            ->everyFiveMinutes()
            ->withoutOverlapping(30)
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/control-room-pengawas-warm.log'));

        $schedule->command('ohs-dashboard:digest')
            ->timezone('Asia/Jakarta')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ohs-dashboard-digest.log'));

        $schedule->command('ohs-dashboard:overdue-reminder')
            ->timezone('Asia/Jakarta')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ohs-dashboard-overdue.log'));

// Pra Operasi Fase 3: tutup buku evaluasi harian kemarin, jam 01:00
        // (memberi jeda supaya seluruh checkin shift malam kemarin sudah pasti selesai).
        $schedule->command('pra-operasi:evaluate-day')
            ->timezone('Asia/Makassar')
            ->dailyAt('01:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/pra-operasi-evaluate-day.log'));

        // Emergency Response & Safety Management System (default timezone Asia/Jakarta per spec modul).
        // Urutan: generate WO/inspeksi terjadwal dulu, baru cek alert supaya WO/inspeksi baru itu ikut kena reminder hari yang sama.
        $schedule->command('emergency-response:generate-due-maintenance')
            ->timezone('Asia/Jakarta')
            ->dailyAt('06:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/emergency-response-generate-maintenance.log'));

        $schedule->command('emergency-response:check-alerts')
            ->timezone('Asia/Jakarta')
            ->dailyAt('07:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/emergency-response-check-alerts.log'));

        $schedule->command('emergency-response:check-escalations')
            ->timezone('Asia/Jakarta')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/emergency-response-check-escalations.log'));

        $schedule->command('emergency-response:retry-failed-notifications')
            ->timezone('Asia/Jakarta')
            ->hourly()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/emergency-response-retry-notifications.log'));

        $schedule->command('isc:detect-hazard-entries')
            ->timezone('Asia/Makassar')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/isc-detect-hazard-entries.log'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
