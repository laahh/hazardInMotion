<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrian pengajuan baris HIRA manual (M01 tab "Input Manual", keputusan user 2 Des 2026): submit TIDAK langsung
 * menulis ke drm_master_baris/drm_master_aktivitas — baru ditulis saat disetujui (DrmMasterBarisManual::setujui()).
 * Sama pola dengan drm_status_relevansi_pengajuan: self-approval dibolehkan, approver dari
 * config('peta_risiko_drm.master.approver').
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drm_master_baris_manual_pengajuan', function (Blueprint $t) {
            $t->id();
            $t->string('status', 10)->default('PENDING');
            $t->json('data');
            $t->unsignedInteger('ri_hasil')->nullable()->comment('ri yang dialokasikan saat disetujui');
            $t->unsignedBigInteger('diajukan_oleh_id')->nullable();
            $t->string('diajukan_oleh_nama', 150)->nullable();
            $t->unsignedBigInteger('direview_oleh_id')->nullable();
            $t->string('direview_oleh_nama', 150)->nullable();
            $t->timestamp('direview_pada')->nullable();
            $t->string('catatan_review', 1000)->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drm_master_baris_manual_pengajuan');
    }
};
