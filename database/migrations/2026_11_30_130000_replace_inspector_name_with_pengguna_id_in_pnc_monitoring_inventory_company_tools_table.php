<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi 2026_11_30_100000 sudah dijalankan duluan dengan kolom `inspector_name`
 * (string bebas) sebelum desainnya diubah ke FK `inspector_pengguna_id` yang
 * merujuk ke `pnc_monitoring_inspeksi_pengguna`. Edit ulang file migrasi lama
 * tidak akan dieksekusi ulang oleh Laravel (sudah tercatat "ran"), jadi
 * perbaikannya lewat ALTER TABLE di sini.
 * TIDAK dieksekusi otomatis — jalankan `php artisan migrate` manual setelah dikonfirmasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pnc_monitoring_inventory_company_tools', function (Blueprint $table) {
            if (Schema::hasColumn('pnc_monitoring_inventory_company_tools', 'inspector_name')) {
                $table->dropColumn('inspector_name');
            }
            $table->foreignId('inspector_pengguna_id')->nullable()->after('quantity')
                ->constrained('pnc_monitoring_inspeksi_pengguna', 'id', 'fk_inv_companytool_inspector');
        });
    }

    public function down(): void
    {
        Schema::table('pnc_monitoring_inventory_company_tools', function (Blueprint $table) {
            $table->dropForeign('fk_inv_companytool_inspector');
            $table->dropColumn('inspector_pengguna_id');
            $table->string('inspector_name', 150)->nullable();
        });
    }
};
