<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1 gap (Keterangan / Gap di checklist Execution) = 1 Finding. Finding yang
 * lahir dari gap mencatat asal pertanyaan + nomor gap-nya, supaya isi gap
 * yang diubah belakangan memperbarui Finding yang sama, bukan bikin dobel.
 * Finding manual (tombol Tambah Finding) tetap NULL di kedua kolom.
 */     
return new class extends Migration
{
    private const TABEL = 'oase_findings';

    public function up(): void
    {
        if (!Schema::hasTable(self::TABEL)) {
            return;
        }

        Schema::table(self::TABEL, function (Blueprint $table) {
            if (!Schema::hasColumn(self::TABEL, 'master_checklist_item_id')) {
                $table->unsignedBigInteger('master_checklist_item_id')->nullable()->after('event_id');
                $table->index(['event_id', 'master_checklist_item_id'], 'idx_oase_findings_event_item');
            }
            if (!Schema::hasColumn(self::TABEL, 'gap_no')) {
                $table->unsignedSmallInteger('gap_no')->nullable()->after('master_checklist_item_id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable(self::TABEL)) {
            return;
        }

        Schema::table(self::TABEL, function (Blueprint $table) {
            if (Schema::hasColumn(self::TABEL, 'master_checklist_item_id')) {
                $table->dropIndex('idx_oase_findings_event_item');
                $table->dropColumn('master_checklist_item_id');
            }
            if (Schema::hasColumn(self::TABEL, 'gap_no')) {
                $table->dropColumn('gap_no');
            }
        });
    }
};
