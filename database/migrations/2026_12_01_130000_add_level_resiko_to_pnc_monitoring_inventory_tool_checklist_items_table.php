<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Level resiko per poin checklist pemeriksaan (Low/Medium/High), ditambahkan
 * di samping Komponen Diperiksa & Kriteria Pemeriksaan.
 * TIDAK dieksekusi otomatis — jalankan `php artisan migrate` manual setelah dikonfirmasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pnc_monitoring_inventory_tool_checklist_items', function (Blueprint $table) {
            $table->string('level_resiko', 20)->nullable()->after('kriteria_pemeriksaan');
        });
    }

    public function down(): void
    {
        Schema::table('pnc_monitoring_inventory_tool_checklist_items', function (Blueprint $table) {
            $table->dropColumn('level_resiko');
        });
    }
};
