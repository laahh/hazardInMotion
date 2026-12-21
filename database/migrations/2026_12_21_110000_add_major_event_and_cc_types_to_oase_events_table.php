<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modal Rencana di Execution Tracker: Potensi Kejadian Utama (Major Event),
 * Critical Control Preventive (mencegah Major Event) & Mitigative (menurunkan
 * keparahan). Kolom lama critical_controls tetap diisi gabungan keduanya
 * supaya verifikasi control di checklist & laporan Excel tidak berubah.
 */
return new class extends Migration
{
    private const TABEL = 'oase_events';

    private const KOLOM = ['major_events', 'critical_controls_preventive', 'critical_controls_mitigative'];

    public function up(): void
    {
        if (!Schema::hasTable(self::TABEL)) {
            return;
        }

        Schema::table(self::TABEL, function (Blueprint $table) {
            $setelah = 'critical_controls';
            foreach (self::KOLOM as $kolom) {
                if (!Schema::hasColumn(self::TABEL, $kolom)) {
                    $table->json($kolom)->nullable()->after($setelah);
                }
                $setelah = $kolom;
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable(self::TABEL)) {
            return;
        }

        $ada = array_values(array_filter(self::KOLOM, fn (string $k) => Schema::hasColumn(self::TABEL, $k)));
        if ($ada !== []) {
            Schema::table(self::TABEL, fn (Blueprint $table) => $table->dropColumn($ada));
        }
    }
};
