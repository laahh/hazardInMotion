<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status relevansi untuk halaman /peta-risiko-pja/master/relevansi (format: Site · Perusahaan · Aktivitas ·
 * Subaktivitas · Bahaya-risiko · 3 kolom status), diisi lewat Excel unduh → edit → unggah → pratinjau → terapkan
 * (sama pola dengan /master/baris), dengan riwayat di drm_master_log (DrmMasterDb::catat()).
 *
 * Tiga granularitas berbeda (keputusan user 1 Des 2026):
 *  - drm_status_relevansi_aktivitas: per (site, perusahaan, aktivitas) — nilai berlaku terus sampai diubah lagi.
 *  - drm_status_relevansi_bahaya: per (site, perusahaan, ri baris HIRA) — nilai berlaku terus sampai diubah lagi.
 *  - drm_status_aktivitas_harian: per (site, perusahaan, aktivitas, tanggal) — SATU baris per hari, tidak menimpa
 *    hari lain; nilai yang dicatat adalah TANGGAL SAAT BERKAS DIUNGGAH, bukan tanggal saat diunduh.
 *
 * kunci = crc32(norm(site)|norm(perusahaan)|norm(aktivitas)) (sama pola dengan DrmMaster::crcLokasi) — dipakai
 * sebagai kunci pencocokan supaya tidak perlu index unik di atas kolom teks panjang (lihat memory MySQL index
 * byte limit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drm_status_relevansi_aktivitas', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('kunci')->comment('crc32(norm(site)|norm(perusahaan)|norm(aktivitas))');
            $t->string('site', 60);
            $t->string('perusahaan', 200);
            $t->string('aktivitas', 500);
            $t->string('status', 20)->default('relevan')->comment('relevan | tidak_relevan');
            $t->unsignedBigInteger('diubah_oleh')->nullable();
            $t->timestamps();
            $t->unique('kunci', 'dsra_kunci_unik');
        });

        Schema::create('drm_status_relevansi_bahaya', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('ri')->comment('ID baris HIRA, drm_master_baris.ri');
            $t->string('site', 60);
            $t->string('perusahaan', 200);
            $t->string('status', 20)->default('relevan')->comment('relevan | tidak_relevan');
            $t->unsignedBigInteger('diubah_oleh')->nullable();
            $t->timestamps();
            $t->unique(['ri', 'site', 'perusahaan'], 'dsrb_unik');
        });

        Schema::create('drm_status_aktivitas_harian', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('kunci')->comment('sama dengan drm_status_relevansi_aktivitas.kunci');
            $t->string('site', 60);
            $t->string('perusahaan', 200);
            $t->string('aktivitas', 500);
            $t->date('tanggal');
            $t->string('status', 20)->default('relevan')->comment('relevan | tidak_relevan');
            $t->unsignedBigInteger('diubah_oleh')->nullable();
            $t->timestamps();
            $t->unique(['kunci', 'tanggal'], 'dsah_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drm_status_aktivitas_harian');
        Schema::dropIfExists('drm_status_relevansi_bahaya');
        Schema::dropIfExists('drm_status_relevansi_aktivitas');
    }
};
