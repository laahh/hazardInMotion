<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan harian Tim Safety (tab "Tim Safety" di Upload Roster): per
 * upload roster, per SID, per tanggal — ke lokasi mana dan apa yang dicek.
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
            $table->string('lokasi', 150)->nullable();
            $table->string('yang_dicek', 500)->nullable();

            $table->unique(['upload_id', 'kode_sid', 'tanggal'], 'uq_drmp_upload_sid_tgl');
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
