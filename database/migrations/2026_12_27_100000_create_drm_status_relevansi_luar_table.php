<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aktivitas yang ditambahkan perusahaan di luar daftar Excel Status Relevansi (masukan untuk melengkapi HIRA).
 * Label (belum ada di HIRA / belum dipetakan / rincian baru) sengaja tidak disimpan: dihitung saat dibaca supaya
 * ikut berubah ketika master dilengkapi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drm_status_relevansi_luar', function (Blueprint $t) {
            $t->id();
            $t->char('kunci', 32)->unique('dsrl_kunci_unik')->comment('md5(norm(site|perusahaan|aktivitas|sub|bahaya))');
            $t->string('site', 60);
            $t->string('perusahaan', 200);
            $t->string('aktivitas', 500);
            $t->string('sub', 500)->default('');
            $t->string('bahaya', 1000)->default('');
            $t->string('nama_berkas', 255)->nullable();
            $t->unsignedBigInteger('manual_pengajuan_id')->nullable()->index('dsrl_pengajuan_idx')->comment('drm_master_baris_manual_pengajuan.id');
            $t->unsignedBigInteger('diunggah_oleh_id')->nullable();
            $t->string('diunggah_oleh_nama', 200)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drm_status_relevansi_luar');
    }
};
