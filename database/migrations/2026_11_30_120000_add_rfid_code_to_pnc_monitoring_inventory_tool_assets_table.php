<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode tag RFID per unit aset — dibuat otomatis bersamaan dengan `inventory_id`
 * (dipakai sebagai isi QR code) begitu unit aset diregistrasi, baik lewat
 * template "Alat per Perusahaan" maupun input manual Unit Aset.
 * TIDAK dieksekusi otomatis — jalankan `php artisan migrate` manual setelah dikonfirmasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pnc_monitoring_inventory_tool_assets', function (Blueprint $table) {
            $table->string('rfid_code', 100)->nullable()->unique()->after('inventory_id');
        });
    }

    public function down(): void
    {
        Schema::table('pnc_monitoring_inventory_tool_assets', function (Blueprint $table) {
            $table->dropColumn('rfid_code');
        });
    }
};
