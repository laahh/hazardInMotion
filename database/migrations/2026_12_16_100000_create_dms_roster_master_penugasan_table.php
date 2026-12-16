<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan harian Tim Safety (tab "Tim Safety" di Upload Roster): per
 * upload roster, per SID, per tanggal, per lokasi ke-n — ke lokasi mana dan apa yang dicek.
 * Hanya menambah tabel baru; tabel roster lain tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dms_roster_master_penugasan')) {
            return;
        }

        Schema::create('dms_roster_master_penugasan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('upload_id');
            $table->string('kode_sid', 50);
            $table->date('tanggal');
            // Lokasi ke-n hari itu (sheet Roster dulu, lalu sheet Lokasi Tambahan): satu baris per lokasi.
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->string('lokasi', 150)->nullable();
            // Beberapa hal yang dicek digabung "; " (DmsRosterPenugasan::PEMISAH).
            $table->string('yang_dicek', 500)->nullable();

            $table->unique(['upload_id', 'kode_sid', 'tanggal', 'urutan'], 'uq_drmp_upload_sid_tgl_urut');
            $table->index(['kode_sid', 'tanggal'], 'idx_drmp_sid_tgl');
            $table->foreign('upload_id', 'fk_drmp_upload')
                ->references('id')->on('dms_roster_master_upload')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dms_roster_master_penugasan');
    }
};
