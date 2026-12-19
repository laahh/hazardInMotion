<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel dms_roster_master_penugasan di DB dibuat dari versi pertama migrasi
 * 2026_12_16_100000 (tanpa kolom `urutan`, unique upload+sid+tanggal). Versi
 * berikutnya menambah `urutan` (beberapa lokasi sehari), tetapi migrasi itu
 * berhenti di hasTable sehingga kolomnya tidak pernah dibuat. Migrasi ini
 * menyusulkannya; aman dijalankan di DB yang sudah benar.
 */
return new class extends Migration
{
    private const TABEL = 'dms_roster_master_penugasan';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABEL)) {
            return;
        }

        if (! Schema::hasColumn(self::TABEL, 'urutan')) {
            Schema::table(self::TABEL, function (Blueprint $table) {
                $table->unsignedTinyInteger('urutan')->default(1)->after('tanggal');
            });
        }

        // Unique baru dibuat dulu (juga diawali upload_id, jadi FK fk_drmp_upload
        // tetap punya indeks), baru unique lama dibuang.
        if (! Schema::hasIndex(self::TABEL, 'uq_drmp_upload_sid_tgl_urut')) {
            Schema::table(self::TABEL, function (Blueprint $table) {
                $table->unique(['upload_id', 'kode_sid', 'tanggal', 'urutan'], 'uq_drmp_upload_sid_tgl_urut');
            });
        }
        if (Schema::hasIndex(self::TABEL, 'uq_drmp_upload_sid_tgl')) {
            Schema::table(self::TABEL, function (Blueprint $table) {
                $table->dropUnique('uq_drmp_upload_sid_tgl');
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: mengembalikan unique lama bisa gagal bila sudah ada
        // beberapa lokasi per orang per hari.
    }
};
