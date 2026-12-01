<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Status relevansi: alur ajukan → setujui. Pengajuan (berkas unggahan atau perubahan dari editor) disimpan dulu,
 * lalu jadwal per (site, perusahaan, aktivitas) hanya berubah setelah disetujui approver.
 *
 * Tabel harian lama (drm_status_aktivitas_harian) di-drop HANYA bila kosong; bila sudah ada isinya dibiarkan
 * supaya tidak ada data yang hilang tanpa sengaja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drm_status_relevansi_pengajuan', function (Blueprint $t) {
            $t->id();
            $t->string('sumber', 20)->comment('berkas | editor');
            $t->string('nama_berkas', 255)->nullable();
            $t->string('status', 20)->default('menunggu')->comment('menunggu | disetujui | ditolak');
            $t->text('ringkasan')->nullable();
            $t->json('perubahan_relevansi')->nullable();
            $t->json('jadwal_baru')->nullable();
            $t->unsignedBigInteger('diajukan_oleh_id')->nullable();
            $t->string('diajukan_oleh_nama', 200)->nullable();
            $t->unsignedBigInteger('direview_oleh_id')->nullable();
            $t->string('direview_oleh_nama', 200)->nullable();
            $t->timestamp('direview_pada')->nullable();
            $t->text('catatan_review')->nullable();
            $t->timestamps();
        });

        Schema::create('drm_status_relevansi_jadwal', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('kunci')->comment('crc32(norm(site)|norm(perusahaan)|norm(aktivitas)), sama dengan drm_status_relevansi_aktivitas.kunci');
            $t->string('site', 60);
            $t->string('perusahaan', 200);
            $t->string('aktivitas', 500);
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai')->nullable();
            $t->string('status', 20)->default('relevan')->comment('relevan | tidak_relevan');
            $t->foreignId('pengajuan_id')->constrained('drm_status_relevansi_pengajuan')->restrictOnDelete();
            $t->unsignedBigInteger('diubah_oleh')->nullable();
            $t->timestamps();
            $t->index(['kunci', 'tanggal_mulai'], 'dsrj_kunci_mulai');
        });

        // Tabel harian lama hanya di-drop bila kosong; kalau sudah ada isinya, biarkan.
        if (Schema::hasTable('drm_status_aktivitas_harian') && (int) DB::table('drm_status_aktivitas_harian')->count() === 0) {
            Schema::drop('drm_status_aktivitas_harian');
        }
    }

    public function down(): void
    {
        // drm_status_aktivitas_harian tidak dibuat ulang: skemanya sudah tidak dipakai dan migrasi lamanya tetap ada.
        Schema::dropIfExists('drm_status_relevansi_jadwal');
        Schema::dropIfExists('drm_status_relevansi_pengajuan');
    }
};
