<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template kepemilikan alat per perusahaan — daftar jenis alat yang dipegang
 * sebuah perusahaan, berapa jumlah itemnya, dan siapa PIC yang wajib
 * melakukan inspeksi untuk jenis alat tersebut di perusahaan itu.
 * PIC merujuk ke `pnc_monitoring_inspeksi_pengguna` (akun login app ToolsInspeksi,
 * dibuat manual lewat SQL — bukan hasil migrasi Laravel kita, lihat komentar di
 * tabel aslinya) sehingga wajib dijalankan SETELAH tabel itu ada di database.
 * TIDAK dieksekusi otomatis — jalankan `php artisan migrate` manual setelah dikonfirmasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pnc_monitoring_inventory_company_tools', function (Blueprint $table) {
            $table->id('company_tool_id');
            $table->foreignId('company_id')->constrained('pnc_monitoring_inventory_companies', 'company_id', 'fk_inv_companytool_company')->cascadeOnDelete();
            $table->foreignId('tool_master_id')->constrained('pnc_monitoring_inventory_tool_master', 'tool_master_id', 'fk_inv_companytool_toolmaster');
            $table->unsignedInteger('quantity')->default(1);
            $table->foreignId('inspector_pengguna_id')->nullable()->constrained('pnc_monitoring_inspeksi_pengguna', 'id', 'fk_inv_companytool_inspector');
            $table->timestamps();

            $table->index('company_id', 'idx_pnc_inv_companytool_company');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pnc_monitoring_inventory_company_tools');
    }
};
